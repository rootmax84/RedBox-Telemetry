/* global $, jQuery, localization, checkCfg, l10n_loaded,
   copyToClipboard, redDialog, serverError, REMOTE_CONFIG */

// --------------------------------------------------------------
// MCU data → localStorage (was: top of inline <script>)
// --------------------------------------------------------------
let data = REMOTE_CONFIG.dataStr
    ? JSON.parse('[' + REMOTE_CONFIG.dataStr + ']')
    : [];
// The page's server-provided bytes are authoritative; optional browser cache is
// refreshed only by the confirmed-state logic in remote.js.

// Shared viewers have no device API token; only owner pages receive it.
const token = REMOTE_CONFIG.hasUid ? undefined : REMOTE_CONFIG.token;

// --------------------------------------------------------------
// Tabs, lang-switch, drag-n-drop (was: DOMContentLoaded block)
// --------------------------------------------------------------
document.addEventListener('DOMContentLoaded', function () {
    const interval = setInterval(() => {
        if (l10n_loaded) {
            $('.container-remote').css('display', 'block');
            $('.fetch-data').css('display', 'none');
            clearInterval(interval);
        }
    }, 100);

    // Like /settings, keep the active tab in the current URL so reloads,
    // direct links and browser Back/Forward restore the same view.
    const tabs = Array.from(document.querySelectorAll('.container-remote .tabs .tab[data-tab]'));
    const panels = new Map(tabs.map(tab => [tab.dataset.tab, document.getElementById(tab.dataset.tab)]));
    const defaultTab = 'boost';

    function tabFromUrl() {
        const requested = new URLSearchParams(window.location.search).get('tab');
        return panels.get(requested) ? requested : defaultTab;
    }

    function activateTab(id, updateHistory = false) {
        if (!panels.get(id)) return;

        for (const tab of tabs) {
            const active = tab.dataset.tab === id;
            tab.classList.toggle('active', active);
            panels.get(tab.dataset.tab)?.classList.toggle('active', active);
        }

        if (updateHistory) {
            const url = new URL(window.location.href);
            // Preserve all other parameters, including u and sig on shared links.
            if (id === defaultTab) url.searchParams.delete('tab');
            else url.searchParams.set('tab', id);
            if (url.href !== window.location.href) window.history.pushState(null, '', url);
        }
    }

    tabs.forEach(tab => tab.addEventListener('click', () => activateTab(tab.dataset.tab, true)));
    window.addEventListener('popstate', () => activateTab(tabFromUrl()));
    activateTab(tabFromUrl());

    if (REMOTE_CONFIG.hasUid) {
        const langSwitch   = document.getElementById('lang-switch');
        const selectedLang = document.getElementById('selected-lang');
        const langOptions  = document.getElementById('lang-options');

        function closeDropdown() {
            langOptions.classList.remove('show');
        }

        selectedLang.addEventListener('click', function (event) {
            event.stopPropagation();
            if (langOptions.classList.contains('show')) {
                closeDropdown();
            } else {
                langOptions.classList.add('show');
            }
        });

        langOptions.querySelectorAll('li').forEach(option => {
            option.addEventListener('click', function () {
                const selectedValue = this.getAttribute('data-value');
                closeDropdown();

                fetch(`/translations?lang=${selectedValue}`)
                    .then(() => {
                        localization.setLang(selectedValue);
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
            });
        });

        document.addEventListener('click', function (event) {
            if (!langSwitch.contains(event.target)) {
                closeDropdown();
            }
        });
    }

    let dropArea = document.getElementById('log');
    let fl = document.getElementById('cfgFile');

    dropArea.addEventListener('drop', drop);
    dropArea.addEventListener('dragover', dragover);
    dropArea.addEventListener('dragleave', dragleave);

    function drop(event) {
        event.preventDefault();
        dropArea.style.border = '';
        fl.files = event.dataTransfer.files;
        checkCfg();
    }

    function dragover(event) {
        event.preventDefault();
        dropArea.style.borderColor = '#0eff00';
    }

    function dragleave(event) {
        event.preventDefault();
        dropArea.style.borderColor = '';
    }
});

// --------------------------------------------------------------
// shareRemote() — defined only when NOT viewing a shared remote
// (was: <?php if (!isset($uid)) { ?> block)
// --------------------------------------------------------------
if (!REMOTE_CONFIG.hasUid) {
    window.shareRemote = function () {
        $(".fetch-data").css("display", "block");
        $(".share-img").css("pointer-events", "none");

        fetch('/sign', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({})
        })
        .then(response => response.json())
        .then(result => {
            if (!result.signature || !result.share) {
                throw new Error(result.error || 'Share failed');
            }

            const sig  = result.signature;
            const slug = result.share;
            const url  = `${window.location.origin}/share/remote`
                       + `?u=${encodeURIComponent(slug)}`
                       + `&sig=${encodeURIComponent(sig)}`;

            if (navigator.share) {
                return navigator.share({
                    text: '',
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
    };
}
