"use strict";

function submitForm(el) {
    const field = el.querySelector('input[name="del_login"], input[name="trunc_login"]');
    if (!field) return sendAdminForm(el);
    if (el.dataset.confirmPending === '1' || el.querySelector('button[type="submit"]').disabled) return false;
    el.dataset.confirmPending = '1';
    const clear = () => { delete el.dataset.confirmPending; };
    const escaped = document.createElement('span');
    escaped.textContent = field.value;
    const action = field.name === 'del_login' ? 'admin.del.title' : 'admin.trunc.title';
    redDialog.make({
        title: localization.key['dialog.confirm'],
        message: `${localization.key[action]} (${escaped.innerHTML})?`,
        btnClassSuccessText: localization.key[field.name === 'del_login' ? 'admin.del.btn' : 'admin.trunc.btn'],
        btnClassFailText: localization.key['dialog.cancel'],
        onResolve: () => { clear(); sendAdminForm(el); },
        onReject: clear,
        onDismiss: clear,
    }).then(clear, clear);
    return false;
}

function sendAdminForm(el) {
    const submitBtn = el.querySelector('button[type="submit"]');

    if (submitBtn.disabled) {
        return false;
    }

    submitBtn.disabled = true;

    $("#wait_layout").show();

    fetch(el.getAttribute("action"), {
        method: el.method,
        body: new FormData(el),
        redirect: 'manual',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
    .then(response => {
        if (response.type === 'opaqueredirect' || (response.status >= 300 && response.status < 400)) {
            location.href = '/logout';
            return null;
        }
        if (response.status === 401 || response.status === 419 || response.status === 403) {
            location.href = '/logout';
            return null;
        }

        const ct = response.headers.get('content-type') || '';
        if (ct.includes('application/json')) {
            return response.json().then(j => ({ json: j, ok: response.ok }));
        }
        return response.text().then(t => ({ text: t, ok: response.ok }));
    })
    .then(result => {
        if (result === null) return;

        // JSON-ответ
        if (result.json) {
            const data = result.json;

            if (data.reload) { location.href = '/logout'; return; }

            if (!result.ok || data.status === 'failed' || data.error) {
                submitBtn.disabled = false;
                serverError(data.error || data.message || 'Unknown response');
                return;
            }

            // 202 + task_id — тяжёлая задача стала в очередь.
            if (data.status === 'accepted' && data.task_id) {
                $("#wait_layout").hide();

                let pollStarted = false;
                try {
                    pollHeavyTask(data.task_id, {
                        taskType: data.type || null,
                        onFail: () => { submitBtn.disabled = false; },
                        onDone: () => {
                            submitBtn.disabled = false;
                            xhrResponse(data.message || 'OK');
                        },
                    });
                    pollStarted = true;
                } catch (e) {
                    serverError(e.message);
                }

                if (!pollStarted) {
                    submitBtn.disabled = false;
                }
                return;
            }

            // Обычный JSON-ответ (ошибки и т.п.)
            $("#wait_layout").hide();
            submitBtn.disabled = false;
            xhrResponse(data.message || data.error || 'OK');
            return;
        }

        $("#wait_layout").hide();
        if (result.ok) xhrResponse(result.text);
        else serverError(result.text);
        setTimeout(() => {
            submitBtn.disabled = false;
        }, 1000);
    })
    .catch(err => {
        serverError(err.message);
        setTimeout(() => {
            submitBtn.disabled = false;
        }, 1000);
    });

    return false;
}
