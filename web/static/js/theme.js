/* The shared header loads this before the stylesheets, so the first paint
   already uses the saved theme. Keep legacy storage keys/values intact. */
(() => {
    'use strict';
    const root = document.documentElement;
    const cfg = window.HEAD_CONFIG || {};
    const user = cfg.publicShare ? 'ratel-public-share' : (cfg.themeUsername || cfg.username);
    // A force-light page must not read, write or react to any saved theme.
    const key = !cfg.forceLightTheme && typeof user === 'string' && user.trim() ? `${user}-theme` : null;
    const normalize = value => String(value || '').includes('dark') ? 'dark' : 'light';

    function savedTheme() {
        try {
            return key ? normalize(localStorage.getItem(key)) : 'light';
        } catch (_) {
            return 'light';
        }
    }

    function syncSwitch() {
        const control = document.getElementById('theme-switch');
        if (!control) return;
        control.setAttribute('aria-pressed', String(root.dataset.theme === 'dark'));
    }

    function applyTheme(theme, notify = true) {
        const changed = root.dataset.theme !== theme;
        root.dataset.theme = theme;
        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.content = theme === 'dark' ? '#252728' : '#e6e6e6';
        syncSwitch();
        if (notify && changed) {
            document.dispatchEvent(new CustomEvent('redbox:themechange', { detail: { theme } }));
        }
    }

    applyTheme(savedTheme(), false);

    // Keep the existing public function used by head.js; no stylesheet swapping.
    window.toggle_dark = () => {
        if (!key) return;
        const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try {
            localStorage.setItem(key, theme === 'dark' ? 'dark' : 'default');
        } catch (_) {
            // The current page still switches if persistent storage is blocked.
        }
        applyTheme(theme);
    };

    window.addEventListener('storage', event => {
        if (key && (event.key === key || event.key === null)) applyTheme(savedTheme());
    });

    document.addEventListener('DOMContentLoaded', () => {
        const control = document.getElementById('theme-switch');
        if (!control) return;
        control.tabIndex = 0;
        control.setAttribute('role', 'button');
        const setLabel = translations => {
            const label = translations?.['theme.toggle'] || 'Dark theme';
            control.setAttribute('aria-label', label);
            control.title = label;
        };
        setLabel(typeof localization !== 'undefined' ? localization?.key : null);
        document.addEventListener('l10n:loaded', event => setLabel(event.detail));
        syncSwitch();
        control.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                window.toggle_dark();
            }
        });
    });
})();
