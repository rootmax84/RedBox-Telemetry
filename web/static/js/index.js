/* global $, jQuery, Choices, NoSleep, localization, redDialog, Cookies,
   initSlider, updCharts, resizeSplitter, markActiveSess, markCurrSess,
   initTableSorting, initMapLeaflet, extractValidSegmentsWithIndices,
   copyToClipboard, serverError, updatePlot, startPlotUpdates,
   stopPlotUpdates, handleSliderInit, alarm, rebuildMapFromRawPath,
   mapUpdRange, APP_CONFIG */

// Shared with share.js: initial fetch, table processing, map setup and
// progressive Flot rendering must all finish before the page is revealed.
const sessionInitialLoad = window.createSessionInitialLoad(Boolean(APP_CONFIG.imapdata));
window.sessionInitialLoad = sessionInitialLoad;

// =============================================================
// 1. Page bootstrap (was: first inline <script> in <body>)
// =============================================================
$(document).ready(function () {
    $(".copyright").html(`&copy; 2019-${(new Date).getFullYear()} RedBox Automotive`);

    if (!document.getElementById('plot_data')) {
        return;
    }

    let plotData = $('#plot_data');
    let lastValue = plotData.val() || [];

    let debounceTimer;
    function handleChange() {
        const newValue = plotDataChoices.getValue(true) || [];
        if (JSON.stringify(newValue) !== JSON.stringify(lastValue)) {
            lastValue = newValue;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                updCharts();
            }, 1500);
        }
    }

    const observer = new MutationObserver((mutations) => {
        if (!lastValue.length && $('#placeholder')[0] != undefined) {
            updCharts();
        }
    });

    const targetNode = $('#right-container')[0];

    if (targetNode) {
        observer.observe(targetNode, {childList: true, subtree: true});
    }

    plotDataChoices = new Choices('#plot_data', {
        removeItemButton: true,
        placeholder: true,
        shouldSort: false,
        itemSelectText: null,
        maxItemCount: 20,
        maxItemText: (maxItemCount) => {
            return `${localization.key['overdata']} ${maxItemCount}`;
        },
        noResultsText: localization.key['vars.nores'] || 'Oops, nothing found!',
        placeholderValue: localization.key['vars.placeholder'] || 'Choose data...',
        classNames: {
            containerInner: ['choices__inner', 'choices__inner__plot'],
        },
    });

    seshidtagChoices = new Choices('#seshidtag', {
        itemSelectText: null,
        shouldSort: false,
        noResultsText: localization.key['vars.nores'] || 'Oops, nothing found!',
    });

    for (const [key, selector] of Object.entries(sessionFilterSelectors)) {
        sessionFilterChoices[key] = createSessionFilterChoice(selector);
    }
    window.lastFilters = readSessionFilters();

    choicesReady();

    plotData.on('change', handleChange);

    // Sessions filters
    $('#selprofile, #selyear, #selmonth').on('change', function () {
        updateSessionList();
    });

    // Session select
    $('#seshidtag').on('change', function () {
        $('#wait_layout').show();
        $('#sessionForm').submit();
    });

    updCharts();
    if (window.history.replaceState) window.history.replaceState(null, null, window.location.href);
    resizeSplitter();
    streamColumn.init();
    initStreamDensity();
    markActiveSess();
    markCurrSess();
});

// =============================================================
// 2. Slider init (was: inline <script> before .slider-container)
// =============================================================
let jsTimeMap = [];
if (APP_CONFIG.itime !== null && APP_CONFIG.itime !== '') {
    jsTimeMap = String(APP_CONFIG.itime)
        .split(',')
        .map(Number)
        .filter(n => !isNaN(n))
        .reverse();
}
if (APP_CONFIG.hasSession && !APP_CONFIG.isAdmin && jsTimeMap.length &&
    typeof initSlider === 'function') {
    initSlider(jsTimeMap, jsTimeMap[0], jsTimeMap.at(-1));
}
window.jsTimeMap = jsTimeMap;

// =============================================================
// 3. Live Data toggle (was: inline <script> in Live DATA block)
// =============================================================
function logToggle() {
    if ($("#log").is(":hidden")) {
        $("#log").show();
        $("#log_toggle").html('↑');
    } else {
        $("#log").hide();
        $("#log_toggle").html('↓');
        msg_def.innerHTML = localization.key['import.label'];
        msg_ok.innerHTML = "";
        msg_err.innerHTML = "";
        document.getElementById('logFile').value = "";
        up_btn.hide();
        log_list.innerHTML = "";
    }
}

const noSleep = new NoSleep();
let streamBtn_svg = null;
let stream = false;
let src = null;
let streamMapFullscreen = false;
let streamPanelAnchor = null;
function streamText(key) {
    return localization.key[key] || key;
}

function syncStreamControls() {
    document.querySelectorAll('.stream-power').forEach(button => {
        const label = streamText(stream ? 'stream.stop' : 'stream.start');
        button.setAttribute('aria-pressed', String(stream));
        button.setAttribute('aria-label', label);
        button.title = label;
        button.querySelector('path').setAttribute('d', stream ? 'M5 5h14v14H5z' : 'M5 4v16l15-8z');
    });
    if (streamBtn_svg !== null) {
        streamBtn_svg.style.color = stream ? 'var(--theme-success)' : 'inherit';
        const button = streamBtn_svg.closest('a');
        if (button) {
            button.setAttribute('aria-pressed', String(stream));
            button.title = streamText(stream ? 'stream.stop' : 'stream.start');
        }
    }
    if (typeof window.syncGpsFilterControl === 'function') window.syncGpsFilterControl();
}

