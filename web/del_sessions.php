<?php
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/get_sessions.php';
require_once __DIR__ . '/src/db_limits.php';
require_once __DIR__ . '/src/heavy_tasks.php';
global $delsession;

$delsession = filter_input(INPUT_POST, 'delsession', FILTER_SANITIZE_NUMBER_INT);

$page = $_GET["page"] ?? $_POST["page"] ?? 1;

$is_ajax = (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest')
        || (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

/* Собираем session_id из ключей POST (кроме служебных) */
$src = $_POST;
$sessionids = [];
foreach ($src as $key => $value) {
    if (!in_array($key, ["delsession", "page", "csrf_token"], true)) {
        $sid = (int)$key;
        if ($sid > 0) $sessionids[] = $sid;
    }
}
$sessionids = array_unique($sessionids);

if (isset($delsession)) {
    if (!empty($sessionids)) {

        /* ── Пробуем поставить в очередь heavy-worker ── */
        $sorted_ids = $sessionids;
        sort($sorted_ids);
        $sig = 'delete_sessions:' . current_user_id() . ':' . hash('sha256', implode(',', $sorted_ids));

        $conflict_id = null;
        $task_id = heavy_task_push(
            'delete_sessions',
            [
                'username'    => $username,
                'session_ids' => array_values($sessionids),
            ],
            current_user_id(),
            null,
            $sig,
            $conflict_id
        );

        if ($conflict_id !== null) {
            // Тот же набор сессий уже удаляется — отдаём его task_id.
            header('Content-Type: application/json');
            http_response_code(202);
            echo json_encode(['status' => 'accepted', 'task_id' => $conflict_id]);
            exit;
        }

        if ($task_id !== null) {
            header('Content-Type: application/json');
            http_response_code(202);
            echo json_encode(['status' => 'accepted', 'task_id' => $task_id]);
            exit;
        }

        /* ── Fallback: inline (Redis выключен/недоступен) ── */
        $ph     = implode(',', array_fill(0, count($sessionids), '?'));
        $uid    = current_user_id();
        $params = array_merge([$uid], array_values($sessionids));

        $db->begin_transaction();
        try {
            $db->execute_query("DELETE FROM logs     WHERE user_id = ? AND session IN ($ph)", $params);
            $db->execute_query("DELETE FROM sessions WHERE user_id = ? AND session IN ($ph)", $params);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    cache_flush();

    /* AJAX → JSON, чтобы JS не редиректился в HTML */
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'done']);
        exit;
    }

    header('Location: /sessions');
    exit;
} else {
    include_once __DIR__ . '/src/head.php';
?>
  <body>
    <div class="navbar navbar-default navbar-fixed-top navbar-inverse">
    <div class="fetch-data"></div>
<?php if (!isset($_SESSION['admin']) && $limit > 0) {?>
     <div class="new-session"><a href='/' l10n='sess.new'><?= l10n_text('sess.new') ?></a></div>
     <div class="storage-usage-img"></div>
<?php } ?>
      <div class="container">
       <div id="theme-switch"></div>
        <div class="navbar-header">
        <a class="navbar-brand" href="/"><div id="redhead">RedB<img src="/static/img/logo.svg" alt style="height:11px;">x</div> Telemetry</a>
        </div>
      </div>
    </div>
  <div class="menu-container">
    <input type="checkbox" id="menu-toggle" class="menu-toggle"/>

    <label for="menu-toggle" class="menu-button">
      <span class="hamburger">
        <span></span>
        <span></span>
        <span></span>
      </span>
    </label>

    <label for="menu-toggle" class="menu-overlay"></label>

    <ul class="menu-list" role="menu">
      <li role="none">
        <button class="menu-item" role="menuitem" tabindex="-1" onclick="location.href='/search'">
          <span class="icon" id="search-img"></span>
          <span l10n="search.find"><?= l10n_text('search.find') ?></span>
        </button>
      </li>
      <li role="none">
        <button class="menu-item" role="menuitem" tabindex="-1" onclick="favoriteSessions()">
          <span class="icon" id="fav-img"></span>
          <span l10n="fav.btn"><?= l10n_text('fav.btn') ?></span>
        </button>
      </li>
      <li role="none">
        <button class="menu-item" role="menuitem" tabindex="-1" style="color:var(--theme-accent)">
          <span class="icon" id="delMass-img"></span>
          <span l10n="func.multi.del"><?= l10n_text('func.multi.del') ?></span>
        </button>
      </li>
      <li role="none">
        <button class="menu-item" role="menuitem" tabindex="-1" onclick="pidEdit()">
          <span class="icon" id="editPid-img"></span>
          <span l10n="func.pid"><?= l10n_text('func.pid') ?></span>
        </button>
      </li>
      <li role="none">
        <button class="menu-item" role="menuitem" tabindex="-1" onclick="showToken()">
          <span class="icon" id="token-img"></span>
          <span l10n="func.token"><?= l10n_text('func.token') ?></span>
        </button>
      </li>
      <li role="none">
        <button class="menu-item" role="menuitem" tabindex="-1" onclick="usersSettings()">
          <span class="icon" id="settings-img"></span>
          <span l10n="func.settings"><?= l10n_text('func.settings') ?></span>
        </button>
      </li>
      <li role="none">
        <button class="menu-item" role="menuitem" tabindex="-1" onclick="remoteRa()">
          <span class="icon" id="remote-ra-rbx-img"></span>
          <span l10n="func.remote"><?= l10n_text('func.remote') ?></span>
        </button>
      </li>

      <li role="none">
        <button class="menu-item" role="menuitem" tabindex="-1" onclick="showHints()">
          <span class="icon" id="hint-img"></span>
          <span l10n="hint.button"><?= l10n_text('hint.button') ?></span>
        </button>
      </li>
      <li role="none">
        <button class="menu-item" role="menuitem" tabindex="-1" onclick="logout()">
          <span class="icon" id="logout-img"></span>
          <span l10n="logout"><?= l10n_text('logout') ?></span>
        </button>
      </li>
    </ul>
  </div>

    <form style="padding:50px 0 0;" action="/sessions/delete" method="post" id="formdel" >
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
      <input type="hidden" name="delsession" value="<?php echo htmlspecialchars($delsession ?? '', ENT_QUOTES, 'UTF-8'); ?>">
      <div style="padding:10px; display:flex; justify-content:center"><button class="btn btn-info btn-sm" type="submit" id="del-btn" l10n="btn.del"><?= l10n_text('btn.del') ?></button></div>
      <table class="table table-del-merge-pid">
        <thead>
          <tr>
          <th><input type="checkbox" onclick="toggle(this);" /></th>
          <th l10n="s.table.start"><?= l10n_text('s.table.start') ?></th>
          <th l10n="s.table.end"><?= l10n_text('s.table.end') ?></th>
          <th l10n="s.table.duration"><?= l10n_text('s.table.duration') ?></th>
          <th l10n="s.table.datapoints"><?= l10n_text('s.table.datapoints') ?></th>
          <th l10n="sel.profile"><?= l10n_text('sel.profile') ?></th>
          </tr>
        </thead>
        <tbody>
<?php
 $page_first_result = ($page-1) * $results_per_page;

 // COUNT — только для своего юзера
 $sessqry = $db->execute_query(
     "SELECT COUNT(*) FROM sessions WHERE user_id = ?",
     [current_user_id()]
 );
 $number_of_result = $sessqry->fetch_row()[0];
 $number_of_page = ceil($number_of_result / $results_per_page);

 // Список — только для своего юзера
 $sessqry = $db->execute_query(
     "SELECT time, timeend, session, profileName, sessionsize
        FROM sessions
       WHERE user_id = ?
       ORDER BY session DESC
       LIMIT " . (int)$page_first_result . "," . (int)$results_per_page,
     [current_user_id()]
 );

    $i = 0;
    while ($x = $sessqry->fetch_array()) {
?>
<tr>
    <td><input type="checkbox" name="<?php echo escapeHtml($x['session']); ?>"></td>
    <td id="start:<?php echo escapeHtml($x['session']); ?>">
        <?php 
        $start_timestamp = intval(substr($x["time"], 0, -3));
        $month_num = date('n', $start_timestamp);
        $month_key = 'month.' . strtolower(date('M', $start_timestamp));
        $translated_month = $translations[$lang][$month_key];
        $date = date($_COOKIE['timeformat'] == "12" ? "d, Y h:ia" : "d, Y H:i", $start_timestamp);
        echo escapeHtml($translated_month . ' ' . $date);
        ?>
    </td>
    <td id="end:<?php echo escapeHtml($x['session']); ?>">
        <?php 
        $end_timestamp = intval(substr($x["timeend"], 0, -3));
        $month_num = date('n', $end_timestamp);
        $month_key = 'month.' . strtolower(date('M', $end_timestamp));
        $translated_month = $translations[$lang][$month_key];
        $date = date($_COOKIE['timeformat'] == "12" ? "d, Y h:ia" : "d, Y H:i", $end_timestamp);
        echo escapeHtml($translated_month . ' ' . $date);
        ?>
    </td>
    <td id="length:<?php echo escapeHtml($x['session']); ?>" data-duration="<?php echo max(0, (int)$x["timeend"] - (int)$x["time"]); ?>">
        <?php 
        echo formatDuration((int)$x["time"], (int)$x["timeend"], $lang);
        ?>
    </td>
    <td id="size:<?php echo escapeHtml($x['session']); ?>"><?php echo $x["sessionsize"]; ?></td>
    <td id="profile:<?php echo escapeHtml($x['session']); ?>"><?php if ($x["profileName"] == 'Not Specified') { echo escapeHtml($translations[$lang]['profile.ns']); } else { echo escapeHtml($x["profileName"]); } ?></td>
</tr>
<?php
    }
?>
        </tbody>
      </table>
    <?php
        if (!$number_of_result) {
    ?>
        <h3 style='text-align:center' l10n="no.sess"><?= l10n_text('no.sess') ?></h3>
        <script>
            document.getElementById('del-btn').disabled = true;
            let checkboxes = document.querySelectorAll('.table-del-merge-pid input[type="checkbox"]');
            for (let i = 0; i < checkboxes.length; i++) {
                checkboxes[i].disabled = true;
            }
        </script>
    <?php } ?>
    </form>
<div class="pages">
<?php //Pagination with page count limit
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$total_pages = $number_of_page;
$page_numbers_limit = 10;
$start = $current_page - floor($page_numbers_limit / 2);
$end = $current_page + floor($page_numbers_limit / 2);
if ($start < 1) {
    $start = 1;
    $end = min($page_numbers_limit, $total_pages);
}
if ($end > $total_pages) {
    $end = $total_pages;
    $start = max(1, $total_pages - $page_numbers_limit + 1);
}
if ($current_page > 1) {
    echo '<a class="pages" href="/sessions?page=1">&#171;</a> ';
}
if ($current_page > 1) {
    $previous_page = $current_page - 1;
    echo '<a class="pages" href="/sessions?page=' . $previous_page . '">&#60;</a> ';
}
for ($page = $start; $page <= $end; $page++) {
    if ($number_of_result < $results_per_page) break;
    if ($page == $current_page) {
        echo '<a class="current-page" href="/sessions?page=' . $page . '">' . $page . ' </a>';
    } else {
        echo '<a class="pages" href="/sessions?page=' . $page . '">' . $page . ' </a>';
    }
}
if ($current_page < $total_pages) {
    $next_page = $current_page + 1;
    echo ' <a class="pages" href="/sessions?page=' . $next_page . '">&#62;</a>';
}
if ($current_page < $total_pages) {
    echo ' <a class="pages" href="/sessions?page=' . $total_pages . '">&#187;</a>';
}
?>
</div>
    <script src="<?php echo version_url('static/js/del_sessions.js'); ?>"></script>
  </body>
</html>
<?php
}
$db->close();
