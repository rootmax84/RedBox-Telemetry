/**
 *
 * User: Patrick de Lanauze
 * Date: 2013-03-21
 * Time: 10:59 AM
 *
 * - Highlight nearest metric in tooltip
 * - performance optimizations with caching and requestAnimationFrame
 * - Ignore hidden series (based on points.show and lines.show)
 * - Compatible with hiddenGraphs plugin
 */

//Time conversion processing
function convertToRealTime(processedTime) {
  if (!window.realTimeInfo || !window.realTimeInfo.timeMapping) {
    return new Date(processedTime);
  }

  const timeMapping = window.realTimeInfo.timeMapping;
  if (!timeMapping._sortedProcessedTimes) {
    timeMapping._sortedProcessedTimes = Object.keys(timeMapping)
      .map(Number)
      .sort((a, b) => a - b);
  }

  const processedTimes = timeMapping._sortedProcessedTimes;

  let left = 0;
  let right = processedTimes.length - 1;
  while (left < right) {
    const mid = Math.floor((left + right) / 2);
    if (processedTimes[mid] < processedTime) {
      left = mid + 1;
    } else {
      right = mid;
    }
  }

  const nearestIndex = left;
  const nearestProcessedTime = processedTimes[nearestIndex];
  const realTime = timeMapping[nearestProcessedTime];
  return new Date(realTime);
}

