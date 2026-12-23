<?php
require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/auth_user.php';
require_once __DIR__ . '/src/creds.php';
require_once __DIR__ . '/src/db_limits.php';

$excludedIds = ['kff1005', 'kff1006', 'kff1007'];
$excludedIdsString = implode(',', array_map(fn($id) => "'$id'", $excludedIds));

$keydata = $db->execute_query(
    "SELECT id, description, units, populated, stream, favorite
       FROM pids
      WHERE user_id = ? AND id NOT IN ($excludedIdsString)
      ORDER BY description",
    [current_user_id()]
)->fetch_all(MYSQLI_ASSOC);

$db->close();
include_once __DIR__ . '/src/head.php';
?>
    <body>
    <script src="<?php echo version_url('static/js/pid_edit.js'); ?>"></script>
    <div class="navbar navbar-default navbar-fixed-top navbar-inverse">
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
        <button class="menu-item" role="menuitem" tabindex="-1" onclick="delSessions()">
          <span class="icon" id="delMass-img"></span>
          <span l10n="func.multi.del"><?= l10n_text('func.multi.del') ?></span>
        </button>
      </li>
      <li role="none">
        <button class="menu-item" role="menuitem" tabindex="-1" style="color:var(--theme-accent)">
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

    <form style="padding:50px 0 0;" method="POST" action="/pids/commit" onsubmit="return submitForm(this);">
        <div style="padding:10px; display:flex; justify-content:center;">
            <button class="btn btn-info btn-sm" type="submit" l10n="btn.apply"><?= l10n_text('btn.apply') ?></button>
        </div>
        <table class="table table-del-merge-pid">
            <thead>
                <tr>
                    <th l10n="p.table.id"><?= l10n_text('p.table.id') ?></th>
                    <th l10n="p.table.desc"><?= l10n_text('p.table.desc') ?></th>
                    <th l10n="p.table.units"><?= l10n_text('p.table.units') ?></th>
                    <th l10n="p.table.chart"><?= l10n_text('p.table.chart') ?></th>
                    <th l10n="p.table.stream"><?= l10n_text('p.table.stream') ?></th>
                    <th l10n="p.table.fav"><?= l10n_text('p.table.fav') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($keydata as $i => $keycol) { ?>
                    <tr data-pid="<?php echo escapeHtml($keycol['id']); ?>">
                        <td style="white-space:nowrap" id="id:<?php echo escapeHtml($keycol['id']); ?>"><span class='delete-icon' onclick="event.stopPropagation(); deletePID(<?php echo escapeHtml(js_string($keycol['id'])); ?>)">&times;</span><?php echo escapeHtml($keycol['id']); ?></td>
                        <td id="description:<?php echo escapeHtml($keycol['id']); ?>" contenteditable="true"><?php echo escapeHtml($keycol['description']); ?></td>
                        <td id="units:<?php echo escapeHtml($keycol['id']); ?>" contenteditable="true"><?php echo escapeHtml($keycol['units']); ?></td>
                        <td><input type="checkbox" id="populated:<?php echo escapeHtml($keycol['id']); ?>"<?php if ($keycol['populated']) echo " checked"; ?>></td>
                        <td><input type="checkbox" id="stream:<?php echo escapeHtml($keycol['id']); ?>"<?php if ($keycol['stream']) echo " checked"; ?>></td>
                        <td><input type="checkbox" id="favorite:<?php echo escapeHtml($keycol['id']); ?>"<?php if ($keycol['favorite']) echo " checked"; ?>></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </form>
    <br>
</body>
</html>