// Allow resizing the stream column without coupling it to the GPS map splitter.
// Saved in CSS pixels per account so switching sessions (including no-GPS ones)
// retains the preference. The active width is always clamped to both pane minima.
const streamColumn = (() => {
    const MIN_STREAM_WIDTH = 330;
    const MAX_STREAM_WIDTH = 430;
    // The table viewport reserves 8px for its scrollbar. Keep the chosen
    // width equal to the visible table, not the enclosing grid track.
    const SCROLLBAR_GUTTER = 8;
    // Reserve room for both chart and map where GPS exists; without GPS
    // only the chart needs a minimum width.
    const MIN_MAIN_WIDTH = document.getElementById('map') ? 824 : 500;
    const DEFAULT_WIDTH = 380;
    const STORAGE_KEY = `${storageUserPrefix}-stream_panel_width`;
    let workspace, handle;
    let preferredWidth = DEFAULT_WIDTH;
    let activePointer = null;
    let dragStartX = 0;
    let dragStartWidth = 0;
    let frame = null;
    let observer = null;
    let originalUserSelect = '';

    function bounds() {
        const computed = getComputedStyle(workspace);
        const gap = parseFloat(computed.columnGap) || 0;
        const handleWidth = handle.getBoundingClientRect().width || 12;
        return {
            min: MIN_STREAM_WIDTH,
            max: Math.min(MAX_STREAM_WIDTH,
                Math.max(MIN_STREAM_WIDTH, workspace.clientWidth - MIN_MAIN_WIDTH - handleWidth - gap * 2 - SCROLLBAR_GUTTER))
        };
    }

    function applyWidth() {
        if (!workspace || !handle) return;
        // The panel is stacked on narrower pages; retain its preference for wide layouts.
        const { min, max } = bounds();
        const width = Math.min(max, Math.max(min, preferredWidth));
        workspace.style.setProperty('--stream-panel-width', `${width}px`);
        handle.setAttribute('aria-valuenow', String(Math.round(width)));
        handle.setAttribute('aria-valuemax', String(Math.round(max)));
    }

    function scheduleWidth() {
        if (frame !== null) return;
        frame = requestAnimationFrame(() => {
            frame = null;
            applyWidth();
            // Flot already tracks its placeholder via ResizeObserver.
            // Only keep the map tiles aligned during dragging, if a map exists.
            if (typeof map !== 'undefined' && map) map.invalidateSize();
        });
    }

    function saveWidth() {
        try { localStorage.setItem(STORAGE_KEY, String(Math.round(preferredWidth))); }
        catch (_) { /* Storage can be disabled; resizing still works. */ }
    }

    function setWidth(width, persist = false) {
        const { min, max } = bounds();
        preferredWidth = Math.min(max, Math.max(min, width));
        scheduleWidth();
        if (persist) saveWidth();
    }

    function reset() {
        preferredWidth = DEFAULT_WIDTH;
        try { localStorage.removeItem(STORAGE_KEY); } catch (_) { /* Optional. */ }
        scheduleWidth();
    }

    function stopDrag(event) {
        if (activePointer === null || event.pointerId !== activePointer) return;
        activePointer = null;
        handle.classList.remove('is-dragging');
        document.body.style.userSelect = originalUserSelect;
        if (handle.hasPointerCapture(event.pointerId)) handle.releasePointerCapture(event.pointerId);
        saveWidth();
        // A single final redraw / bounds update after a drag, not on every pointer move.
        if (typeof mapResize === 'function') mapResize();
    }

    function init() {
        workspace = document.querySelector('.session-workspace');
        handle = document.getElementById('stream-resizer');
        if (!workspace || !handle) return;
        try {
            const saved = Number(localStorage.getItem(STORAGE_KEY));
            if (Number.isFinite(saved) && saved > 0) {
                // Migrate widths saved before the new 320–420px limits.
                preferredWidth = Math.min(MAX_STREAM_WIDTH, Math.max(MIN_STREAM_WIDTH, saved));
            }
        } catch (_) { /* Optional. */ }
        applyWidth();
        observer = new ResizeObserver(scheduleWidth);
        observer.observe(workspace);

        handle.addEventListener('pointerdown', event => {
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            if (!stream || streamMapFullscreen || getComputedStyle(handle).display === 'none') return;
            event.preventDefault();
            activePointer = event.pointerId;
            dragStartX = event.clientX;
            dragStartWidth = parseFloat(getComputedStyle(workspace).getPropertyValue('--stream-panel-width')) || DEFAULT_WIDTH;
            originalUserSelect = document.body.style.userSelect;
            document.body.style.userSelect = 'none';
            handle.classList.add('is-dragging');
            handle.setPointerCapture(event.pointerId);
        });
        handle.addEventListener('pointermove', event => {
            if (activePointer !== event.pointerId) return;
            setWidth(dragStartWidth + dragStartX - event.clientX);
        });
        handle.addEventListener('pointerup', stopDrag);
        handle.addEventListener('pointercancel', stopDrag);
        handle.addEventListener('lostpointercapture', event => {
            if (activePointer === event.pointerId) stopDrag(event);
        });
        handle.addEventListener('dblclick', reset);
        handle.addEventListener('keydown', event => {
            const keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];
            if (!keys.includes(event.key)) return;
            event.preventDefault();
            const { min, max } = bounds();
            if (event.key === 'Home') setWidth(min, true);
            else if (event.key === 'End') setWidth(max, true);
            else setWidth(preferredWidth + (event.key === 'ArrowLeft' ? 20 : -20), true);
        });
    }

    return { init, refresh: scheduleWidth };
})();

// The SSE response already includes a last-record badge as its final table row.
// Mirror it in the timeline slot, without changing the date formatting or
// creating a second source of truth. CSS shows only one copy at a time:
// centered below the chart on wide layouts; below the table otherwise.
function syncStreamLastRecord() {
    const slot = document.getElementById('stream-last-record-inline');
    const workspace = document.querySelector('.session-workspace');
    if (!slot || !workspace) return;
    const lastRow = document.querySelector('#stream > tr:last-child');
    const label = lastRow && lastRow.querySelector('.label.label-default, .label.label-warning');
    if (label) {
        slot.replaceChildren(label.cloneNode(true));
        slot.hidden = false;
        workspace.classList.add('stream-has-last-record');
    } else {
        slot.replaceChildren();
        slot.hidden = true;
        workspace.classList.remove('stream-has-last-record', 'stream-record-at-slider');
    }
}

