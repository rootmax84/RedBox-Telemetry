'use strict';

function maintenance() {
    let mode;

    fetch("/maintenance?mode", { method: "POST" })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text();
        })
        .then(data => {
            $("#wait_layout").hide();
            mode = data;

            if (!mode.length) return;

            let dialogOpt = {
                title: localization.key['dialog.maintenance.title'],
                message: `${localization.key['dialog.maintenance.status']} ${mode}`,
                btnClassSuccessText: localization.key['dialog.maintenance.en'],
                btnClassFailText: localization.key['dialog.maintenance.dis'],
                rejectOnDismiss: false,
                btnClassFail: "btn btn-info btn-sm",

                onResolve: function () {
                    $("#wait_layout").show();

                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    const fd = new FormData();
                    if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                    fetch("/maintenance?enable", { method: "POST", body: fd })
                        .then(r => {
                            $("#wait_layout").hide();
                            if (!r.ok) throw new Error(`HTTP ${r.status}`);
                            return r.text();
                        })
                        .then(text => xhrResponse(text || 'OK'))
                        .catch(err => serverError(err.message));
                },

                onReject: function () {
                    $("#wait_layout").show();

                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    const fd = new FormData();
                    if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                    fetch("/maintenance?disable", { method: "POST", body: fd })
                        .then(r => {
                            $("#wait_layout").hide();
                            if (!r.ok) throw new Error(`HTTP ${r.status}`);
                            return r.text();
                        })
                        .then(text => xhrResponse(text || 'OK'))
                        .catch(err => serverError(err.message));
                }
            };

            redDialog.make(dialogOpt);
        })
        .catch(error => {
            serverError(error);
            $("#wait_layout").hide();
        });
}

function initTableSorting(tableSelector) {
  var originalRows = $(tableSelector + " tbody tr").toArray();

  $(tableSelector + " thead th").not(":first, :last").each(function(index) {
    if (index === 0) {
      $(this).addClass("reset-sort").css("cursor", "pointer");
    } else {
      $(this).addClass("sortable").css("cursor", "pointer");
    }
  });

  $(tableSelector + " thead th.sortable").click(function() {
    var table = $(this).parents("table").eq(0);
    var index = $(this).index();
    var rows = table.find("tbody tr").toArray().sort(comparer(index));

    this.asc = !this.asc;
    if (!this.asc) {
      rows = rows.reverse();
    }

    table.find("th").removeClass("sorted-asc sorted-desc");
    $(this).addClass(this.asc ? "sorted-asc" : "sorted-desc");

    table.find("tbody tr").detach();
    for (var i = 0; i < rows.length; i++) {
      table.find("tbody").append(rows[i]);
    }

    updateRowNumbers(table);
  });

  $(tableSelector + " thead th.reset-sort").click(function() {
    var table = $(this).parents("table").eq(0);

    table.find("th").removeClass("sorted-asc sorted-desc");

    const present = new Set(table.find("tbody tr").toArray());
    table.find("tbody tr").detach();
    for (var i = 0; i < originalRows.length; i++) {
      if (present.has(originalRows[i])) table.find("tbody").append(originalRows[i]);
    }

    updateRowNumbers(table);
  });

  function comparer(index) {
    return function(a, b) {
      var valA = getCellValue(a, index);
      var valB = getCellValue(b, index);

      if ([2, 3, 4].includes(index)) {
        const rawA = $(a).children('td').eq(index).attr('data-sort');
        const rawB = $(b).children('td').eq(index).attr('data-sort');
        return Number(rawA || 0) - Number(rawB || 0);
      } else {
        return valA.toString().localeCompare(valB.toString());
      }
    };
  }

  function getCellValue(row, index) {
    var cell = $(row).children("td").eq(index);
    return cell.text().trim();
  }

  function updateRowNumbers(table) {
    table.find("tbody tr").each(function(index) {
      $(this).children("td").first().text(index + 1);
    });
  }

  if ($("head style.table-sort-indicators").length === 0) {
    $("<style>")
      .prop("type", "text/css")
      .addClass("table-sort-indicators")
      .html(`
        th.sorted-asc::after { content: " ▲"; }
        th.sorted-desc::after { content: " ▼"; }
      `)
      .appendTo("head");
  }
}

const adminDeletingUsers = new Set();
function adminUserDelete(username) {
    if (adminDeletingUsers.has(username)) return;
    const escaped = document.createElement('span');
    escaped.textContent = username;
    let dialogOpt = {
        title: localization.key['dialog.confirm'],
        btnClassSuccessText: localization.key['dialog.delete'],
        btnClassFailText: localization.key['dialog.cancel'],
        btnClassFail: "btn btn-info btn-sm",
        message: `${localization.key['admin.del.title']} ${escaped.innerHTML}?`,
        onResolve: function () {
            if (adminDeletingUsers.has(username)) return;
            adminDeletingUsers.add(username);
            const unlock = () => adminDeletingUsers.delete(username);
            const done = message => {
                unlock();
                const row = [...document.querySelectorAll('tr[data-username]')].find(el => el.dataset.username === username);
                if (row) {
                    row.remove();
                    document.querySelectorAll('.users-list tbody tr').forEach((item, index) => { item.cells[0].textContent = String(index + 1); });
                }
                xhrResponse(message || 'OK');
            };
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const formData = new FormData();
            formData.append('del_login', username);
            formData.append('csrf_token', csrfToken);

            // .fetch-data больше НЕ трогаем — индикатор создаст pollHeavyTask
            fetch('/admin/users/handler', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
            .then(async response => {
                const ct = response.headers.get('content-type') || '';
                const result = ct.includes('application/json') ? await response.json() : { message: await response.text() };
                if (result.reload) { location.href = '/logout'; return; }
                if (!response.ok) throw new Error(result.error || result.message || `HTTP ${response.status}`);
                if (result.status === 'accepted' && result.task_id) {
                    pollHeavyTask(result.task_id, {
                        taskType: 'delete_user',
                        onDone: () => done(result.message),
                        onFail: unlock,
                    });
                    return;
                }
                if (result.status === 'done') {
                    done(result.message);
                    return;
                }
                // Older servers return a translated success string, not an outcome object.
                const prefix = localization.key['admin.del.ok'];
                if (prefix && typeof result.message === 'string' && result.message === prefix + username) {
                    done(result.message);
                    return;
                }
                throw new Error(result.error || result.message || 'Unknown response');
            })
            .catch(error => { unlock(); serverError(error.message); });
        }
    };
    redDialog.make(dialogOpt);
}
