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
          position: 'absolute',
          display: 'none',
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
        onMouseOut: () => ctx._handleMouseOut()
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

        plot.getPlaceholder().on('plothover plottouchmove', handlerProxies.onPlotHover);
        plot.getPlaceholder().on('mouseout touchend', handlerProxies.onMouseOut);

        ctx.tooltipTemplate = MultiHighlightDeltaPlugin.compileTemplate(options.tooltipTemplate);
        ctx.dataPointTemplate = MultiHighlightDeltaPlugin.compileTemplate(options.dataPointTemplate);
      });

      this.plot.hooks.shutdown.push((plot) => {
        plot.getPlaceholder().off('plothover plottouchmove', handlerProxies.onPlotHover);
        plot.getPlaceholder().off('mouseout touchend', handlerProxies.onMouseOut);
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
      if (this._rafId) {
        cancelAnimationFrame(this._rafId);
        this._rafId = null;
      }
      this._pendingData = { event, position, item };
      this._rafId = requestAnimationFrame(() => {
        this._processHover(this._pendingData.event, this._pendingData.position, this._pendingData.item);
        this._pendingData = null;
        this._rafId = null;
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

      let xPositionProperty = 'left';
      let yPositionProperty = 'top';
      let xPosition = position.pageX + options.tooltipOffsetX;
      let yPosition = position.pageY + options.tooltipOffsetY;

      $tooltip.html(tooltipText);
      const tooltipWidth = $tooltip.width();
      const tooltipHeight = $tooltip.height();
      const css = {
        top: 'auto',
        left: 'auto',
        right: 'auto',
        bottom: 'auto'
      };

      const pageWidth = window.innerWidth;
      const pageHeight = window.innerHeight;
      const plotWidth = $('#placeholder').width();

      css.width = plotWidth <= 650 ? 'min-content' : 'auto';

      if (xPosition + tooltipWidth > plotWidth) {
        xPositionProperty = 'right';
        xPosition = pageWidth - position.pageX + options.tooltipOffsetX;
      }
      if (yPosition + tooltipHeight > pageHeight) {
        yPositionProperty = 'bottom';
        yPosition = pageHeight - position.pageY + options.tooltipOffsetY;
      }

      css[xPositionProperty] = xPosition;
      css[yPositionProperty] = yPosition;

      // Keep the original cursor-following behavior. Animate only when the
      // tooltip switches sides (left/right or top/bottom), never every hover.
      const nextSide = `${xPositionProperty}:${yPositionProperty}`;
      const sideChanged = this._tooltipSide !== null && this._tooltipSide !== nextSide;
      const tipElement = $tooltip[0];
      const reduceMotion = sideChanged && window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const useFlip = sideChanged && !reduceMotion &&
        tipElement && typeof tipElement.animate === 'function';

      // Reading the current visual rectangle also handles an interrupted FLIP:
      // a second switch starts exactly where the first animation currently is.
      const firstRect = useFlip ? tipElement.getBoundingClientRect() : null;
      if (sideChanged && this._tooltipFlipAnimation) {
        this._tooltipFlipAnimation.cancel();
        this._tooltipFlipAnimation = null;
      }

      $tooltip.css(css).show();
      this._tooltipSide = nextSide;

      if (useFlip) {
        const lastRect = tipElement.getBoundingClientRect();
        const dx = firstRect.left - lastRect.left;
        const dy = firstRect.top - lastRect.top;
        if (Number.isFinite(dx) && Number.isFinite(dy) &&
            (Math.abs(dx) > 0.5 || Math.abs(dy) > 0.5)) {
          // transform is compositor-friendly, and no layout is measured on
          // ordinary hover updates. Normal cursor tracking remains immediate.
          const animation = tipElement.animate([
            { transform: `translate3d(${dx}px, ${dy}px, 0)` },
            { transform: 'translate3d(0, 0, 0)' }
          ], { duration: 200, easing: 'ease-out' });
          this._tooltipFlipAnimation = animation;
          animation.onfinish = () => {
            if (this._tooltipFlipAnimation === animation) {
              this._tooltipFlipAnimation = null;
            }
          };
        }
      }
    }

    _handleMouseOut() {
      if (this._tooltipFlipAnimation) {
        this._tooltipFlipAnimation.cancel();
        this._tooltipFlipAnimation = null;
      }
      this._tooltipSide = null;
      if (this._rafId) {
        cancelAnimationFrame(this._rafId);
        this._rafId = null;
        this._pendingData = null;
      }

      $('#flotMultihighlightTip').hide().css({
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