// Compact the height-limited views if needed and distribute spare height in
// the desktop side column. Keep natural table layout so hidden GPS rows,
// wrapped metric names and the sticky header behave consistently in Gecko.
function updateStreamDensity() {
    const panel = document.getElementById('stream-panel');
    const viewport = document.getElementById('data');
    const table = viewport && viewport.querySelector('.live-data');
    if (!panel || !table || panel.hidden || !stream) return;
    const workspace = document.querySelector('.session-workspace');
    // Match the actual container-query layout, not page.clientWidth (which
    // includes padding and can disagree around the 1280px breakpoint).
    const sideColumn = !streamMapFullscreen && getComputedStyle(viewport).position === 'absolute';
    const canUseSliderSlot = sideColumn && workspace &&
        workspace.classList.contains('stream-has-last-record');

    panel.classList.remove('stream-compact');
    panel.style.removeProperty('--stream-row-extra');
    if (workspace) workspace.classList.toggle('stream-record-at-slider', !!canUseSliderSlot);

    // In stacked mode, let the page scroll normally. Fullscreen keeps its
    // existing compact/scroll behavior without stretching a table over the map.
    if (!sideColumn && !streamMapFullscreen) return;
    if (viewport.scrollHeight > viewport.clientHeight + 1) {
        panel.classList.add('stream-compact');
    }
    if (!sideColumn) return;

    // Status/loading badges have a single colspan cell; hidden GPS rows are
    // consumed elsewhere and must never take up space in the visible table.
    const metricRows = Array.from(table.tBodies[0].rows).filter(row =>
        !row.hidden && row.cells.length > 1 && !row.cells[0].hasAttribute('colspan')
    );
    const spare = viewport.clientHeight - table.getBoundingClientRect().height;
    if (metricRows.length && spare > 1) {
        // Allow half a pixel of rounding tolerance and distribute the rest
        // at subpixel precision, without introducing a redundant scrollbar.
        const extra = Math.floor((spare - 0.5) * 64 / (metricRows.length * 2)) / 64;
        panel.style.setProperty('--stream-row-extra', `${extra}px`);
    }
}

function initStreamDensity() {
    const viewport = document.getElementById('data');
    if (!viewport) return;
    let frame = null;
    const observer = new ResizeObserver(() => {
        if (frame !== null) return;
        frame = requestAnimationFrame(() => {
            frame = null;
            updateStreamDensity();
        });
    });
    observer.observe(viewport);
}

// Keep a single table/SSE connection when moving between page and map.
function setStreamMapFullscreen(mapInstance, enabled) {
    const panel = document.getElementById('stream-panel');
    if (!panel) return;
    streamMapFullscreen = enabled;
    const page = document.querySelector('.session-page');
    if (page) page.classList.toggle('map-fullscreen', enabled);
    if (enabled) {
        if (!streamPanelAnchor) {
            streamPanelAnchor = document.createComment('stream-panel-position');
            panel.before(streamPanelAnchor);
        }
        panel.classList.add('stream-map-overlay');
        mapInstance.getContainer().appendChild(panel);
    } else {
        panel.classList.remove('stream-map-overlay');
        if (streamPanelAnchor) {
            streamPanelAnchor.replaceWith(panel);
            streamPanelAnchor = null;
        }
    }
    syncStreamLayout();
    mapInstance.invalidateSize();
}

function syncStreamLayout() {
    const panel = document.getElementById('stream-panel');
    const workspace = document.querySelector('.session-workspace');
    if (panel) panel.hidden = !stream;
    if (workspace) workspace.classList.toggle('stream-enabled', stream && !streamMapFullscreen);
    streamColumn.refresh();
    // Reflow existing chart/map canvases after allocating or releasing the column.
    requestAnimationFrame(() => {
        updateStreamDensity();
        if (typeof plot !== 'undefined' && plot) {
            plot.resize();
            plot.setupGrid();
            plot.draw();
        }
        if (typeof mapResize === 'function') mapResize();
    });
}

function dataToggleCore() {
    if (!APP_CONFIG.hasSession || APP_CONFIG.isAdmin) return;
    if (stream) {
        stream = false;
        if (src) src.close();
        src = null;
        alarm.muted = true;
        noSleep.disable();
        stopPlotUpdates();
        // Rebuild the map before restoring the full range; streaming may have
        // added GPS points, and handleSliderInit also refreshes the chart.
        if (rawPath.length) rebuildMapFromRawPath();
        handleSliderInit();
        syncStreamControls();
        syncStreamLastRecord();
        syncStreamLayout();
        return;
    }

    // Use the same full-range reset as double-click/long tap, before stream
    // becomes true (the reset handler deliberately ignores stream mode).
    handleSliderInit();

    // Live updates append to the raw route. Temporarily display raw GPS so
    // streaming indices and heading arrays stay consistent with rawPath.
    // The persisted filter is restored by rebuildMapFromRawPath() on stop.
    if (typeof window.refreshGpsFilterView === 'function' &&
        typeof gpsFilterEnabled !== 'undefined' && gpsFilterEnabled) {
        window.refreshGpsFilterView(true);
    }

    // Set state synchronously so rapid clicks cannot create duplicate connections.
    const connection = new EventSource('/sessions/stream?id=' + encodeURIComponent(APP_CONFIG.sessionId));
    src = connection;
    stream = true;
    // Show once per activation, until the first SSE response replaces the row.
    const streamBody = document.getElementById('stream');
    const loadingRow = document.createElement('tr');
    const loadingCell = document.createElement('td');
    loadingCell.colSpan = 3;
    loadingCell.className = 'stream-loading';
    const loadingLabel = document.createElement('span');
    loadingLabel.className = 'label label-success';
    loadingLabel.textContent = streamText('stream.fetch.label');
    loadingCell.appendChild(loadingLabel);
    loadingRow.appendChild(loadingCell);
    streamBody.replaceChildren(loadingRow);
    syncStreamLastRecord();
    syncStreamLayout();
    syncStreamControls();
    connection.onmessage = event => {
        if (src !== connection || !stream) return;
        const viewport = document.getElementById('data');
        const scrollTop = viewport.scrollTop;
        $('#stream').html(event.data);
        syncStreamLastRecord();
        updateStreamDensity();
        viewport.scrollTop = scrollTop;
    };
    alarm.muted = false;
    try {
        const waking = noSleep.enable();
        if (waking && typeof waking.then === 'function') {
            waking.then(() => { if (!stream) noSleep.disable(); }).catch(() => {});
        }
    } catch (_) { /* Wake lock support must not prevent streaming. */ }
    updatePlot();
    startPlotUpdates();
}

function dataToggle() {
    dataToggleCore();
}