(function (name, definition) {
  const theModule = definition();
  const hasDefine = typeof define === 'function' && define.amd;
  const hasExports = typeof module !== 'undefined' && module.exports;

  if (hasDefine) {
    define(theModule);
  } else if (hasExports) {
    module.exports = theModule;
  } else {
    (this.jQuery || this.ender || this.$ || this)[name] = theModule;
  }
})('core', function () {
  const MultiHighlightDelta = {
    options: {
      multihighlightdelta: {
        mode: 'x',
        tooltipOffsetX: 20,
        tooltipOffsetY: 20,
        tooltipTemplate: '<table class="table flot-tooltip-table"><thead><tr><th><%= time[0] %></th><th><%= value %></th><th><%= change %></th><th><%= event %></th></tr></thead><tbody><%= body %></tbody></table>',
        dataPointTemplate: '<tr style="<% if (isClosest) { %>font-weight:bold;<% } %>"><td><%= series.label %><%= gpsSpeedWarning %></td><td><%= datapoint[1] %></td><td><%= (delta > 0 ? "+" : "") %><%= delta %></td><td><%= rlbc %></td></tr>',
        transformDataPointData: false,
        tooltipStyles: {
          position: 'fixed',
          display: 'none',
          'pointer-events': 'none',
          background: 'var(--theme-surface)',
          'z-index': '100',
          padding: '0.4em 0.6em',
          'border-radius': '0.5em',
          'font-size': '0.8em',
          border: '1px dashed var(--theme-chart-guide)'
        },
        delta: function (previousDataPoint, dataPoint) {
          if (!previousDataPoint) {
            return '';
          }
          const change = dataPoint[1] - previousDataPoint[1];
          return (-1 * change).toFixed(2);
        }
      }
    }
  };

  class MultiHighlightDeltaPlugin {
    constructor(plot) {
      this.plot = plot;
      this._rafId = null;
      this._pendingData = null;
      this._tooltipSide = null;
      this._tooltipFlipAnimation = null;
      this._lastTipPosition = null;
      this._mapResizeObserver = null;
    }

    static compileTemplate(str) {
      return new Function(
        'obj',
        "var p=[],print=function(){p.push.apply(p,arguments);};" +
          "with(obj){p.push('" +
          str
            .replace(/[\r\t\n]/g, ' ')
            .split('<%').join('\t')
            .replace(/((^|%>)[^\t]*)'/g, '$1\r')
            .replace(/\t=(.*?)%>/g, "',$1,'")
            .split('\t').join("');")
            .split('%>').join("p.push('")
            .split('\r').join("\\'") +
          "');}return p.join('');"
      );
    }

    initialize() {
      const ctx = this;

      const handlerProxies = {
        onPlotHover: (event, position, item) => ctx._handleHover(event, position, item),
        onViewportChange: () => ctx._repositionTooltip(),
        onOutsideTouch: (event) => {
          if (!ctx._lastTipPosition && !ctx._pendingData) return;
          const target = event.target;
          if (ctx.plot.getPlaceholder()[0]?.contains(target) ||
              document.getElementById('flotMultihighlightTip')?.contains(target)) return;
          ctx.plot.clearHoverHighlight();
        }
      };

      this.plot.hooks.bindEvents.push((plot) => {
        if (!plot.getOptions().multihighlightdelta) {
          return;
        }

        const options = plot.getOptions().multihighlightdelta || {};
        for (const key in MultiHighlightDelta.options.multihighlightdelta) {
          if (typeof options[key] === 'undefined') {
            options[key] = MultiHighlightDelta.options.multihighlightdelta[key];
          }
        }

        // The core emits a null item on mouseleave, touchcancel, and the end
        // of a drag. A tap can keep its selected point and tooltip visible.
        plot.getPlaceholder().on('plothover plottouchmove', handlerProxies.onPlotHover);
        document.addEventListener('touchstart', handlerProxies.onOutsideTouch, { passive: true });
        window.addEventListener('resize', handlerProxies.onViewportChange);
        window.addEventListener('scroll', handlerProxies.onViewportChange, { passive: true });
        window.visualViewport?.addEventListener('resize', handlerProxies.onViewportChange);
        window.visualViewport?.addEventListener('scroll', handlerProxies.onViewportChange);
        const map = document.querySelector('#map');
        if (map && typeof ResizeObserver === 'function') {
          ctx._mapResizeObserver = new ResizeObserver(handlerProxies.onViewportChange);
          ctx._mapResizeObserver.observe(map);
        }

        ctx.tooltipTemplate = MultiHighlightDeltaPlugin.compileTemplate(options.tooltipTemplate);
        ctx.dataPointTemplate = MultiHighlightDeltaPlugin.compileTemplate(options.dataPointTemplate);
      });

      this.plot.hooks.shutdown.push((plot) => {
        plot.getPlaceholder().off('plothover plottouchmove', handlerProxies.onPlotHover);
        document.removeEventListener('touchstart', handlerProxies.onOutsideTouch);
        window.removeEventListener('resize', handlerProxies.onViewportChange);
        window.removeEventListener('scroll', handlerProxies.onViewportChange);
        window.visualViewport?.removeEventListener('resize', handlerProxies.onViewportChange);
        window.visualViewport?.removeEventListener('scroll', handlerProxies.onViewportChange);
        ctx._mapResizeObserver?.disconnect();
        ctx._mapResizeObserver = null;
        ctx._handleMouseOut();
      });

      return this;
    }

    static installCompactStyles() {
      if (document.getElementById('flotMultihighlightCompactStyles')) return;
      const style = document.createElement('style');
      style.id = 'flotMultihighlightCompactStyles';
      style.textContent = `
        #flotMultihighlightTip {
          box-sizing: border-box;
          min-width: 0;
          overscroll-behavior: contain;
          --flot-map-overlap-bg: rgba(255, 255, 255, .8);
        }
        :root[data-theme="dark"] #flotMultihighlightTip {
          --flot-map-overlap-bg: rgba(30, 32, 33, .8);
        }
        /* Only the panel background becomes translucent, not the text. */
        #flotMultihighlightTip.flot-map-overlap {
          background: var(--flot-map-overlap-bg) !important;
          background: color-mix(in srgb, var(--theme-surface) 80%, transparent) !important;
        }
        #flotMultihighlightTip .flot-tooltip-table {
          margin: 0 !important;
          font-size: 11px;
          line-height: 14px;
          border-collapse: collapse;
        }
        #flotMultihighlightTip .flot-tooltip-table th,
        #flotMultihighlightTip .flot-tooltip-table td {
          padding: 1px 5px !important;
          line-height: 14px !important;
          height: auto !important;
          vertical-align: middle;
        }
        #flotMultihighlightTip .flot-tooltip-table :is(th, td):first-child {
          white-space: normal;
          overflow-wrap: anywhere;
        }
        #flotMultihighlightTip .flot-tooltip-table :is(th, td):not(:first-child) {
          white-space: nowrap;
        }
      `;
      document.head.appendChild(style);
    }

    findOrCreateTooltip(tooltipStyles) {
      MultiHighlightDeltaPlugin.installCompactStyles();
      let $tip = $('#flotMultihighlightTip');
      if ($tip.length === 0) {
        $tip = $('<div />')
          .attr('id', 'flotMultihighlightTip')
          .addClass('flot-tooltip')
          .css(tooltipStyles)
          .appendTo('body');
      }
      return $tip;
    }

    _handleHover(event, position, item) {
      // Cancel queued work immediately when a gesture ends or leaves the data.
      if (!item || !position || !Number.isFinite(position.pageX) ||
          !Number.isFinite(position.pageY)) {
        this._handleMouseOut();
        return;
      }
      if (this._rafId !== null) cancelAnimationFrame(this._rafId);
      this._pendingData = { event, position, item };
      this._rafId = requestAnimationFrame(() => {
        const pending = this._pendingData;
        this._pendingData = null;
        this._rafId = null;
        if (pending) this._processHover(pending.event, pending.position, pending.item);
      });
    }

    _processHover(event, position, item) {
      const data = this.plot.getData();
      const options = this.plot.getOptions().multihighlightdelta;
      const deltaFunction = options.delta;
      const mode = options.mode || 'x';
      let index = 0;

      if (mode === 'x') {
        index = 0;
      } else if (mode === 'y') {
        index = 1;
      } else {
        throw new Error(`Mode '${mode}' is not recognized, must be x or y`);
      }

      if (!item) {
        this._handleMouseOut();
        return;
      }

      const matchingDataPoints = [];
      let showEventHeader = false;
      const seenLabels = new Set();

      for (const series of data) {
        const isHidden = (series.points && series.points.show === false) &&
                         (series.lines && series.lines.show === false);
        if (isHidden) {
          continue;
        }

        const seriesData = series.data;
        for (let j = 0; j < seriesData.length; j++) {
          if (seriesData[j][index] === item.datapoint[index]) {
            if (seenLabels.has(series.label)) {
              break;
            }

            matchingDataPoints.push({
              seriesData: series,
              dataPoint: seriesData[j],
              delta: deltaFunction(j > 0 ? seriesData[j - 1] : null, seriesData[j])
            });
            seenLabels.add(series.label);

            if (series.label && series.label.includes('Rollback')) {
              showEventHeader = true;
            }

            break;
          }
        }
      }

      if (matchingDataPoints.length === 0) {
        this._handleMouseOut();
        return;
      }

      const axes = this.plot.getAxes();
      const placeholder = this.plot.getPlaceholder();
      const offset = placeholder.offset();
      const plotOffset = this.plot.getPlotOffset();
      const canvasY = position.pageY - offset.top - plotOffset.top;

      let closestIndex = -1;
      let minDist = Infinity;
      for (let i = 0; i < matchingDataPoints.length; i++) {
        const yVal = matchingDataPoints[i].dataPoint[1];
        const pixelY = axes.yaxis.p2c(yVal);
        const dist = Math.abs(canvasY - pixelY);
        if (dist < minDist) {
          minDist = dist;
          closestIndex = i;
        }
      }

      const childrenTexts = [];
      const timeArray = [];

      for (let i = 0; i < matchingDataPoints.length; i++) {
        const seriesData = matchingDataPoints[i].seriesData;
        const dataPoint = matchingDataPoints[i].dataPoint;
        const delta = matchingDataPoints[i].delta;

        let rlbc = '';
        if (seriesData.label && seriesData.label.includes('Rollback')) {
          rlbc = calculate(dataPoint[1]);
        }

        // Show a visual warning for raw receiver speed that disagrees with
        // OBD, without changing the graph, its values or its raw statistics.
        // This is read-only display metadata generated by the map filter.
        const receiverSpeedRow = /Speed\s*\(GPS\)/i.test(seriesData.label || '');
        const speedTime = receiverSpeedRow ? convertToRealTime(dataPoint[0]).getTime() : NaN;
        const showWarning = receiverSpeedRow &&
          window.gpsSpeedWarningTimes instanceof Set &&
          window.gpsSpeedWarningTimes.has(speedTime);
        const warningText = (typeof localization !== 'undefined' &&
          localization?.key?.['gps.filter.speed.warning']) || 'GPS speed suspect';
        const safeWarning = String(warningText).replace(/[&<>"']/g, char => ({
          '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[char]);
        const gpsSpeedWarning = showWarning ?
          ` <span class="gps-speed-warning" title="${safeWarning}">⚠</span>` : '';
        let templateData = {
          series: seriesData,
          datapoint: dataPoint,
          delta,
          rlbc,
          gpsSpeedWarning,
          isClosest: (i === closestIndex) && (matchingDataPoints.length > 1)
        };

        if (options.transformDataPointData) {
          templateData = options.transformDataPointData(templateData);
        }

        const text = this.dataPointTemplate(templateData);
        childrenTexts.push(text);

        if (i === 0) {
          const realTimestamp = convertToRealTime(dataPoint[0]);
          const xDateFormat = Cookies.get('timeformat') == '12'
            ? '%d/%m/%Y  %I:%M:%S%p'
            : '%d/%m/%Y  %H:%M:%S';
          timeArray[0] = $.plot.formatDate(realTimestamp, xDateFormat);
        }
      }

      const tooltipText = this.tooltipTemplate({
        value: localization.key['chart.val'],
        change: localization.key['chart.change'],
        event: showEventHeader ? localization.key['chart.event'] : null,
        time: timeArray,
        body: childrenTexts.join('\n')
      });

      const $tooltip = this.findOrCreateTooltip(options.tooltipStyles);
      $tooltip.html(tooltipText);
      const touch = event.type === 'plottouchmove';
      this._lastTipPosition = { position, options, touch };
      this._positionTooltip($tooltip, position, options, touch, true);
    }

    static viewportBounds() {
      const viewport = window.visualViewport;
      const left = viewport?.offsetLeft || 0;
      const top = viewport?.offsetTop || 0;
      const width = viewport?.width || window.innerWidth;
      const height = viewport?.height || window.innerHeight;
      const margin = 6;
      const bounds = {
        left: left + margin,
        top: top + margin,
        right: left + width - margin,
        bottom: top + height - margin
      };

      // The fixed navbar occupies real viewport space even on a scrolled or
      // zoomed mobile page. Keep the tooltip wholly below it.
      const navbar = document.querySelector('.navbar-fixed-top');
      const header = navbar?.getBoundingClientRect();
      if (header && header.bottom > top && header.top < top + height) {
        bounds.top = Math.max(bounds.top, header.bottom + margin);
      }
      return bounds;
    }

    static clientPoint(position) {
      return {
        x: position.pageX - (window.scrollX ?? window.pageXOffset ?? 0),
        y: position.pageY - (window.scrollY ?? window.pageYOffset ?? 0)
      };
    }

    static tooltipPlacement(point, bounds, width, height, offsetX, offsetY) {
      const rightSpace = bounds.right - point.x - offsetX;
      const leftSpace = point.x - offsetX - bounds.left;
      const bottomSpace = bounds.bottom - point.y - offsetY;
      const topSpace = point.y - offsetY - bounds.top;
      const right = rightSpace >= width || (leftSpace < width && rightSpace >= leftSpace);
      const below = bottomSpace >= height || (topSpace < height && bottomSpace >= topSpace);
      const clamp = (value, min, max) => Math.max(min, Math.min(value, Math.max(min, max)));
      return {
        left: clamp(right ? point.x + offsetX : point.x - offsetX - width,
          bounds.left, bounds.right - width),
        top: clamp(below ? point.y + offsetY : point.y - offsetY - height,
          bounds.top, bounds.bottom - height),
        side: `${right ? 'right' : 'left'}:${below ? 'bottom' : 'top'}`
      };
    }

    static visibleMapBounds(bounds) {
      const map = document.querySelector('#map');
      if (!map) return null;
      const style = window.getComputedStyle?.(map);
      if (style?.display === 'none' || style?.visibility === 'hidden' ||
          style?.visibility === 'collapse') return null;
      return this.clipToViewport(map.getBoundingClientRect(), bounds);
    }

    static clipToViewport(rect, bounds) {
      if (!rect) return null;
      const clipped = {
        left: Math.max(bounds.left, rect.left),
        top: Math.max(bounds.top, rect.top),
        right: Math.min(bounds.right, rect.right),
        bottom: Math.min(bounds.bottom, rect.bottom)
      };
      return clipped.right > clipped.left && clipped.bottom > clipped.top ? clipped : null;
    }

    static overlapArea(placement, width, height, rect) {
      if (!rect) return 0;
      return Math.max(0, Math.min(placement.left + width, rect.right) -
        Math.max(placement.left, rect.left)) *
        Math.max(0, Math.min(placement.top + height, rect.bottom) -
          Math.max(placement.top, rect.top));
    }

    static freeRegions(bounds, map, gap) {
      // Every axis-aligned rectangle outside the map belongs to at least one
      // of these four strips. The corner areas are deliberately shared.
      return [
        { ...bounds, right: map.left - gap },
        { ...bounds, left: map.right + gap },
        { ...bounds, bottom: map.top - gap },
        { ...bounds, top: map.bottom + gap }
      ].filter(rect => rect.right > rect.left && rect.bottom > rect.top);
    }

    static placementScore(placement, preferred, point, width, height) {
      const coversPoint = point.x >= placement.left && point.x <= placement.left + width &&
        point.y >= placement.top && point.y <= placement.top + height;
      // Preserve the familiar position when possible and avoid covering the
      // active metric point when another map-free placement is available.
      return (coversPoint ? 100000 : 0) +
        Math.hypot(placement.left - preferred.left, placement.top - preferred.top);
    }

    static mapFreePlacement(point, bounds, map, width, height, offsetX, offsetY, gap) {
      const preferred = this.tooltipPlacement(point, bounds, width, height, offsetX, offsetY);
      const protectedMap = {
        left: map.left - gap, right: map.right + gap,
        top: map.top - gap, bottom: map.bottom + gap
      };
      if (this.overlapArea(preferred, width, height, protectedMap) === 0) return preferred;

      let best = null;
      let bestScore = Infinity;
      for (const region of this.freeRegions(bounds, map, gap)) {
        if (region.right - region.left < width || region.bottom - region.top < height) continue;
        const candidate = this.tooltipPlacement(point, region, width, height, offsetX, offsetY);
        const score = this.placementScore(candidate, preferred, point, width, height);
        if (score < bestScore) {
          best = candidate;
          bestScore = score;
        }
      }
      return best;
    }

    static minimalMapOverlap(point, bounds, map, width, height, offsetX, offsetY) {
      const preferred = this.tooltipPlacement(point, bounds, width, height, offsetX, offsetY);
      const clampX = x => Math.max(bounds.left, Math.min(x, bounds.right - width));
      const clampY = y => Math.max(bounds.top, Math.min(y, bounds.bottom - height));
      // If the table cannot fit entirely off the map, the least covered area
      // is at an edge of the viewport or the map. Include the normal tooltip
      // position too, so equally good placements do not jump unnecessarily.
      const xs = new Set([preferred.left, bounds.left, bounds.right - width,
        map.left - width, map.right].map(clampX));
      const ys = new Set([preferred.top, bounds.top, bounds.bottom - height,
        map.top - height, map.bottom].map(clampY));
      let best = preferred;
      let minOverlap = this.overlapArea(preferred, width, height, map);
      let bestScore = this.placementScore(preferred, preferred, point, width, height);
      for (const left of xs) for (const top of ys) {
        const candidate = {
          left, top,
          side: `${left + width / 2 >= point.x ? 'right' : 'left'}:${top + height / 2 >= point.y ? 'bottom' : 'top'}`
        };
        const overlap = this.overlapArea(candidate, width, height, map);
        const score = this.placementScore(candidate, preferred, point, width, height);
        if (overlap < minOverlap - 0.01 ||
            (Math.abs(overlap - minOverlap) <= 0.01 && score < bestScore)) {
          best = candidate;
          minOverlap = overlap;
          bestScore = score;
        }
      }
      return best;
    }

    _repositionTooltip() {
      if (!this._lastTipPosition) return;
      const { position, options, touch } = this._lastTipPosition;
      const point = MultiHighlightDeltaPlugin.clientPoint(position);
      const bounds = MultiHighlightDeltaPlugin.viewportBounds();
      if (point.x < bounds.left || point.x > bounds.right ||
          point.y < bounds.top || point.y > bounds.bottom) {
        this._handleMouseOut();
        return;
      }
      const $tooltip = $('#flotMultihighlightTip');
      if ($tooltip.length) this._positionTooltip($tooltip, position, options, touch, false);
    }

    _positionTooltip($tooltip, position, options, touch, animate) {
      const bounds = MultiHighlightDeltaPlugin.viewportBounds();
      const availableWidth = Math.floor(bounds.right - bounds.left);
      const availableHeight = Math.floor(bounds.bottom - bounds.top);
      if (availableWidth <= 0 || availableHeight <= 0) {
        this._handleMouseOut();
        return;
      }

      const element = $tooltip[0];
      // Save the previous visual position before cancelling an interrupted
      // desktop flip. During a finger drag, never animate positional changes.
      const firstRect = animate && !touch && this._tooltipSide !== null
        ? element.getBoundingClientRect() : null;
      if (this._tooltipFlipAnimation) {
        this._tooltipFlipAnimation.cancel();
        this._tooltipFlipAnimation = null;
      }

      // Lay out at its actual viewport-limited size before choosing a side.
      // max-content avoids the unnecessarily narrow mobile min-content table.
      // Measure the border box, including padding and borders.
      $tooltip.css({
        position: 'fixed',
        visibility: 'hidden',
        left: bounds.left,
        top: bounds.top,
        right: 'auto',
        bottom: 'auto',
        width: 'max-content',
        maxWidth: availableWidth + 'px',
        maxHeight: availableHeight + 'px',
        overflow: 'auto',
        pointerEvents: 'none'
      }).show();
      const measure = () => {
        const rect = element.getBoundingClientRect();
        return {
          width: Math.min(rect.width, availableWidth),
          height: Math.min(rect.height, availableHeight),
          overflowX: element.scrollWidth > element.clientWidth + 1,
          overflowY: element.scrollHeight > element.clientHeight + 1
        };
      };
      const point = MultiHighlightDeltaPlugin.clientPoint(position);
      const map = MultiHighlightDeltaPlugin.visibleMapBounds(bounds);
      // For a side-by-side layout, stay on the chart's side of the map
      // whenever the tooltip fits there. Only limit X: its Y must remain
      // free to follow the cursor within the entire visible viewport. The
      // plot itself is not a clipping rectangle (including on shared pages).
      const chart = map && MultiHighlightDeltaPlugin.clipToViewport(
        this.plot.getPlaceholder()[0]?.getBoundingClientRect?.(), bounds);
      const chartSide = chart && (chart.right <= map.left ? 'left' :
        chart.left >= map.right ? 'right' : null);
      const gap = 6;
      const minReadableWidth = 240;
      const natural = measure();
      let size = natural;
      const fitOnChartSide = (measured, space) => {
        if (!chartSide) return null;
        const region = chartSide === 'left'
          ? { ...bounds, right: map.left - space }
          : { ...bounds, left: map.right + space };
        if (measured.width > region.right - region.left ||
            measured.height > region.bottom - region.top) return null;
        return MultiHighlightDeltaPlugin.tooltipPlacement(point, region,
          measured.width, measured.height, options.tooltipOffsetX, options.tooltipOffsetY);
      };
      const fitOffMap = measured => map &&
        (fitOnChartSide(measured, gap) || fitOnChartSide(measured, 0) ||
         MultiHighlightDeltaPlugin.mapFreePlacement(point, bounds, map,
           measured.width, measured.height, options.tooltipOffsetX, options.tooltipOffsetY, gap) ||
         MultiHighlightDeltaPlugin.mapFreePlacement(point, bounds, map,
           measured.width, measured.height, options.tooltipOffsetX, options.tooltipOffsetY, 0));
      let placement = fitOffMap(size);

      if (map && !placement) {
        // A narrower column is useful only if all values remain readable.
        // Try wrapping metric names, but never reduce the font or force new
        // horizontal/vertical scrolling just to keep the panel off the map.
        const caps = [...new Set(
          [gap, 0].flatMap(space => MultiHighlightDeltaPlugin.freeRegions(bounds, map, space))
            .filter(region => region.bottom - region.top >= natural.height)
            .map(region => Math.floor(region.right - region.left))
            .filter(width => width >= minReadableWidth && width < natural.width)
        )].sort((a, b) => b - a);
        for (const cap of caps) {
          $tooltip.css({ maxWidth: cap + 'px' });
          const measured = measure();
          if ((measured.overflowX && !natural.overflowX) ||
              (measured.overflowY && !natural.overflowY)) continue;
          const candidate = fitOffMap(measured);
          if (candidate) {
            size = measured;
            placement = candidate;
            break;
          }
        }
        if (!placement && caps.length) {
          $tooltip.css({ maxWidth: availableWidth + 'px' });
          size = measure();
        }
      }

      const { width, height } = size;
      if (!placement) {
        placement = map
          ? MultiHighlightDeltaPlugin.minimalMapOverlap(point, bounds, map, width, height,
              options.tooltipOffsetX, options.tooltipOffsetY)
          : MultiHighlightDeltaPlugin.tooltipPlacement(point, bounds, width, height,
              options.tooltipOffsetX, options.tooltipOffsetY);
      }
      const overlapsMap = MultiHighlightDeltaPlugin.overlapArea(placement, width, height, map) > 0;
      $tooltip.toggleClass('flot-map-overlap', overlapsMap);

      // Oversized tables can be scrolled on touch devices after a tap, while
      // ordinary tooltips never intercept mouse or touch tracking.
      const overflow = size.overflowX || size.overflowY;
      $tooltip.css({
        left: placement.left,
        top: placement.top,
        visibility: 'visible',
        pointerEvents: touch && overflow ? 'auto' : 'none'
      });

      const sideChanged = this._tooltipSide !== null && this._tooltipSide !== placement.side;
      this._tooltipSide = placement.side;
      const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
      if (!firstRect || !sideChanged || reduceMotion || overlapsMap ||
          typeof element.animate !== 'function') return;

      // Preserve the short desktop side-switch animation, but only if both
      // endpoints fit the *new* tooltip dimensions and visible viewport.
      const dx = firstRect.left - placement.left;
      const dy = firstRect.top - placement.top;
      const inside = (rect, region) => rect.left >= region.left - 0.5 &&
        rect.top >= region.top - 0.5 &&
        rect.left + width <= region.right + 0.5 &&
        rect.top + height <= region.bottom + 0.5;
      const withinBounds = inside(firstRect, bounds);
      // Even map-free start/end positions can cross the map mid-animation.
      // Skip that flip when the swept bounding rectangle intersects the map.
      const swept = { left: Math.min(firstRect.left, placement.left),
        top: Math.min(firstRect.top, placement.top) };
      const sweptWidth = Math.abs(dx) + width;
      const sweptHeight = Math.abs(dy) + height;
      const crossesMap = MultiHighlightDeltaPlugin.overlapArea(swept, sweptWidth, sweptHeight, map) > 0;
      if (withinBounds && !crossesMap && Number.isFinite(dx) && Number.isFinite(dy) &&
          (Math.abs(dx) > 0.5 || Math.abs(dy) > 0.5)) {
        const animation = element.animate([
          { transform: `translate3d(${dx}px, ${dy}px, 0)` },
          { transform: 'translate3d(0, 0, 0)' }
        ], { duration: 200, easing: 'ease-out' });
        this._tooltipFlipAnimation = animation;
        animation.onfinish = () => {
          if (this._tooltipFlipAnimation === animation) this._tooltipFlipAnimation = null;
        };
      }
    }

    _handleMouseOut() {
      if (this._tooltipFlipAnimation) {
        this._tooltipFlipAnimation.cancel();
        this._tooltipFlipAnimation = null;
      }
      this._tooltipSide = null;
      this._lastTipPosition = null;
      if (this._rafId !== null) {
        cancelAnimationFrame(this._rafId);
        this._rafId = null;
      }
      this._pendingData = null;

      $('#flotMultihighlightTip').hide().removeClass('flot-map-overlap').css({
        top: 'auto',
        left: 'auto',
        right: 'auto',
        bottom: 'auto'
      });
    }
  }

  MultiHighlightDelta.init = function (plot) {
    new MultiHighlightDeltaPlugin(plot).initialize();
  };

  this.jQuery.plot.plugins.push({
    init: MultiHighlightDelta.init,
    options: MultiHighlightDelta.options,
    name: 'multihighlightdelta',
    version: '0.6'
  });

  return {};
});
