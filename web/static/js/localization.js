let localization, lang;
let l10n_loaded = false;

class Localization {
    constructor() {
        this.supportedLanguages = ['en', 'ru', 'es', 'de'];
        this.cacheKey = 'translations-cache';
        this.serverLocale = this.supportedLanguages.includes(HEAD_CONFIG.l10nLocale) ? HEAD_CONFIG.l10nLocale : 'en';
        this.serverCatalog = HEAD_CONFIG.l10nCatalog || {};
        this.translations = this.serverCatalog;
        this.catalogLocale = this.serverLocale;
        this.catalogs = new Map();
        if (typeof this.serverCatalog['login.signin'] === 'string') this.catalogs.set(this.serverLocale, this.serverCatalog);
        this.requestId = 0;
        this.translationNodes = new WeakMap();
        const saved = this.readStorage('language');
        this.currentLang = this.supportedLanguages.includes(saved) ? saved
            : this.serverLocale;
        lang = this.currentLang;

        // A server catalog always wins over a stale localStorage dictionary.
        if (this.readStorage('l10n_time') !== String(HEAD_CONFIG.l10nTime)) {
            this.clearCache();
            this.writeStorage('l10n_time', String(HEAD_CONFIG.l10nTime));
        }
        this.observeContent();
        this.loadTranslations();
    }

    get key() {
        return this.translations;
    }

    readStorage(key) {
        try { return localStorage.getItem(key); } catch { return null; }
    }

    writeStorage(key, value) {
        try { localStorage.setItem(key, value); } catch { /* Storage is optional. */ }
    }

    clearCache() {
        try {
            Object.keys(localStorage).filter(key => key.startsWith(this.cacheKey + '-'))
                .forEach(key => localStorage.removeItem(key));
        } catch { /* Storage is optional. */ }
    }

    getCachedTranslations(locale = this.currentLang) {
        if (this.catalogs.has(locale)) return this.catalogs.get(locale);
        try {
            const cached = JSON.parse(this.readStorage(this.cacheKey + '-' + locale));
            return cached && typeof cached === 'object' && !Array.isArray(cached)
                && typeof cached['login.signin'] === 'string' ? cached : null;
        } catch {
            return null;
        }
    }

    async loadTranslations() {
        const requested = this.currentLang;
        const id = ++this.requestId;
        const cached = this.getCachedTranslations(requested);
        this.loading = !cached;
        if (cached) {
            this.applyCatalog(cached, requested);
            return;
        }

        // Keep the already rendered text visible while obtaining another language.
        // On first load the server catalog is available even without a network or cache.
        this.updateContent();
        await this.fetchAndCacheTranslations(requested, id);
    }

