/* global $, jQuery, localization, redDialog, serverError, sortMergeDel, MERGE_CONFIG */

$(document).ready(() => {

    if (MERGE_CONFIG.noSessions) {
        const btn = document.getElementById('merge-btn');
        if (btn) btn.disabled = true;
    }

    let mergeSubmitInFlight = false;

    function selectedSessions() {
        return Array.from(document.querySelectorAll('.session-checkbox:checked:not(:disabled)'));
    }

    $("#merge-btn").on("click", (e) => {
        e.preventDefault();
        const selected = selectedSessions();
        if (selected.length) mergeSession(selected);
        else noSel();
    });

    sortMergeDel();

    function noSel() {
        let dialogOpt = {
            title: localization.key['dialog.confirm'],
            btnClassSuccessText: "OK",
            btnClassFail: "hidden",
            message: localization.key['dialog.no.select']
        };
        redDialog.make(dialogOpt);
    }

    function mergeSession(selected) {
        const msDate = MERGE_CONFIG.targetDate || String(MERGE_CONFIG.mergesession || '');
        if (!msDate.length) { serverError(); return; }
        const total = Number(MERGE_CONFIG.targetSize || 0) + selected.reduce((sum, checkbox) =>
            sum + Number(checkbox.dataset.sessionsize || 0), 0);
        const maximum = Number(MERGE_CONFIG.mergeMax);
        const oversize = maximum > 0 && total > maximum;
        let dialogOpt = {
            title: oversize ? localization.key['dialog.merge.big.title'] : localization.key['dialog.confirm'],
            message: oversize
                ? `${localization.key['dialog.merge.big.msg']} ${maximum / 1000}k ${localization.key['dialog.merge.big.datapoints']}<br>${localization.key['dialog.merge.big.sel']} ${total / 1000}k`
                : `${localization.key['dialog.merge.sessions']} (${msDate})?`,
            btnClassSuccessText: oversize ? "OK" : localization.key['dialog.merge'],
            btnClassFailText: localization.key['dialog.cancel'],
            btnClassFail: oversize ? "hidden" : "btn btn-info btn-sm",
            onResolve: function () {
                if (oversize) return;

                if (mergeSubmitInFlight) return;
                mergeSubmitInFlight = true;

                const $btn = $("#merge-btn").prop("disabled", true);

                const form = document.getElementById("formmerge");
                const fd   = new FormData();

                $("#wait_layout").show();

                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                form.querySelectorAll('input').forEach(inp => {
                    if (!inp.name) return;
                    if (inp.type === 'checkbox') {
                        if (selected.includes(inp)) fd.append(inp.name, '1');
                    } else if (inp.type === 'radio') {
                        if (inp.checked) fd.append(inp.name, inp.value);
                    } else if (inp.value !== '') {
                        fd.append(inp.name, inp.value);
                    }
                });
                fd.set('mergesession', String(MERGE_CONFIG.mergesession));

                fetch('/sessions/merge', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                })
                .then(r => {
                    const ct = r.headers.get('content-type') || '';
                    if (ct.includes('application/json')) {
                        return r.json().then(j => ({ json: j, ok: r.ok }));
                    }
                    return r.text().then(t => ({ text: t, ok: r.ok }));
                })
                .then(result => {
                    if (result.json) {
                        const data = result.json;
                        if (data.reload) { location.href = '/logout'; return; }

                        if (result.ok && data.status === 'accepted' && data.task_id) {
                            $("#wait_layout").hide();
                            pollHeavyTask(data.task_id, {
                                taskType: 'merge_sessions',
                                onFail: () => { mergeSubmitInFlight = false; $btn.prop('disabled', false); },
                                onDone: (res) => {
                                    const newId = (res && res.new_session) ? res.new_session : null;
                                    if (newId) {
                                        location.href = '/sessions/' + encodeURIComponent(newId);
                                    } else {
                                        location.reload();
                                    }
                                },
                            });
                            return;
                        }

                        if (result.ok && data.status === 'done' && data.new_session) {
                            location.href = '/?id=' + encodeURIComponent(data.new_session);
                            return;
                        }

                        mergeSubmitInFlight = false;
                        $btn.prop("disabled", false);
                        serverError(data.error || 'Unknown response');
                        return;
                    }

                    mergeSubmitInFlight = false;
                    $btn.prop('disabled', false);
                    serverError(result.text || 'Unknown response');
                })
                .catch(err => {
                    mergeSubmitInFlight = false;
                    $btn.prop("disabled", false);
                    serverError(err.message);
                });
            }
        };
        redDialog.make(dialogOpt);
    }
});
