"use strict";
/* global $, jQuery, Choices, localization, xhrResponse, lang */

function submitForm(el) {
    const submitBtn = el.querySelector('button[type="submit"]');

    if (submitBtn.disabled) {
        return false;
    }

    submitBtn.disabled = true;

    lang = $("#lang").val();
    fetch(`/translations?lang=${lang}`)
        .then(() => localization.setLang(lang))
        .then(() => {
            return fetch(el.getAttribute("action"), {
                method: el.method,
                body: new FormData(el),
                redirect: 'manual'
            });
        })
        .then(response => {
            // 302/303/307 на catch.php — сессия/CSRF протухли
            if (response.type === 'opaqueredirect'
                || (response.status >= 300 && response.status < 400)) {
                location.href = '/logout';
                return null;
            }
            // 401 (CSRF/login), 419 (Laravel-style), 403 (disabled/denied)
            if (response.status === 401
                || response.status === 419
                || response.status === 403) {
                location.href = '/logout';
                return null;
            }
            if (!response.ok) return response.text().then(message => { throw new Error(message || `HTTP ${response.status}`); });
            return response.text();
        })
        .then(responseText => {
            if (responseText === null) return;
            xhrResponse(responseText);
            setTimeout(() => {
                submitBtn.disabled = false;
            }, 1000);
        })
        .catch(error => {
            console.error('Error:', error);
            serverError(error.message);
            setTimeout(() => {
                submitBtn.disabled = false;
            }, 1000);
        })
        .finally(() => {
            createChoices();
        });

    return false;
}

function createChoices() {
    document.querySelectorAll('select').forEach(select => {
        if (select._choices) {
            select._choices.destroy();
            select._choices = null;
        }
    });

    document.querySelectorAll('select').forEach(select => {
        select._choices = new Choices(select, {
            itemSelectText: null,
            shouldSort: false,
            searchEnabled: false,
            // Keep the accessible name on the Choices wrapper without enabling
            // native label click/activation on the original select.
            labelId: select.getAttribute('aria-labelledby') || '',
            classNames: {
                containerInner: ['choices__inner', 'choices__settings__text'],
            },
        });
    });

    if (typeof choicesReady === 'function') choicesReady();
}

// Localize the GPS caption as a whole, keeping API as an inline link.
function updateGpsApiCaption(translation) {
    const caption = document.getElementById('setting-label-api_gps');
    if (!caption || typeof translation !== 'string' || caption.textContent === translation) return;

    const api = /\bAPI\b/.exec(translation);
    const link = caption.querySelector('a');
    if (!api || !link) return;

    caption.replaceChildren(
        document.createTextNode(translation.slice(0, api.index)),
        link,
        document.createTextNode(translation.slice(api.index + api[0].length))
    );
}

document.addEventListener('l10n:loaded', event => updateGpsApiCaption(event.detail?.['api.gps']));

$(document).ready(function () {
    $("#lang").val(lang ?? "en");
    updateGpsApiCaption(localization?.translate('api.gps'));
    createChoices();
});