// =============================================================
// 4. Log upload dialog (was: inline <script> at bottom)
// =============================================================
// A clean EOF is not proof of success. The importer must send its final summary.
async function consumeImportStream(response, onEvent) {
    const reader = response.body.getReader();
    const decoder = new TextDecoder();
    let buffer = '', summary = null;
    function line(raw) {
        if (!raw.trim()) return;
        if (summary) throw new Error('Unexpected data after import summary');
        const event = JSON.parse(raw);
        if (!event || typeof event.type !== 'string') throw new Error('Invalid import event');
        if (event.type === 'summary') {
            const hasCounts = Number.isInteger(event.files_ok) && event.files_ok >= 0 &&
                Number.isInteger(event.files_failed) && event.files_failed >= 0;
            // Fatal errors from both current import endpoints omit file counts.
            if (!hasCounts && event.error !== true) throw new Error('Invalid import summary');
            summary = event;
        }
        onEvent(event);
    }
    try {
        while (true) {
            const { done, value } = await reader.read();
            if (done) break;
            buffer += decoder.decode(value, { stream: true });
            const lines = buffer.split('\n');
            buffer = lines.pop();
            for (const raw of lines) line(raw);
        }
        line(buffer + decoder.decode());
        if (!summary) throw new Error(localization.key['import.incomplete'] || 'Import result not confirmed');
        return summary;
    } catch (error) {
        try { await reader.cancel(); } catch (_) { /* connection may already be closed */ }
        throw error;
    } finally { reader.releaseLock(); }
}

