function submitForm(form) {

    const submitBtn = form.querySelector('button[type="submit"]');

    if (submitBtn.disabled) {
        return false;
    }

    submitBtn.disabled = true;

    let formData = new FormData(form);

    document.querySelectorAll("td[contenteditable=true], input[type='checkbox'], select").forEach(function(el) {
        let fieldPid = el.getAttribute("id");
        if (!fieldPid) return;

        let value;
        if (el.type === "checkbox") {
            value = el.checked;
        } else {
            value = el.value || el.textContent;
        }
        formData.set(fieldPid, value);
    });

    fetch(form.getAttribute("action"), {
        method: form.method,
        body: formData,
        redirect: 'manual'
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
        if (!response.ok) return response.text().then(message => { throw new Error(message || `HTTP ${response.status}`); });
        return response.text();
    })
    .then(responseText => {
        if (responseText === null) return;
        xhrResponse(responseText);
        if (submitBtn) {
            setTimeout(() => {
                submitBtn.disabled = false;
            }, 1000);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        serverError(error.message);
        if (submitBtn) {
            setTimeout(() => {
                submitBtn.disabled = false;
            }, 1000);
        }
    });

    return false;
}

$(document).on('keydown paste', '[contenteditable="true"]', function(e) {
    let max = $(this).is('[id^="description"]') ? 64 : 16;
    let currentText = $(this).text();

    if (e.type === 'paste') {
        setTimeout(() => {
            if ($(this).text().length > max) {
                $(this).text(currentText.substring(0, max));
            }
        }, 0);
        return true;
    }

    if (currentText.length >= max && 
        ![8, 46, 37, 38, 39, 40].includes(e.keyCode)) {
        return false;
    }
});

function deletePID(pid) {
    let dialogOpt = {
        title: localization.key['dialog.confirm'],
        btnClassSuccessText: localization.key['dialog.delete'],
        btnClassFailText: localization.key['dialog.cancel'],
        btnClassFail: "btn btn-info btn-sm",
        message: `${localization.key['dialog.pid.delete']} ${pid}?`,
        onResolve: function() {
            $("#wait_layout").show();
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const formData = new FormData();
            formData.append('delete', pid);
            formData.append('csrf_token', csrfToken);

            fetch('/pids/commit', { method: 'POST', body: formData, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(async response => {
                    const ct = response.headers.get('content-type') || '';
                    const result = ct.includes('application/json') ? await response.json() : { message: await response.text() };
                    if (result.reload) { location.href = '/logout'; return; }
                    const legacySuccess = result.message && result.message === localization.key['dialog.pid.update'];
                    if (!response.ok || (result.status !== 'done' && !legacySuccess)) {
                        throw new Error(result.error || (ct.includes('text/html') ? `HTTP ${response.status}` : result.message) || `HTTP ${response.status}`);
                    }
                    $("#wait_layout").hide();
                    const row = [...document.querySelectorAll('tr[data-pid]')].find(el => el.dataset.pid === String(pid));
                    if (row) row.remove();
                    xhrResponse(result.message);
                })
                .catch(error => serverError(error.message));
        }
    };
    redDialog.make(dialogOpt);
}

function sortPID() {
    if ($("head style.table-sort-indicators").length === 0) {
        $("<style>")
            .prop("type", "text/css")
            .html(`
                th.sortable { cursor: pointer; }
                th.sorted-asc::after { content: " ▲"; }
                th.sorted-desc::after { content: " ▼"; }
            `)
            .appendTo("head");
    }

    $(".table-del-merge-pid thead th").not(":eq(2)").addClass("sortable");

    $(".table-del-merge-pid thead th.sortable").click(function() {
        const table = $(this).closest("table");
        const columnIndex = $(this).index();
        const rows = table.find("tbody tr").get();

        const isAscending = !$(this).hasClass("sorted-asc");
        table.find("th").removeClass("sorted-asc sorted-desc");
        $(this).addClass(isAscending ? "sorted-asc" : "sorted-desc");

        rows.sort((a, b) => {
            const valueA = getCellValue(a, columnIndex);
            const valueB = getCellValue(b, columnIndex);

            if (columnIndex === 0) {
                const hexA = valueA.substring(1);
                const hexB = valueB.substring(1);
                return parseInt(hexA, 16) - parseInt(hexB, 16);
            }
            else if (columnIndex === 1) {
                return valueA.localeCompare(valueB);
            }
            else if (columnIndex >= 3 && columnIndex <= 5) {
                return (valueA ? 1 : 0) - (valueB ? 1 : 0);
            }
        return 0;
    });

        if (!isAscending) rows.reverse();
        table.find("tbody").empty().append(rows);
    });

function getCellValue(row, index) {
    const cell = $(row).children("td").eq(index);
    if (index === 0) {
        return cell.contents()
            .filter(function() { return this.nodeType === 3; })
            .text().trim();
    }
    else if (index >= 3 && index <= 5) {
        return cell.find("input[type='checkbox']").is(":checked");
    }
    return cell.text().trim();
}

} $(function() { sortPID(); });

const MAX_FAVORITES = 20;

document.addEventListener('change', function (e) {
    const el = e.target;
    if (!el || !el.matches) return;
    if (!el.matches('input[type="checkbox"][id^="favorite:"]')) return;
    if (!el.checked) return;

    const checkedCount = document.querySelectorAll(
        'input[type="checkbox"][id^="favorite:"]:checked'
    ).length;

    if (checkedCount > MAX_FAVORITES) {
        el.checked = false;
        xhrResponse(`${localization.key['overdata']} ${MAX_FAVORITES}`);
    }
});