    async fetchAndCacheTranslations(requested, id) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const response = await fetch('/translations?l10n', { signal: controller.signal });
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            const catalogs = await response.json();
            for (const locale of this.supportedLanguages) {
                if (!catalogs[locale] || typeof catalogs[locale]['login.signin'] !== 'string') continue;
                // English is the fallback language for incomplete dictionaries.
                const catalog = { ...(catalogs.en || {}), ...catalogs[locale] };
                this.catalogs.set(locale, catalog);
                this.writeStorage(this.cacheKey + '-' + locale, JSON.stringify(catalog));
            }
            if (!this.catalogs.has(requested)) throw new Error('Requested language is unavailable');
            // A slower, older response must never undo a more recent language choice.
            if (id === this.requestId) this.applyCatalog(this.catalogs.get(requested), requested);
        } catch (error) {
            if (id === this.requestId) {
                console.error('Error fetching translations; keeping available text:', error);
                this.loading = false;
                this.updateContent();
            }
        } finally {
            clearTimeout(timeout);
        }
    }

    applyCatalog(catalog, locale) {
        this.loading = false;
        this.catalogLocale = locale;
        this.translations = { ...this.serverCatalog, ...catalog };
        this.writeStorage(this.cacheKey + '-' + locale, JSON.stringify(catalog));
        this.updateContent();
    }

    async setLang(locale) {
        if (!this.supportedLanguages.includes(locale)) {
            console.error('Unsupported language:', locale);
            return;
        }
        this.currentLang = locale;
        lang = locale;
        this.writeStorage('language', locale);
        await this.loadTranslations();
    }

    getCurrentLanguage() {
        return this.currentLang;
    }

    translate(key) {
        return Object.prototype.hasOwnProperty.call(this.translations, key)
            ? this.translations[key] : undefined;
    }

    updateAllContent() {
        this.updateContent();
    }

    translateElement(element) {
        let changedSelect = null;
        if (element.hasAttribute('l10n')) {
            const key = element.getAttribute('l10n');
            const value = this.translate(key);
            // Preserve any existing fallback text, icon or nested interactive control.
            const previous = this.translationNodes.get(element);
            const owned = previous?.nodes.filter(node => node.parentNode === element) || [];
            const directText = Array.from(element.childNodes).find(node =>
                node.nodeType === Node.TEXT_NODE && node.textContent.trim());
            const unresolved = !directText && !owned.length && !element.textContent.trim();
            if (typeof value === 'string') {
                if (previous?.key !== key || previous.value !== value || owned.length !== previous.nodes.length) {
                    const formatted = /<\/?[a-z][^>]*>|&(?:#\d+|#x[\da-f]+|[a-z]+);/i.test(value);
                    let nodes;
                    if (formatted) {
                        // Only the project's trusted translation dictionary supplies markup.
                        const template = document.createElement('template');
                        template.innerHTML = value;
                        nodes = Array.from(template.content.childNodes);
                    } else {
                        nodes = [document.createTextNode(value)];
                    }
                    // Do not touch a server-rendered caption which already matches.
                    if (!formatted && !owned.length && directText?.textContent === value) {
                        nodes = [directText];
                    } else {
                        if (element.tagName === 'OPTION') changedSelect = element.closest('select');
                        const anchor = owned[0] || directText || element.firstChild;
                        nodes.forEach(node => element.insertBefore(node, anchor));
                        if (owned.length) owned.forEach(node => node.remove());
                        else if (directText) directText.remove();
                    }
                    this.translationNodes.set(element, { key, value, nodes });
                }
                if (element.hasAttribute('data-l10n-pending')) element.classList.add('l10n-reveal');
                element.removeAttribute('data-l10n-pending');
            } else if (unresolved && this.loading) {
                element.classList.remove('l10n-reveal');
                element.setAttribute('data-l10n-pending', '');
            } else {
                // Do not leave an unknown key loading forever or remove nested controls.
                if (unresolved) element.prepend(document.createTextNode(key.replace(/[._-]+/g, ' ')));
                element.removeAttribute('data-l10n-pending');
            }
        }

        if (element.hasAttribute('l10n-placeholder')) {
            const key = element.getAttribute('l10n-placeholder');
            const value = this.translate(key);
            if (typeof value === 'string') element.placeholder = value;
            else if (!element.placeholder?.trim()) element.placeholder = this.loading ? ' ' : key.replace(/[._-]+/g, ' ');
        }
        return changedSelect;
    }

    translateElements(elements) {
        const changedSelects = new Set();
        for (const element of elements) {
            const select = this.translateElement(element);
            if (select) changedSelects.add(select);
        }
        // Update enhanced dropdown text without changing the selected value or
        // tearing down the control. Only selects with changed labels are refreshed.
        changedSelects.forEach(select => select._choices?.refresh?.());
    }

    updateContent() {
        this.translateElements(document.querySelectorAll('[l10n], [l10n-placeholder]'));
        document.documentElement.lang = this.catalogLocale;
        document.documentElement.classList.toggle('l10n-pending', this.loading);
        l10n_loaded = true;
        if (typeof window.syncGpsFilterControl === 'function') window.syncGpsFilterControl();
        document.dispatchEvent(new CustomEvent('l10n:loaded', { detail: this.translations }));
    }

    observeContent() {
        // Localize new UI fragments (and changed localization keys) without a
        // full-page scan or re-rendering an already initialized Choices widget.
        const selector = '[l10n], [l10n-placeholder]';
        this.observer = new MutationObserver(records => {
            const elements = new Set();
            for (const record of records) {
                if (record.type === 'attributes') elements.add(record.target);
                else for (const node of record.addedNodes) {
                    if (node.nodeType !== Node.ELEMENT_NODE) continue;
                    if (node.matches(selector)) elements.add(node);
                    node.querySelectorAll(selector).forEach(element => elements.add(element));
                }
            }
            this.translateElements(Array.from(elements).filter(element => element.isConnected));
        });
        this.observer.observe(document.documentElement, {
            subtree: true, childList: true, attributes: true,
            attributeFilter: ['l10n', 'l10n-placeholder']
        });
    }
}