function uploadLogDialog() {
    if (redDialog.current && !redDialog.current.options.canDismiss()) return;
    let reload_sw = false;
    let uploadInProgress = false;
    let readGeneration = 0;
    let processedFiles = [];
    let filesReady = false;
    const messageHtml = `<div class="drop-card" id="log">
         <div style="display:flex; justify-content:center; margin-bottom:10px;">
             <span class="label label-default" id="log-msg-def">${localization.key['import.label']}</span>
             <span class="label label-success" id="log-msg-ok"></span>
             <span class="label label-danger" id="log-msg-err"></span>
         </div>
         <div style="display:flex; justify-content:center;">
             <form method="POST" style="display:contents" enctype="multipart/form-data" onsubmit="return false">
                 <input class="btn btn-default" style="border-radius:5px" type="file" multiple name="file[]" id="logFile" accept=".txt,.csv">
                 <input class="btn btn-default upload-log-btn" id="log-upload-btn" type="submit" value="">
             </form>
         </div>
         <ul id="log-list"></ul>
    </div>`;

    redDialog.make({
        title: localization.key['dialog.result'],
        message: messageHtml,
        btnClassSuccessText: "OK",
        btnClassFail: "hidden",
        canDismiss: () => !uploadInProgress,
        canResolve: () => !uploadInProgress,
        onResolve: () => { if (reload_sw) window.location.href = '/'; },
        onDismiss: reason => { if (reload_sw && reason !== 'replaced') window.location.href = '/'; }
    });

    function appendLogListItem(text) {
        const li = document.createElement('li');
        li.style.fontFamily = 'monospace';
        li.textContent = text;
        log_list.appendChild(li);
    }

    function appendLogSeparator() {
        const hr = document.createElement('hr');
        log_list.appendChild(hr);
    }

    const importDialog = document.getElementById('redDialogWrap');
    if (!importDialog || !importDialog.querySelector('#logFile')) return;
    importDialog.style.width = 'auto';

    const dropArea = document.getElementById('log');
    const fl = document.getElementById('logFile');
    const msg_def = document.getElementById('log-msg-def');
    const msg_ok = document.getElementById('log-msg-ok');
    const msg_err = document.getElementById('log-msg-err');
    const up_btn = $('#log-upload-btn');
    const log_list = document.getElementById('log-list');

    up_btn.hide();

    dropArea.addEventListener('drop', drop);
    dropArea.addEventListener('dragover', dragover);
    dropArea.addEventListener('dragleave', dragleave);

    function drop(event) {
        event.preventDefault();
        dropArea.style.border = '';
        if (uploadInProgress) return;
        fl.files = event.dataTransfer.files;
        checkLog();
    }

    function dragover(event) {
        event.preventDefault();
        dropArea.style.borderColor = '#0eff00';
    }

    function dragleave(event) {
        event.preventDefault();
        dropArea.style.borderColor = '';
    }

    function readFileStart(file) {
        return new Promise((resolve, reject) => {
            const slice = file.slice(0, 2048);
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsText(slice);
        });
    }

    function detectTypeAndDate(startContent, fileName) {
        let logType = null;
        let logDate = null;

        function localizeMonth(str) {
            const months = {
                'янв': 'jan', 'фев': 'feb', 'мар': 'mar', 'апр': 'apr',
                'май': 'may', 'мая': 'may',
                'июн': 'jun', 'июл': 'jul', 'авг': 'aug',
                'сен': 'sep', 'окт': 'oct', 'ноя': 'nov', 'дек': 'dec',
                'ene': 'jan', 'feb': 'feb', 'mar': 'mar', 'abr': 'apr',
                'may': 'may', 'jun': 'jun', 'jul': 'jul', 'ago': 'aug',
                'sep': 'sep', 'oct': 'oct', 'nov': 'nov', 'dic': 'dec',
                'mär': 'mar', 'mrz': 'mar', 'mai': 'may', 'okt': 'oct', 'dez': 'dec'
            };
            let result = str.toLowerCase();
            for (let ru in months) {
                result = result.replace(new RegExp(ru + '\\.?', 'g'), months[ru]);
            }
            return result;
        }

        if (startContent.startsWith("TIME ECT")) {
            logType = 'redlog';
        } else if (startContent.includes("Device Time") || startContent.includes("GPS Time")) {
            logType = 'torque';
        } else {
            return { logType: null, logDate: null };
        }

        try {
            const lines = startContent.split("\n");
            if (logType === 'redlog') {
                if (lines.length >= 2) {
                    const timestamp = parseInt(lines[1].split(" ")[0]);
                    logDate = new Date(timestamp);
                    if (isNaN(logDate) || logDate.getFullYear() < 2000) throw new Error('');
                }
            } else {
                let headerLine = null;
                for (let line of lines) {
                    line = line.trim();
                    if (line.startsWith("Device Time") || line.startsWith("GPS Time")) {
                        headerLine = line;
                        break;
                    }
                }
                if (!headerLine) throw new Error('Header not found');
                const headers = headerLine.split(",").map(h => h.trim().toLowerCase());
                const deviceTimeIdx = headers.indexOf('device time');
                const gpsTimeIdx = headers.indexOf('gps time');

                let firstDataLine = null;
                for (let line of lines) {
                    line = line.trim();
                    if (line === '' || line.startsWith("GPS Time") || line.startsWith("Device Time")) continue;
                    firstDataLine = line;
                    break;
                }
                if (!firstDataLine) throw new Error('No data line');
                const cols = firstDataLine.split(",");

                let dateStr = null;
                if (deviceTimeIdx !== -1 && cols[deviceTimeIdx] && cols[deviceTimeIdx].trim() !== '-' && cols[deviceTimeIdx].trim() !== '') {
                    dateStr = cols[deviceTimeIdx].trim();
                } else if (gpsTimeIdx !== -1 && cols[gpsTimeIdx] && cols[gpsTimeIdx].trim() !== '-' && cols[gpsTimeIdx].trim() !== '') {
                    dateStr = cols[gpsTimeIdx].trim();
                }
                if (!dateStr) throw new Error('No date value');

                dateStr = localizeMonth(dateStr);
                logDate = new Date(dateStr);
                if (isNaN(logDate)) {
                    const parts = dateStr.split(' ');
                    if (parts.length >= 2) {
                        const dateParts = parts[0].split('-');
                        const timeParts = parts[1].split(':');
                        if (dateParts.length === 3 && timeParts.length === 3) {
                            const day = parseInt(dateParts[0]);
                            const monthIndex = ['jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec'].indexOf(dateParts[1].toLowerCase());
                            const year = parseInt(dateParts[2]);
                            const hours = parseInt(timeParts[0]);
                            const minutes = parseInt(timeParts[1]);
                            const secondsParts = timeParts[2].split('.');
                            const seconds = parseInt(secondsParts[0]);
                            const ms = secondsParts.length > 1 ? parseInt(secondsParts[1]) : 0;
                            if (!isNaN(day) && monthIndex !== -1 && !isNaN(year)) {
                                logDate = new Date(year, monthIndex, day, hours, minutes, seconds, ms);
                            }
                        }
                    }
                    if (isNaN(logDate)) throw new Error('Invalid date');
                }
            }
        } catch (e) {
            logDate = null;
        }

        return { logType, logDate };
    }

    async function checkLog() {
        if (uploadInProgress) return;
        const generation = ++readGeneration;
        filesReady = false;
        processedFiles = [];
        up_btn.hide();
        const isCurrent = () => generation === readGeneration && importDialog.isConnected;
        msg_def.innerHTML = "";
        msg_err.innerHTML = "";
        msg_ok.innerHTML = "";
        log_list.innerHTML = "";
        const log_data = document.getElementById('logFile');
        let size = 0;

        if (!log_data.files.length) {
            $("#log-list").css({"display": "none"});
            msg_def.innerHTML = localization.key['import.label'];
            up_btn.hide();
            return;
        } else {
            $("#log-list").css({"display": "grid"});
        }

        msg_def.innerHTML = localization.key['import.read'];

        for (let i = 0; i < log_data.files.length; i++) {
            size += log_data.files[i].size;
        }
        if (log_data.files.length > 10) {
            msg_def.innerHTML = "";
            msg_err.innerHTML = localization.key['import.warn.count'];
            up_btn.hide();
            return;
        }
        if (size > 52428800) {
            msg_def.innerHTML = "";
            msg_err.innerHTML = localization.key['import.warn.size'];
            up_btn.hide();
            return;
        }

        const filePromises = Array.from(log_data.files).map(async (file) => {
            try {
                const startContent = await readFileStart(file);
                if (!isCurrent()) return;
                const { logType, logDate } = detectTypeAndDate(startContent, file.name);
                if (!logType || !logDate) {
                    msg_def.innerHTML = "";
                    msg_err.innerHTML = localization.key['import.broken.label'];
                    msg_ok.innerHTML = "";
                    up_btn.hide();
                    appendLogListItem(` ${file.name} ${localization.key['import.broken.el']}`);
                    return;
                }

                const dateDMY = `${logDate.getFullYear()}-${(logDate.getMonth() + 1)}-${logDate.getDate()}`;
                const dateTime = Cookies.get('timeformat') === '12'
                    ? logDate.toLocaleString('en-US', { hour: 'numeric', minute: 'numeric', hour12: true })
                    : `${logDate.getHours()}:${('0' + logDate.getMinutes()).slice(-2)}`;
                const dateStr = `${localization.key['import.date']} ${dateDMY} ${dateTime})`;

                processedFiles.push({
                    name: file.name,
                    file: file,
                    type: logType
                });

                const typeLabel = logType === 'redlog' ? ' [RedManage]' : ' [Torque]';
                appendLogListItem(` ${file.name} ${dateStr} ${typeLabel}`);
            } catch (e) {
                if (!isCurrent()) return;
                msg_def.innerHTML = "";
                msg_err.innerHTML = localization.key['import.broken.label'];
                msg_ok.innerHTML = "";
                up_btn.hide();
                appendLogListItem(` ${file.name} ${localization.key['import.broken.el']}`);
            }
        });

        await Promise.all(filePromises);

        if (isCurrent() && processedFiles.length === log_data.files.length && processedFiles.length > 0) {
            filesReady = true;
            msg_def.innerHTML = "";
            msg_ok.innerHTML = localization.key['import.ready'];
            up_btn.show();
        }
    }

    async function submitLog(event) {
        event.preventDefault();
        if (uploadInProgress || !filesReady || !processedFiles.length) return;
        const logFile = document.getElementById('logFile');
        uploadInProgress = true;
        filesReady = false;
        const okButton = importDialog.querySelector('#redDialogBtnYes');
        if (okButton) okButton.disabled = true;
        try {
            up_btn.hide();
            msg_err.innerHTML = "";
            msg_def.innerHTML = "";
            msg_ok.classList.add("wait");
            msg_ok.innerHTML = localization.key['import.upload'];
            logFile.setAttribute("disabled", "");

            appendLogSeparator();

            const groups = {};
            for (const item of processedFiles) {
                if (!groups[item.type]) groups[item.type] = [];
                groups[item.type].push(item.file);
            }

            const endpoints = {
                redlog: '/import/redlog',
                torque: '/import/torque'
            };

            let hasErrors = false;
            const summaryMessages = [];
            let anyImported = false;

            // ────────────────────────────────────────────────────────
            // Обработка одного NDJSON-потока от import_*.php
            // ────────────────────────────────────────────────────────
            function handleEvent(type, evt) {
                const typeLabel = type === 'redlog' ? '[RedManage]' : '[Torque]';

                switch (evt.type) {
                    case 'error':
                        hasErrors = true;
                        msg_err.textContent = evt.message || 'Error';
                        break;

                    case 'file_start':
                        appendLogListItem(` ${evt.file} — ${localization.key['import.end']}`);
                        break;

                    case 'file_done':
                        if (evt.status === 'ok') {
                            anyImported = true;
                            const sessionsStr = evt.sessions ? ` (${evt.sessions})` : '';
                            appendLogListItem(` ✓ ${evt.file}${sessionsStr} ${typeLabel}`);
                        } else {
                            hasErrors = true;
                            appendLogListItem(` ✗ ${evt.file} — ${evt.message || 'error'}`);
                        }
                        break;

                    case 'summary':
                        if (evt.message) summaryMessages.push(evt.message);
                        if (evt.error || evt.files_failed > 0) {
                            hasErrors = true;
                            if (evt.message) msg_err.textContent = evt.message;
                        }
                        break;
                }
            }

            // ────────────────────────────────────────────────────────
            // Запуск обоих потоков параллельно
            // ────────────────────────────────────────────────────────
            const streamPromises = Object.keys(groups).map(async (type) => {
                const formData = new FormData();
                groups[type].forEach(file => {
                    formData.append('file[]', file, file.name);
                });

                try {
                    const response = await fetch(endpoints[type], {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Stream': '1' }
                    });

                    const contentType = response.headers.get('content-type') || '';

                    // Streaming-путь
                    if (contentType.includes('application/x-ndjson')
                        && response.body
                        && typeof response.body.getReader === 'function'
                    ) {
                        if (!response.ok) throw new Error(`HTTP ${response.status}`);
                        const summary = await consumeImportStream(response, evt => handleEvent(type, evt));
                        if (!summary.error && summary.files_ok + summary.files_failed !== groups[type].length) {
                            throw new Error(localization.key['import.incomplete']);
                        }
                        if (summary.files_ok > 0) anyImported = true;
                        return;
                    }

                    // Fallback: сервер не поддержал streaming (старый nginx, PHP-ошибка до header())
                    // или ответ не OK — читаем как текст.
                    const text = await response.text();
                    // Legacy plain-text responses have no machine-verifiable completion marker.
                    hasErrors = true;
                    appendLogListItem(` ${type}: ${text || ('HTTP ' + response.status)}`);
                    msg_err.textContent = localization.key['import.incomplete'];
                } catch (error) {
                    hasErrors = true;
                    appendLogListItem(` ✗ ${type}: ${error.message}`);
                }
            });

            await Promise.all(streamPromises);
            reload_sw = reload_sw || anyImported;

            if (hasErrors) {
                msg_ok.innerHTML = '';
                // msg_err уже заполнен через handleEvent('error') или fallback
                if (!msg_err.innerHTML.trim()) {
                    msg_err.innerHTML = localization.key['import.broken.label'];
                }
            } else {
                msg_ok.replaceChildren();
                summaryMessages.forEach((message, index) => {
                    if (index) msg_ok.appendChild(document.createElement('br'));
                    msg_ok.appendChild(document.createTextNode(message));
                });
                if (!summaryMessages.length) msg_ok.textContent = 'OK';
                reload_sw = true;
            }

        } catch (error) {
            msg_ok.textContent = '';
            msg_err.textContent = error.message || localization.key['import.incomplete'];
        } finally {
            msg_ok.classList.remove("wait");
            logFile.removeAttribute("disabled");
            logFile.value = '';
            processedFiles = [];
            uploadInProgress = false;
            if (okButton) okButton.disabled = false;
        }
    }

    // ── вешаем обработчики ──
    const form = document.querySelector('#redDialogWrap form');
    if (form) {
        form.addEventListener('submit', submitLog);
    }

    const fileInput = document.getElementById('logFile');
    if (fileInput) {
        fileInput.addEventListener('change', checkLog);
    }
}

