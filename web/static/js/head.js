/* global $, jQuery, localization, toggle_dark, lang */

// --------------------------------------------------------------
// Localization + page-level init (was: first inline <script>)
// --------------------------------------------------------------
const l10n_time  = HEAD_CONFIG.l10nTime || '';
const l10n_saved = localStorage.getItem('l10n_time');

$(document).ready(function () {

    localization = new Localization();
    if (l10n_saved !== l10n_time) {
        localization.clearCache();
        localization.loadTranslations();
        localStorage.setItem('l10n_time', l10n_time);
    }
    fetch(`/translations?lang=${lang}`);

    const visitortimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    fetch("/timezone?time=" + visitortimezone);

    $("#theme-switch").click(function () {
        toggle_dark();
    });

    let btn = $('#top-btn');
    $(window).scroll(function () {
        if ($(window).scrollTop() > 1000) {
            btn.addClass('show');
        } else {
            btn.removeClass('show');
        }
    });

    btn.on('click', function (e) {
        e.preventDefault();
        $('html, body').animate({scrollTop: 0}, 500);
    });

    $(".navbar-brand").click(() => {
        $("#wait_layout").show();
    });

    $("#wait_layout").hide();

    if (!HEAD_CONFIG.publicShare && HEAD_CONFIG.authPoll) auth();
});

// --------------------------------------------------------------
// CSRF token helpers (was: second inline <script>)
// --------------------------------------------------------------
function addCsrfTokenToForms() {
    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
    if (!tokenMeta) return;
    const token = tokenMeta.getAttribute('content');

    document.querySelectorAll('form').forEach(form => {
        let input = form.querySelector('input[name="csrf_token"]');
        if (input) {
            input.value = token;
        } else {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'csrf_token';
            input.value = token;
            form.appendChild(input);
        }
    });
}

// JSON-запросы не могут передать csrf_token через $_POST (PHP не парсит
// application/json в $_POST). Поэтому шлём кастомный заголовок,
// который читает auth_user.php из $_SERVER['HTTP_X_CSRF_TOKEN'].
(function patchFetchForCsrf() {
    if (window.__csrfFetchPatched) return;
    window.__csrfFetchPatched = true;

    const _fetch = window.fetch.bind(window);
    let shareMaintenanceRedirecting = false;
    let disabledRedirecting = false;

    window.fetch = function (input, init) {
        init = init || {};
        const method = (init.method || 'GET').toUpperCase();

        if (['POST', 'PUT', 'DELETE', 'PATCH'].includes(method)) {
            const tokenMeta = document.querySelector('meta[name="csrf-token"]');
            const token = tokenMeta ? tokenMeta.content : '';

            if (token) {
                if (init.headers instanceof Headers) {
                    if (!init.headers.has('X-CSRF-Token')) {
                        init.headers.set('X-CSRF-Token', token);
                    }
                } else {
                    init.headers = Object.assign(
                        { 'X-CSRF-Token': token },
                        init.headers || {}
                    );
                }
            }
        }

        const request = _fetch(input, init);
        if (!HEAD_CONFIG.publicShare) {
            if (!HEAD_CONFIG.torqueUser) return request;
            return request.then(response => {
                if (!response.url) return response;
                const url = new URL(response.url, window.location.href);
                if (url.origin !== window.location.origin) return response;
                const disabled = response.headers.get('X-Ratel-Auth') === 'disabled'
                    || (url.pathname === '/catch' && url.searchParams.get('c') === 'disabled');
                if (!disabled) return response;
                if (!disabledRedirecting) {
                    disabledRedirecting = true;
                    window.location.replace('/catch?c=disabled');
                }
                return new Promise(() => {});
            });
        }

        // Signed share pages can stay open when maintenance is enabled later.
        // PHP redirects their /plot and /api/share/remote requests to /catch,
        // which fetch() follows and exposes as an HTTP 423 response. Redirect
        // the whole tab before a caller tries to parse the HTML as JSON or
        // displays a misleading 'No data' / 'Server error' message.
        return request.then(response => {
            if (response.status !== 423) return response;
            if (!shareMaintenanceRedirecting) {
                shareMaintenanceRedirecting = true;
                window.location.replace('/catch?c=maintenance');
            }
            // Never let the old page process a maintenance response during
            // navigation. A rejected promise would trigger error dialogs.
            return new Promise(() => {});
        });
    };
})();

