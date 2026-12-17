$(document).ready(() => {
    $("#del-btn").on("click", (e) => {
        e.preventDefault();
        let isChecked = $("#formdel tbody input[type=checkbox]").is(":checked");
        if (!isChecked) {
            noSel();
        } else {
            delSessions();
        }
    });
    sortMergeDel();
});

let delSubmitInFlight = false;

function delSessions() {
    let dialogOpt = {
        title: localization.key['dialog.confirm'],
        btnClassSuccessText: localization.key['dialog.delete'],
        btnClassFailText: localization.key['dialog.cancel'],
        btnClassFail: "btn btn-info btn-sm",
        message: localization.key['dialog.del.sessions'],
        onResolve: function () {
            if (delSubmitInFlight) return;
            delSubmitInFlight = true;

            const $btn = $("#del-btn").prop("disabled", true);

            const form = document.getElementById("formdel");
            const fd   = new FormData();

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            $("#wait_layout").show();

            form.querySelectorAll('input').forEach(inp => {
                if (!inp.name) return;
                if (inp.type === 'checkbox') {
                    if (inp.checked) fd.append(inp.name, '1');
                } else if (inp.type === 'radio') {
                    if (inp.checked) fd.append(inp.name, inp.value);
                } else if (inp.value !== '') {
                    fd.append(inp.name, inp.value);
                }
            });
            if (!fd.has('delsession')) fd.append('delsession', '1');

            fetch('/sessions/delete', {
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
                            taskType: 'delete_sessions',
                            onFail: () => { delSubmitInFlight = false; $btn.prop('disabled', false); },
                            onDone: () => location.reload(),
                        });
                        return;
                    }

                    if (result.ok && data.status === 'done') {
                        location.reload();
                        return;
                    }

                    delSubmitInFlight = false;
                    $btn.prop("disabled", false);
                    serverError(data.error || 'Unknown response');
                    return;
                }

                delSubmitInFlight = false;
                $btn.prop("disabled", false);
                serverError(result.text || 'Unknown response');
            })
            .catch(err => {
                delSubmitInFlight = false;
                $btn.prop("disabled", false);
                serverError(err.message);
            });
        }
    };
    redDialog.make(dialogOpt);
}

function noSel() {
    let dialogOpt = {
        title: localization.key['dialog.confirm'],
        btnClassSuccessText: "OK",
        btnClassFail: "hidden",
        message: localization.key['dialog.no.select']
    };
    redDialog.make(dialogOpt);
}

function toggle(source) {
    let checkboxes = document.querySelectorAll('.table-del-merge-pid input[type="checkbox"]');
    for (let i = 0; i < checkboxes.length; i++) {
        if (checkboxes[i] != source) {
            checkboxes[i].checked = source.checked;
        }
    }
}