// =============================================================
// 5. Session actions (was: inline <script> at bottom)
// =============================================================
let singleDeleteInFlight = false;
function delSession() {
    if (singleDeleteInFlight) return;
    $("#wait_layout").hide();
    const sessionId   = APP_CONFIG.sessionId   || '';
    const sessionDate = APP_CONFIG.sessionDate || '';
    const rangeStart = cutStart, rangeEnd = cutEnd;
    if (!sessionId.length) return;

    const formatTime = (timestamp) => {
        const date = new Date(timestamp);
        return Cookies.get('timeformat') == '12'
            ? date.toLocaleTimeString('en-US')
            : date.toLocaleTimeString('ru-RU');
    };

    let messageText = `${localization.key['dialog.del.session']} (${sessionDate})`;
    if (rangeStart !== null && rangeEnd !== null) {
        const startTime = formatTime(rangeStart);
        const endTime   = formatTime(rangeEnd);
        messageText += ` <strong>${localization.key['dialog.del.range']}</strong> ${startTime} - ${endTime}`;
    }
    messageText += "?";

    const dialogOpt = {
        title: localization.key['dialog.confirm'],
        btnClassSuccessText: localization.key['dialog.delete'],
        btnClassFailText:    localization.key['dialog.cancel'],
        btnClassFail: "btn btn-info btn-sm",
        message: messageText,
        onResolve: function () {
            if (singleDeleteInFlight) return;
            singleDeleteInFlight = true;
            const unlock = () => { singleDeleteInFlight = false; $("#wait_layout").hide(); };
            const fd = new FormData();
            fd.append('deletesession', sessionId);
            if (rangeStart !== null && rangeEnd !== null) {
                fd.append('cutstart', rangeStart);
                fd.append('cutend',   rangeEnd);
            }

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            $("#wait_layout").show();

            fetch('/sessions/delete-one', {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
            .then(async r => {
                const ct = r.headers.get('content-type') || '';
                if (!ct.includes('application/json')) {
                    throw new Error(`Unexpected response (HTTP ${r.status})`);
                }
                const data = await r.json();
                if (data.reload) { location.href = '/logout'; return; }
                if (!r.ok) throw new Error(data.error || `HTTP ${r.status}`);
                if (data.status === 'done' && data.redirect) {
                    location.href = data.redirect;
                    return;
                }
                if (data.status === 'accepted' && data.task_id) {
                    $("#wait_layout").hide();
                    pollHeavyTask(data.task_id, {
                        taskType: 'delete_sessions',
                        onDone: () => location.reload(),
                        onFail: unlock,
                    });
                    return;
                }
                throw new Error(data.error || 'Unknown response');
            })
            .catch(err => {
                unlock();
                serverError(err.message);
            });
        },
        onReject: function () { return; }
    };

    redDialog.make(dialogOpt);
}

function exportSession(type) {
    $("#wait_layout").hide();
    const sessionId = APP_CONFIG.sessionId || '';
    const sessionDate = APP_CONFIG.sessionDate || '';
    const rangeStart = cutStart, rangeEnd = cutEnd;

    const formatTime = (timestamp) => {
        const date = new Date(timestamp);
        if (Cookies.get('timeformat') === '12') {
            return date.toLocaleTimeString('en-US');
        } else {
            return date.toLocaleTimeString('ru-RU');
        }
    };

    let messageText = `${localization.key['dialog.export']} ${type} (${sessionDate})`;
    if (rangeStart !== null && rangeEnd !== null) {
        const startTime = formatTime(rangeStart);
        const endTime = formatTime(rangeEnd);
        messageText += ` <strong>${localization.key['dialog.del.range']}</strong> ${startTime} - ${endTime}`;
    }
    messageText += "?";

    let dialogOpt = {
        title: localization.key['dialog.confirm'],
        btnClassSuccessText: localization.key['dialog.export'],
        btnClassFailText: localization.key['dialog.cancel'],
        btnClassFail: "btn btn-info btn-sm",
        message: messageText,
        onResolve: function () {
            let url = `/sessions/export?sid=${sessionId}&filetype=${type.toLowerCase()}`;
            if (rangeStart !== null && rangeEnd !== null) {
                url += `&cutstart=${rangeStart}&cutend=${rangeEnd}`;
            }
            location.href = url;
        }
    };
    redDialog.make(dialogOpt);
}

function mergeSessions() {
    location.href = "/sessions/merge?mergesession=" + encodeURIComponent(APP_CONFIG.sessionId || '');
}

function shareSession() {
    const id = APP_CONFIG.sessionId;
    if (!id) return;

    // Наличие GPS в сессии: APP_CONFIG.imapdata приходит с сервера и уже
    // учитывает sessions_filter. Пустая строка -> GPS нет.
    const hasGps = typeof APP_CONFIG.imapdata === 'string'
                && APP_CONFIG.imapdata.length > 0;

    function doShare(includeGps) {
        $(".fetch-data").css("display", "block");
        $(".share-img").css("pointer-events", "none");

        fetch('/sign', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, include_gps: !!includeGps })
        })
        .then(response => response.json())
        .then(result => {
            if (!result.signature || !result.share) {
                throw new Error(result.error || 'Share failed');
            }

            const sig  = result.signature;
            const slug = result.share;
            const gps  = includeGps ? '1' : '0';
            const url  = `${window.location.origin}/share`
                       + `?u=${encodeURIComponent(slug)}`
                       + `&id=${encodeURIComponent(id)}`
                       + `&sig=${encodeURIComponent(sig)}`
                       + `&gps=${gps}`;

            if (navigator.share) {
                return navigator.share({
                    text: `${new Date(Number(id)).toLocaleString()}`,
                    url: url,
                }).catch((err) => {
                    if (err.name !== 'AbortError') throw err;
                }).finally(() => {
                    $(".fetch-data").css("display", "none");
                    $(".share-img").css("pointer-events", "auto");
                });
            }

            $(".fetch-data").css("display", "none");
            $(".share-img").css("pointer-events", "auto");

            redDialog.make({
                title: localization.key['dialog.confirm'],
                message: localization.key['share.dialog.text'],
                btnClassSuccessText: localization.key['btn.yes'],
                btnClassFailText: localization.key['btn.no'],
                btnClassFail: "btn btn-info btn-sm",
                onResolve: function () {
                    copyToClipboard(url);
                }
            });
        })
        .catch(err => {
            $(".fetch-data").css("display", "none");
            $(".share-img").css("pointer-events", "auto");
            serverError(err);
        });
    }

    if (hasGps) {
        redDialog.make({
            title: localization.key['share.gps.title'],
            message: localization.key['share.gps.prompt'],
            btnClassSuccessText: localization.key['btn.yes'],
            btnClassFailText: localization.key['btn.no'],
            btnClassFail: "btn btn-info btn-sm",
            onResolve: () => doShare(true),
            rejectOnDismiss: false,
            onReject:  () => doShare(false)
        });
    } else {
        doShare(false);
    }
}