if (!HEAD_CONFIG.publicShare && HEAD_CONFIG.torqueUser) {
    const checkCSRFToken = function () {
        const tokenMeta  = document.querySelector('meta[name="csrf-token"]');
        const expiryMeta = document.querySelector('meta[name="csrf-token-expiry"]');
        const currentTime = Math.floor(Date.now() / 1000);

        if (tokenMeta && expiryMeta) {
            const expiryTime = parseInt(expiryMeta.content);

            if (currentTime > expiryTime + 60) {
                fetch('/auth', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'update-csrf-token'})
                })
                .then(response => {
                    if (response.status === 401) {
                        // сессия мертва — уходим на логин
                        location.href = '/';
                        return null;
                    }
                    return response.json();
                })
                .then(data => {
                    if (data === null) return;
                    tokenMeta.content = data.token;
                    expiryMeta.content = data.expiry;
                    addCsrfTokenToForms();
                    console.log('CSRF token updated');
                })
                .catch(error => console.error('Error updating CSRF token:', error));
            }
        }
    };
    setInterval(checkCSRFToken, 60000);
}

document.addEventListener('DOMContentLoaded', addCsrfTokenToForms);

// --------------------------------------------------------------
// auth() — heartbeat, polls every 5s
// --------------------------------------------------------------
function auth() {
    fetch("/auth", {method: "HEAD", cache: "no-store", headers: {'X-Ratel-Auth-Check': '1'}})
        .then(resp => {
            switch (resp.status) {
                case 200:
                    $("#offline_layout").hide();
                    if (!$('#redDialogOverLay').length) {
                        document.documentElement.style.overflow = '';
                    }
                    break;
                case 401:
                    location.href = '/';
                    break;
                case 403:
                    location.replace('/catch?c=disabled');
                    break;
                case 307:
                    location.href = '/maintenance';
                    break;
                default:
                    throw new Error('offline');
            }
        })
        .catch(() => {
            $("#offline_layout").show();
            document.documentElement.style.overflow = 'hidden';
        })
        .finally(() => setTimeout(auth, 5000));
}

// --------------------------------------------------------------
// Username in document.title
// --------------------------------------------------------------
const username = HEAD_CONFIG.username || '';
// Browser preferences on signed share links must not use the owner's login.
// Keep existing storage keys unchanged for regular signed-in users.
const storageUserPrefix = HEAD_CONFIG.publicShare ? 'ratel-public-share' : username;
if (username.trim() !== '') {
    document.title += ` - ${username}`;
}

window.addEventListener('load', function () {
    setTimeout(function () {
        document.documentElement.classList.remove('choices-pending');
    }, 300);
});

// Accessible keyboard controls for the existing checkbox-driven menus.
document.addEventListener('DOMContentLoaded', () => {
    for (const container of document.querySelectorAll('.menu-container')) {
        const toggle = container.querySelector('.menu-toggle');
        const button = container.querySelector('.menu-button');
        const menu = container.querySelector('.menu-list');
        if (!toggle || !button || !menu) continue;
        button.tabIndex = 0;
        button.setAttribute('role', 'button');
        menu.id ||= `${toggle.id}-items`;
        button.setAttribute('aria-controls', menu.id);
        button.setAttribute('aria-haspopup', 'menu');
        button.setAttribute('aria-label', (localization?.key || {})['menu.label'] || 'Menu');
        document.addEventListener('l10n:loaded', event => button.setAttribute('aria-label', event.detail?.['menu.label'] || 'Menu'));
        const items = () => [...menu.querySelectorAll('button:not(:disabled), a[href]')];
        function sync() {
            button.setAttribute('aria-expanded', String(toggle.checked));
            for (const item of items()) item.tabIndex = toggle.checked ? 0 : -1;
        }
        function open(value, focus = false) {
            toggle.checked = value;
            sync();
            if (focus) (value ? items()[0] || button : button).focus();
        }
        toggle.addEventListener('change', sync);
        button.addEventListener('keydown', event => {
            if (!['Enter', ' ', 'ArrowDown', 'Escape'].includes(event.key)) return;
            event.preventDefault();
            if (event.key === 'Escape') open(false, true);
            else open(event.key === 'ArrowDown' || !toggle.checked, true);
        });
        menu.addEventListener('keydown', event => {
            const available = items();
            if (event.key === 'Escape') { event.preventDefault(); open(false, true); return; }
            const index = available.indexOf(document.activeElement);
            let next;
            if (event.key === 'ArrowDown') next = (index + 1) % available.length;
            else if (event.key === 'ArrowUp') next = (index - 1 + available.length) % available.length;
            else if (event.key === 'Home') next = 0;
            else if (event.key === 'End') next = available.length - 1;
            else return;
            event.preventDefault();
            available[next]?.focus();
        });
        // Programmatic closure (Escape or redDialog.make) also synchronizes aria/tab order.
        container.addEventListener('redbox:menu-sync', sync);
        container.addEventListener('focusout', event => {
            if (toggle.checked && event.relatedTarget && !container.contains(event.relatedTarget)) open(false);
        });
        sync();
    }
});