function addToFavorite() {
    const id = APP_CONFIG.sessionId;
    const isFavorite = $('.favorite').hasClass('favorite-en');
    const method = isFavorite ? 'DELETE' : 'POST';

    $(".fetch-data").css("display", "block");
    $(".favorite").css("pointer-events", "none");

    fetch('/sessions/favorite', {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    })
    .then(response => {
        if (!response.ok) throw new Error('Network error');
        return response.json();
    })
    .then(result => {
        if (result.status === 'success') {
            if (result.action === 'added') {
                $('.favorite').addClass('favorite-en');
            } else if (result.action === 'deleted') {
                $('.favorite').removeClass('favorite-en');
            }
        }
    })
    .catch(err => {
        serverError(err);
    })
    .finally(() => {
        $(".fetch-data").css("display", "none");
        $(".favorite").css("pointer-events", "auto");
    });
}

let sessionFilterGeneration = 0;
let sessionFilterController = null;
const sessionFilterSelectors = { profile: '#selprofile', year: '#selyear', month: '#selmonth' };
const sessionFilterChoices = {};

function readSessionFilters() {
    return Object.fromEntries(Object.entries(sessionFilterSelectors).map(([key, selector]) =>
        [key, $(selector).val() || '']));
}

function createSessionFilterChoice(selector) {
    const select = document.querySelector(selector);
    const choice = new Choices(select, { searchEnabled: false, itemSelectText: null, shouldSort: false });
    select._choices = choice;
    return choice;
}

function restoreSessionFilters(filters) {
    if (!filters) return;
    for (const [key, selector] of Object.entries(sessionFilterSelectors)) {
        if (($(selector).val() || '') === filters[key]) continue;
        // Rebuild rather than setChoiceByValue: Choices refuses disabled placeholders.
        const choice = sessionFilterChoices[key];
        if (choice) choice.destroy();
        $(selector).val(filters[key]);
        if (choice) sessionFilterChoices[key] = createSessionFilterChoice(selector);
    }
}

function updateSessionList() {
    const generation = ++sessionFilterGeneration;
    if (sessionFilterController) sessionFilterController.abort();
    const controller = new AbortController();
    sessionFilterController = controller;
    const currentSessionId = APP_CONFIG.sessionId || '';
    sid = currentSessionId;
    const filters = readSessionFilters();
    const { year, month } = filters;
    const profile = filters.profile === localization.key['profile.ns'] ? 'Not Specified' : filters.profile;

    $('.fetch-data').css('display', 'block');
    // Do not allow navigation using a list belonging to the previous filters.
    if (seshidtagChoices) seshidtagChoices.disable();

    let url = `/sessions/filtered/?current_id=${encodeURIComponent(currentSessionId)}`;

    if (year && year !== 'ALL' && year !== '') {
        url += `&year=${encodeURIComponent(year)}`;
    }
    if (month && month !== 'ALL' && month !== '') {
        url += `&month=${encodeURIComponent(month)}`;
    }
    if (profile && profile !== 'ALL' && profile !== '') {
        url += `&profile=${encodeURIComponent(profile)}`;
    }

    fetch(url, { signal: controller.signal })
        .then(response => {
            if (!response.ok) throw new Error(`Network error: ${response.status}`);
            return response.json();
        })
        .then(data => {
            if (generation !== sessionFilterGeneration) return;
            sessionFilterController = null;
            if (!data || !Array.isArray(data.sessions)) throw new Error('Invalid session list response');
            const allOptions = [];
            const sessionCount = data.sessions.length;

            const translate = localization.key['filter.found'];
            const placeholderText = sessionCount
                ? `${translate}: ${sessionCount}`
                : `${translate}: 0`;

            if (data.sessions && data.sessions.length > 0) {
                data.sessions.forEach(session => {
                    let optionText = session.date;

                    if (session.profile) {
                        optionText += ` (${localization.key['sel.profile'] || 'Profile'}: ${session.profile})`;
                    }

                    const showSessionLength = !!APP_CONFIG.showSessionLength;
                    if (showSessionLength && session.duration) {
                        optionText += ` (${localization.key['get.sess.length'] || 'Length'}: ${session.duration})`;
                    }

                    if (session.ip) {
                        optionText += ` (IP: ${session.ip})`;
                    }
                    if (session.active) {
                        optionText += ` ${session.active}`;
                    }
                    if (session.selected) {
                        optionText += ` ${localization.key['get.sess.curr'] || '(current)'}`;
                    }

                    allOptions.push({
                        value: session.id,
                        label: optionText,
                        selected: session.selected,
                    });
                });

                seshidtagChoices.destroy();

                const selectElement = document.getElementById('seshidtag');
                if (selectElement) {
                    selectElement.disabled = false;
                    selectElement.innerHTML = '';
                    allOptions.forEach(option => {
                        const opt = document.createElement('option');
                        opt.value = option.value;
                        opt.textContent = option.label;
                        if (option.selected) {
                            opt.selected = true;
                        }
                        selectElement.appendChild(opt);
                    });
                }

                seshidtagChoices = new Choices('#seshidtag', {
                    itemSelectText: null,
                    shouldSort: false,
                    noResultsText: localization.key['vars.nores'] || 'No sessions found',
                    placeholder: true,
                    placeholderValue: placeholderText,
                });

                window.seshidtagChoices = seshidtagChoices;
            } else {
                seshidtagChoices.destroy();

                const selectElement = document.getElementById('seshidtag');
                if (selectElement) {
                    selectElement.disabled = false;
                    selectElement.innerHTML = '';
                    const noSessionOption = document.createElement('option');
                    noSessionOption.value = '';
                    noSessionOption.textContent = localization.key['vars.nores'] || 'No sessions found';
                    noSessionOption.disabled = true;
                    selectElement.appendChild(noSessionOption);
                }

                seshidtagChoices = new Choices('#seshidtag', {
                    itemSelectText: null,
                    shouldSort: false,
                    noResultsText: localization.key['vars.nores'] || 'No sessions found',
                    placeholder: true,
                    placeholderValue: placeholderText,
                });

                window.seshidtagChoices = seshidtagChoices;
            }

            // The form's hidden filters must always describe the list currently displayed.
            $('#hiddenProfile').val(profile);
            $('#hiddenYear').val(year);
            $('#hiddenMonth').val(month);
            window.lastFilters = filters;
            if (sessionCount) { markActiveSess(); markCurrSess(); }
            $('.fetch-data').css('display', 'none');
        })
        .catch(error => {
            if (generation !== sessionFilterGeneration) return;
            sessionFilterController = null;
            restoreSessionFilters(window.lastFilters);
            if (seshidtagChoices) seshidtagChoices.enable();
            $('.fetch-data').css('display', 'none');
            serverError(error);
        });
}

// =============================================================
// 6. Map init (was: inline <script> at bottom of session block)
// =============================================================
window.rawPath = APP_CONFIG.imapdata
    ? JSON.parse('[' + APP_CONFIG.imapdata + ']')
    : [];

if (!rawPath.length) {
    $('#map-div').hide();
} else {
    // Identical GPS segmentation/time index on /index, /share and Stream reset.
    window.MapData = buildGpsDisplayMapData(window.rawPath);

    window.chartRangeStart = 0;
    window.chartRangeEnd = 0;

    initMap = initMapLeaflet;
    jsCBinitMap = () => $(document).ready(() => {
        try {
            initMap();
        } finally {
            sessionInitialLoad.markMapReady();
        }
    });
    jsCBinitMap();
}

// =============================================================
// 7. Admin: sort users table (was: inline <script> in admin block)
// =============================================================
if (APP_CONFIG.isAdmin && document.querySelector('.users-list')) {
    initTableSorting('.users-list');
}
