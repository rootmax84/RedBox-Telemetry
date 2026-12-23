<body>
        <div class="navbar navbar-default navbar-fixed-top navbar-inverse">
    <?php if ($isValid) { ?>
        <script src="<?php echo version_url('/static/js/remote.js'); ?>"></script>
        <div class="fetch-data" style="display:block"></div>
        <div class="timestamp" id="timestamp"></div>
    <?php } ?>
    <?php if (!isset($uid) && !isset($_SESSION['admin']) && ($limit ?? 0) > 0) {?>
        <div class="new-session"><a href='/' l10n='sess.new'><?= l10n_text('sess.new') ?></a></div>
    <?php } ?>
    <?php if (!isset($uid) && $isValid) { ?>
        <div class="share-img" onClick="shareRemote()" style="right:40px"></div>
    <?php } ?>
            <div class="container">
              <div id="theme-switch"></div>
    <?php if (isset($uid)) { ?>
                <div class="login-lang" id="lang-switch" style="position:absolute;top:10px;right:40px">
                    <div class="selected-lang" id="selected-lang" style="width:24px;height:24px;color:var(--theme-icon)"></div>
                      <ul class="lang-options" id="lang-options" style="background:var(--theme-menu)">
                        <li data-value="en">English</li>
                        <li data-value="ru">Русский</li>
                        <li data-value="es">Español</li>
                        <li data-value="de">Deutsch</li>
                      </ul>
                </div>
    <?php } ?>
    <?php if (!isset($uid)) { ?>
                <div class="navbar-header">
                 <a class="navbar-brand" href="/"><div id="redhead">RedB<img src="/static/img/logo.svg" alt style="height:11px;">x</div> Telemetry</a>
    <?php } else { ?>
                <div class="navbar-header" style="margin-left:0 !important">
                 <a class="navbar-brand" href="#" style="cursor:default"><div id="redhead">RedB<img src="/static/img/logo.svg" alt style="height:11px;">x</div> Telemetry</a>
    <?php } ?>
                </div>
              </div>
            </div>
 <?php $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
  if (!str_contains($path, '/share/remote')) { ?>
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
        <button class="menu-item" role="menuitem" tabindex="-1" style="color:var(--theme-accent)">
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
    <?php } ?>

<?php if ($isValid) { ?>
    <div class="container-remote">
        <div class="tabs">
            <button class="tab active" data-tab="boost" l10n="rem.boost"><?= l10n_text('rem.boost') ?>
                <span class="tab-text"></span>
            </button>
            <button class="tab" data-tab="protection" l10n="rem.protection"><?= l10n_text('rem.protection') ?>
                <span class="tab-text"></span>
            </button>
            <button class="tab" data-tab="fan" l10n="rem.fan"><?= l10n_text('rem.fan') ?>
                <span class="tab-text"></span>
            </button>
            <button class="tab" data-tab="logic" l10n="rem.logic"><?= l10n_text('rem.logic') ?>
                <span class="tab-text"></span>
            </button>
            <button class="tab" data-tab="inputs" l10n="rem.inputs"><?= l10n_text('rem.inputs') ?>
                <span class="tab-text"></span>
            </button>
            <button class="tab" data-tab="calibration" l10n="rem.calibration"><?= l10n_text('rem.calibration') ?>
                <span class="tab-text"></span>
            </button>
            <button class="tab" data-tab="other" l10n="rem.other"><?= l10n_text('rem.other') ?>
                <span class="tab-text"></span>
            </button>
            <button class="tab" data-tab="config" l10n="rem.config"><?= l10n_text('rem.config') ?>
                <span class="tab-text"></span>
            </button>
        </div>

        <div id="boost" class="tab-content active">
            <!-- Контейнер 1 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="boost.main.title"><?= l10n_text('boost.main.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td l10n="dialog.maintenance.en"><?= l10n_text('dialog.maintenance.en') ?></td>
                                <td><label class="switch"><input type="checkbox" id="boost-status"><span class="slider round"></span></label></td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.main.target"><?= l10n_text('boost.main.target') ?><div class="popup popup-hidden" l10n="boost.popup.boost.pressure"><?= l10n_text('boost.popup.boost.pressure') ?></div></td>
                                <td>
                                    <div class="inc-dec" id="target-off" style="pointer-events: auto;">
                                        <div class="value-button decrease" onclick="dv('boost-target',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-target" min="0" max="999" placeholder="..." onkeydown="return nolet(event);" onchange="limits_boost();" onkeyup="limits_boost();">
                                        <div class="value-button increase" onclick="iv('boost-target',1,1);limits_boost()"></div> kPa
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.main.start"><?= l10n_text('boost.main.start') ?><div class="popup popup-hidden" l10n="boost.popup.boost.step"></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-start',1,5)"></div>
                                        <input type="number" class="form-control" required="" id="boost-start" min="0" max="999" step="5" placeholder="..." onkeydown="return nolet(event);" onchange="limits_boost();" onkeyup="limits_boost();">
                                        <div class="value-button increase" onclick="iv('boost-start',1,5);limits_boost()"></div> kPa
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.main.threshold"><?= l10n_text('boost.main.threshold') ?><div class="popup popup-hidden" l10n="boost.popup.threshold"></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-threshold',1,5)"></div>
                                        <input type="number" class="form-control" required="" id="boost-threshold" min="0" max="999" step="5" placeholder="..." onkeydown="return nolet(event);" onchange="limits_boost();" onkeyup="limits_boost();">
                                        <div class="value-button increase" onclick="iv('boost-threshold',1,5);limits_boost()"></div> kPa
                                    </div>
                                </td>                            </tr>

                            <tr>
                                <td l10n="boost.main.duty"><?= l10n_text('boost.main.duty') ?></td>
                                <td>
                                    <div class="inc-dec" id="duty-off" style="pointer-events: auto;">
                                        <div class="value-button decrease" onclick="dv('boost-duty',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-duty" min="0" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('boost-duty',1,1);vlim('boost-duty',100)"></div> %
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.main.dc.correction"><?= l10n_text('boost.main.dc.correction') ?><div class="popup popup-hidden" l10n="boost.popup.dc.correction"><?= l10n_text('boost.popup.dc.correction') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-dc-corr',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-dc-corr" min="0" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('boost-dc-corr',1,1);vlim('boost-dc-corr',100)"></div> %
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.main.rpm.start"><?= l10n_text('boost.main.rpm.start') ?><div class="popup popup-hidden" l10n="boost.popup.rpm.start"><?= l10n_text('boost.popup.rpm.start') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-rpm-start',1,50)"></div>
                                        <input type="number" class="form-control" required="" id="boost-rpm-start" min="0" max="10000" step="50" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,10000);" onchange="vlim(this.id,10000);">
                                        <div class="value-button increase" onclick="iv('boost-rpm-start',1,50);vlim('boost-rpm-start',10000)"></div> rpm
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.main.rpm.end"><?= l10n_text('boost.main.rpm.end') ?><div class="popup popup-hidden" l10n="boost.popup.rpm.end"><?= l10n_text('boost.popup.rpm.end') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-rpm-end',1,50)"></div>
                                        <input type="number" class="form-control" required="" id="boost-rpm-end" min="0" max="10000" step="50" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,10000);" onchange="vlim(this.id,10000);">
                                        <div class="value-button increase" onclick="iv('boost-rpm-end',1,50);vlim('boost-rpm-end',10000)"></div> rpm
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td l10n="boost.main.rpm.duty"><?= l10n_text('boost.main.rpm.duty') ?></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-rpm-duty',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-rpm-duty" min="0" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('boost-rpm-duty',1,1);vlim('boost-rpm-duty',100)"></div> %
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.main.map"><?= l10n_text('boost.main.map') ?><div class="popup popup-hidden" l10n="boost.popup.map"><?= l10n_text('boost.popup.map') ?></div></td>
                                <td>
                                    <select id="boost-map" class="remote-button" onchange="filter();">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">OBD1</option>
                                        <option value="1">250 kPa</option>
                                        <option value="2">300 kPa</option>
                                        <option value="3">Custom</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.main.frequency"><?= l10n_text('boost.main.frequency') ?><div class="popup popup-hidden" l10n="boost.popup.frequency"><?= l10n_text('boost.popup.frequency') ?></div></td>
                                <td>
                                    <select id="boost-freq" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">30 Hz</option>
                                        <option value="1">60 Hz</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.main.digital.filter"><?= l10n_text('boost.main.digital.filter') ?><div class="popup popup-hidden" l10n="boost.popup.digital.filter"><?= l10n_text('boost.popup.digital.filter') ?></div></td>
                                <td>
                                    <div class="inc-dec" id="filter-off" style="pointer-events: auto;">
                                        <div class="value-button decrease" onclick="dv('boost-map-filter',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-map-filter" min="0" max="20" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,20);" onchange="vlim(this.id,20);">
                                        <div class="value-button increase" onclick="iv('boost-map-filter',1,1);vlim('boost-map-filter',20)"></div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="boost-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
            </div>
        </form>

            <!-- Контейнер 2 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="boost.pid.title"><?= l10n_text('boost.pid.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td class="popup-target" l10n="boost.pid.kp"><?= l10n_text('boost.pid.kp') ?><div class="popup popup-hidden" l10n="boost.popup.kp"></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pid-kp',0,0.01)"></div>
                                        <input type="number" class="form-control" required="" id="pid-kp" min="0" max="100" step="0.01" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('pid-kp',0,0.01);vlim('pid-kp',100);"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.pid.ki"><?= l10n_text('boost.pid.ki') ?><div class="popup popup-hidden" l10n="boost.popup.ki"><?= l10n_text('boost.popup.ki') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pid-ki',0,0.01)"></div>
                                        <input type="number" class="form-control" required="" id="pid-ki" min="0" max="100" step="0.01" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('pid-ki',0,0.01);vlim('pid-ki',100);"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.pid.kd"><?= l10n_text('boost.pid.kd') ?><div class="popup popup-hidden" l10n="boost.popup.kd"><?= l10n_text('boost.popup.kd') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pid-kd',0,0.01)"></div>
                                        <input type="number" class="form-control" required="" id="pid-kd" min="0" max="100" step="0.01" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('pid-kd',0,0.01);vlim('pid-kd',100);"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.pid.frequency"><?= l10n_text('boost.pid.frequency') ?><div class="popup popup-hidden" l10n="boost.popup.pid.frequency"><?= l10n_text('boost.popup.pid.frequency') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pid-freq',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pid-freq" min="5" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('pid-freq',1,1);vlim('pid-freq',100);"></div> Hz
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.pid.deadband"><?= l10n_text('boost.pid.deadband') ?><div class="popup popup-hidden" l10n="boost.popup.pid.deadband"></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pid-deadband',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pid-deadband" min="0" max="25" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,25);" onchange="vlim(this.id,25);">
                                        <div class="value-button increase" onclick="iv('pid-deadband',1,1);vlim('pid-deadband',25);"></div> kPa
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="boost.pid.mode"><?= l10n_text('boost.pid.mode') ?><div class="popup popup-hidden" l10n="boost.popup.pid.mode"></div></td>
                                <td>
                                    <select id="pid-mode" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="boost.option.mode.m"><?= l10n_text('boost.option.mode.m') ?></option>
                                        <option value="1" l10n="boost.option.mode.e"><?= l10n_text('boost.option.mode.e') ?></option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="pid-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>

            <!-- Контейнер 3 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="boost.gear.title"><?= l10n_text('boost.gear.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td colspan="2" l10n="dialog.maintenance.en"><?= l10n_text('dialog.maintenance.en') ?></td>
                                <td class="popup-target">
                                    <label class="switch"><input type="checkbox" id="boost-gear-status" onClick="checkInputs()"><span class="slider round"></span></label>
                                    <div class="popup popup-hidden" l10n="boost.popup.gear.note"><?= l10n_text('boost.popup.gear.note') ?></div>
                                </td>
                            </tr>
                            <tr>
                                <th l10n="boost.gear.gear"><?= l10n_text('boost.gear.gear') ?></th>
                                <th class="popup-target" l10n="boost.gear.target"><?= l10n_text('boost.gear.target') ?><div class="popup popup-hidden" l10n="boost.popup.boost.pressure"><?= l10n_text('boost.popup.boost.pressure') ?></div></th>
                                <th l10n="boost.gear.duty"><?= l10n_text('boost.gear.duty') ?></th>
                            </tr>
                            <tr>
                                <td>1</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-g1-target',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-g1-target" min="0" max="999" placeholder="..." onkeydown="return nolet(event);" onchange="limits_boost();" onkeyup="limits_boost();">
                                        <div class="value-button increase" onclick="iv('boost-g1-target',1,1);limits_boost()"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-g1-duty',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-g1-duty" min="0" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('boost-g1-duty',1,1);vlim('boost-g1-duty',100)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>2</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-g2-target',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-g2-target" min="0" max="999" placeholder="..." onkeydown="return nolet(event);" onchange="limits_boost();" onkeyup="limits_boost();">
                                        <div class="value-button increase" onclick="iv('boost-g2-target',1,1);limits_boost()"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-g2-duty',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-g2-duty" min="0" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('boost-g2-duty',1,1);vlim('boost-g2-duty',100)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>3</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-g3-target',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-g3-target" min="0" max="999" placeholder="..." onkeydown="return nolet(event);" onchange="limits_boost();" onkeyup="limits_boost();">
                                        <div class="value-button increase" onclick="iv('boost-g3-target',1,1);limits_boost()"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-g3-duty',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-g3-duty" min="0" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('boost-g3-duty',1,1);vlim('boost-g3-duty',100)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>4</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-g4-target',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-g4-target" min="0" max="999" placeholder="..." onkeydown="return nolet(event);" onchange="limits_boost();" onkeyup="limits_boost();">
                                        <div class="value-button increase" onclick="iv('boost-g4-target',1,1);limits_boost()"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-g4-duty',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-g4-duty" min="0" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('boost-g4-duty',1,1);vlim('boost-g4-duty',100)"></div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="boost-gear-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>
        </div>

        <div id="protection" class="tab-content">
            <!-- Контейнер 1 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="protection.title"><?= l10n_text('protection.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td class="popup-target" l10n="protection.max-ect.label"><?= l10n_text('protection.max-ect.label') ?><div class="popup popup-hidden" l10n="protection.max.description"><?= l10n_text('protection.max.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('max-ect',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="max-ect" min="0" max="125" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,125);" onchange="vlim(this.id,125);">
                                        <div class="value-button increase" onclick="iv('max-ect',1,1);vlim('max-ect',125)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.max-eot.label"><?= l10n_text('protection.max-eot.label') ?><div class="popup popup-hidden" l10n="protection.max.description"><?= l10n_text('protection.max.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('max-eot',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="max-eot" min="0" max="125" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,125);" onchange="vlim(this.id,125);">
                                        <div class="value-button increase" onclick="iv('max-eot',1,1);vlim('max-eot',125)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.max-iat.label"><?= l10n_text('protection.max-iat.label') ?><div class="popup popup-hidden" l10n="protection.max.description"><?= l10n_text('protection.max.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('max-iat',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="max-iat" min="0" max="125" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,125);" onchange="vlim(this.id,125);">
                                        <div class="value-button increase" onclick="iv('max-iat',1,1);vlim('max-iat',125)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.max-atf.label"><?= l10n_text('protection.max-atf.label') ?><div class="popup popup-hidden" l10n="protection.max.description"><?= l10n_text('protection.max.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('max-atf',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="max-atf" min="0" max="125" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,125);" onchange="vlim(this.id,125);">
                                        <div class="value-button increase" onclick="iv('max-atf',1,1);vlim('max-atf',125)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.max-aat.label"><?= l10n_text('protection.max-aat.label') ?><div class="popup popup-hidden" l10n="protection.max.description"><?= l10n_text('protection.max.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('max-aat',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="max-aat" min="0" max="125" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,125);" onchange="vlim(this.id,125);">
                                        <div class="value-button increase" onclick="iv('max-aat',1,1);vlim('max-aat',125)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.max-ext.label"><?= l10n_text('protection.max-ext.label') ?><div class="popup popup-hidden" l10n="protection.max.description"><?= l10n_text('protection.max.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('max-ext',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="max-ext" min="0" max="125" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,125);" onchange="vlim(this.id,125);">
                                        <div class="value-button increase" onclick="iv('max-ext',1,1);vlim('max-ext',125)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.max-egt.label"><?= l10n_text('protection.max-egt.label') ?><div class="popup popup-hidden" l10n="protection.max-egt.description"><?= l10n_text('protection.max-egt.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('max-egt',1,5)"></div>
                                        <input type="number" class="form-control" required="" id="max-egt" min="0" max="1000" step="5" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,1000);" onchange="vlim(this.id,1000);">
                                        <div class="value-button increase" onclick="iv('max-egt',1,5);vlim('max-egt',1000)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.safe-ect.label"><?= l10n_text('protection.safe-ect.label') ?><div class="popup popup-hidden" l10n="protection.safe.description"><?= l10n_text('protection.safe.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('min-ect',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="min-ect" min="0" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('min-ect',1,1);vlim('min-ect',100)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.safe-eot.label"><?= l10n_text('protection.safe-eot.label') ?><div class="popup popup-hidden" l10n="protection.safe.description"><?= l10n_text('protection.safe.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('min-eot',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="min-eot" min="0" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('min-eot',1,1);vlim('min-eot',100)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.safe-atf.label"><?= l10n_text('protection.safe-atf.label') ?><div class="popup popup-hidden" l10n="protection.safe.description"><?= l10n_text('protection.safe.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('min-atf',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="min-atf" min="0" max="100" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,100);" onchange="vlim(this.id,100);">
                                        <div class="value-button increase" onclick="iv('min-atf',1,1);vlim('min-atf',100)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.boost-limit.label"><?= l10n_text('protection.boost-limit.label') ?><div class="popup popup-hidden" l10n="protection.boost-limit.description"><?= l10n_text('protection.boost-limit.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('boost-limit',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="boost-limit" min="0" max="999" placeholder="..." onkeydown="return nolet(event);" onchange="limits_protection();" onkeyup="limits_protection();">
                                        <div class="value-button increase" onclick="iv('boost-limit',1,1);limits_protection()"></div> kPa
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.afr.label"><?= l10n_text('protection.afr.label') ?><div class="popup popup-hidden" l10n="protection.afr.description"><?= l10n_text('protection.afr.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('afr',0,0.1)"></div>
                                        <input type="number" class="form-control" required="" id="afr" min="0" max="22.4" step="0.1" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,22.4);" onchange="vlim(this.id,22.4);">
                                        <div class="value-button increase" onclick="iv('afr',0,0.1);vlim('afr',22.4)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.low-eop.label"><?= l10n_text('protection.low-eop.label') ?><div class="popup popup-hidden" l10n="protection.press.description"><?= l10n_text('protection.press.description') ?></div></td>
                                <td><label class="switch"><input type="checkbox" id="low-eop"><span class="slider round"></span></label></td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.low-flp.label"><?= l10n_text('protection.low-flp.label') ?><div class="popup popup-hidden" l10n="protection.press.description"><?= l10n_text('protection.press.description') ?></div></td>
                                <td><label class="switch"><input type="checkbox" id="low-fp"><span class="slider round"></span></label></td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="protection.knock.label"><?= l10n_text('protection.knock.label') ?><div class="popup popup-hidden" l10n="protection.knock.description"><?= l10n_text('protection.knock.description') ?></div></td>
                                <td><label class="switch"><input type="checkbox" id="knock"><span class="slider round"></span></label></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="p-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>
        </div>

        <div id="fan" class="tab-content">
            <!-- Контейнер 1 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="fan.activation.title"><?= l10n_text('fan.activation.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td class="popup-target" l10n="fan.mode.label"><?= l10n_text('fan.mode.label') ?><div class="popup popup-hidden" l10n="fan.mode.description"><?= l10n_text('fan.mode.description') ?></div></td>
                                <td>
                                    <select id="fan-mode-sel" class="remote-button" onchange="limits_protection();">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">SW</option>
                                        <option value="1">PWM</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td l10n="fan.source.label"><?= l10n_text('fan.source.label') ?></td>
                                <td>
                                    <select id="fan-src-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="fan.target.label"><?= l10n_text('fan.target.label') ?><div class="popup popup-hidden" l10n="fan.target.description"><?= l10n_text('fan.target.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('fan-target',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="fan-target" min="0" max="125" placeholder="..." onkeydown="return nolet(event);" onchange="limits_fan();" onkeyup="limits_fan();">
                                        <div class="value-button increase" onclick="iv('fan-target',1,1);limits_fan()"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="fan.ac.label"><?= l10n_text('fan.ac.label') ?><div class="popup popup-hidden" l10n="fan.ac.description"><?= l10n_text('fan.ac.description') ?></div></td>
                                <td><label class="switch"><input type="checkbox" id="fan-ac"><span class="slider round"></span></label></td>
                            </tr>
                            <tr>
                                <td l10n="fan.engine.label"><?= l10n_text('fan.engine.label') ?></td>
                                <td><label class="switch"><input type="checkbox" id="fan-engine"><span class="slider round"></span></label></td>
                            </tr>
                            <tr>
                                <td l10n="fan.test.label"><?= l10n_text('fan.test.label') ?></td>
                                <td><label class="switch"><input type="checkbox" id="fan-test"><span class="slider round"></span></label></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="fan-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>

            <!-- Контейнер 2 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="fan.pwm.title"><?= l10n_text('fan.pwm.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td l10n="fan.pwm.invert.label"><?= l10n_text('fan.pwm.invert.label') ?></td>
                                <td><label class="switch"><input type="checkbox" id="pwm-invert"><span class="slider round"></span></label></td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="fan.pwm.spd.label"><?= l10n_text('fan.pwm.spd.label') ?><div class="popup popup-hidden" l10n="fan.pwm.spd.description"><?= l10n_text('fan.pwm.spd.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pwm-spd',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pwm-spd" min="0" max="250" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,250);" onchange="vlim(this.id,250);">
                                        <div class="value-button increase" onclick="iv('pwm-spd',1,1);vlim('pwm-spd',250)"></div> km/h
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="fan.pwm.width.label"><?= l10n_text('fan.pwm.width.label') ?><div class="popup popup-hidden" l10n="fan.pwm.width.description"><?= l10n_text('fan.pwm.width.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pwm-width',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pwm-width" min="3" max="20" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,20);" onchange="vlim(this.id,20);">
                                        <div class="value-button increase" onclick="iv('pwm-width',1,1);vlim('pwm-width',20)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td l10n="fan.pwm.min-dc.label"><?= l10n_text('fan.pwm.min-dc.label') ?></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pwm-min-dc',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pwm-min-dc" min="10" max="30" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,30);" onchange="vlim(this.id,30);">
                                        <div class="value-button increase" onclick="iv('pwm-min-dc',1,1);vlim('pwm-min-dc',30)"></div> %
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="fan.pwm.freq.label"><?= l10n_text('fan.pwm.freq.label') ?><div class="popup popup-hidden" l10n="fan.pwm.freq.description"><?= l10n_text('fan.pwm.freq.description') ?></div></td>
                                <td>
                                    <select id="pwm-freq" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">490 Hz</option>
                                        <option value="1">120 Hz</option>
                                        <option value="2">30 Hz</option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="pwm-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>

            <!-- Контейнер 3 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="fan.sw.title"><?= l10n_text('fan.sw.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td l10n="fan.sw.hyst.label"><?= l10n_text('fan.sw.hyst.label') ?></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('hyst',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="hyst" min="1" max="10" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,10);" onchange="vlim(this.id,10);">
                                        <div class="value-button increase" onclick="iv('hyst',1,1);vlim('hyst',10)"></div> ℃
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="fan.sw.off-delay.label"><?= l10n_text('fan.sw.off-delay.label') ?><div class="popup popup-hidden" l10n="fan.sw.off-delay.description"><?= l10n_text('fan.sw.off-delay.description') ?></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('sw-off-delay',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="sw-off-delay" min="0" max="65" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,65);" onchange="vlim(this.id,65);">
                                        <div class="value-button increase" onclick="iv('sw-off-delay',1,1);vlim('sw-off-delay',65)"></div> sec
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="sw-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>
        </div>

        <div id="logic" class="tab-content">
            <!-- Контейнер 1 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="logic.pg0.title"><?= l10n_text('logic.pg0.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td l10n="dialog.maintenance.en"><?= l10n_text('dialog.maintenance.en') ?></td>
                                <td colspan="3"><label class="switch"><input type="checkbox" id="pg0-status"><span class="slider round"></span></label></td>
                            </tr>
                            <tr>
                                <td class="popup-target"><span l10n="logic.engine-run.label"><?= l10n_text('logic.engine-run.label') ?></span><div class="popup popup-hidden" l10n="logic.engine-run.description"><?= l10n_text('logic.engine-run.description') ?></div></td>
                                <td colspan="3"><label class="switch"><input type="checkbox" id="pg0-engine-run"><span class="slider round"></span></label></td>
                            </tr>
                            <tr>
                                <th></th>
                                <th><span l10n="logic.var.label"><?= l10n_text('logic.var.label') ?></span></th>
                                <th><span l10n="logic.operator.label"><?= l10n_text('logic.operator.label') ?></span></th>
                                <th><span l10n="logic.value.label"><?= l10n_text('logic.value.label') ?></span></th>
                            </tr>
                            <tr>
                                <td><span l10n="logic.condition-a.label"><?= l10n_text('logic.condition-a.label') ?></span></td>
                                <td>
                                    <select id="pg0-a-var" class="remote-button wh st" onchange="document.getElementById('pg0-a-value').value='0';limits_logic();">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                        <option value="7">TPS</option>
                                        <option value="8">SPD</option>
                                        <option value="9">RLC</option>
                                        <option value="10">BST</option>
                                        <option value="11">EOP</option>
                                        <option value="12">FLP</option>
                                        <option value="13">MAP</option>
                                        <option value="14">RPM</option>
                                        <option value="15">VLT</option>
                                        <option value="16">EGT</option>
                                        <option value="17">KNK</option>
                                        <option value="18">AFR</option>
                                        <option value="19">ERT</option>
                                        <option value="20">MH</option>
                                        <option value="21">BS1</option>
                                        <option value="22">BS2</option>
                                    </select>
                                </td>
                                <td>
                                    <select id="pg0-a-operand" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="1">&gt;</option>
                                        <option value="0">&lt;</option>
                                    </select>
                                </td>
                                <td>
                                    <div class="inc-dec popup-target">
                                        <input type="number" class="form-control" required="" id="pg0-a-value" min="0" max="65535" placeholder="..." onkeydown="return nolet(event);" onchange="limits_logic();" onkeyup="limits_logic();" step="1">
                                        <div class="popup popup-hidden" id="pg0-a-label" hidden=""></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td><span l10n="logic.condition-b.label"><?= l10n_text('logic.condition-b.label') ?></span></td>
                                <td>
                                    <select id="pg0-b-var" class="remote-button wh st" onchange="document.getElementById('pg0-b-value').value='0';limits_logic();">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                        <option value="7">TPS</option>
                                        <option value="8">SPD</option>
                                        <option value="9">RLC</option>
                                        <option value="10">BST</option>
                                        <option value="11">EOP</option>
                                        <option value="12">FLP</option>
                                        <option value="13">MAP</option>
                                        <option value="14">RPM</option>
                                        <option value="15">VLT</option>
                                        <option value="16">EGT</option>
                                        <option value="17">KNK</option>
                                        <option value="18">AFR</option>
                                        <option value="19">ERT</option>
                                        <option value="20">MH</option>
                                        <option value="21">BS1</option>
                                        <option value="22">BS2</option>
                                    </select>
                                </td>
                                <td>
                                    <select id="pg0-b-operand" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="1">&gt;</option>
                                        <option value="0">&lt;</option>
                                    </select>
                                </td>
                                <td>
                                    <div class="inc-dec popup-target">
                                        <input type="number" class="form-control" required="" id="pg0-b-value" min="0" max="65535" placeholder="..." onkeydown="return nolet(event);" onchange="limits_logic();" onkeyup="limits_logic();" step="1">
                                        <div class="popup popup-hidden" id="pg0-b-label" hidden=""></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td><span l10n="logic.function.label"><?= l10n_text('logic.function.label') ?></span></td>
                                <td colspan="3">
                                    <select id="pg0-func" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">A</option>
                                        <option value="1" l10n="logic.anb"><?= l10n_text('logic.anb') ?></option>
                                        <option value="2" l10n="logic.aorb"><?= l10n_text('logic.aorb') ?></option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td><span l10n="logic.turn-off-delay.label"><?= l10n_text('logic.turn-off-delay.label') ?></span></td>
                                <td colspan="3">
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pg0-off-delay',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pg0-off-delay" min="0" max="65" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,65);" onchange="vlim(this.id,65);">
                                        <div class="value-button increase" onclick="iv('pg0-off-delay',1,1);vlim('pg0-off-delay',65)"></div> sec
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td><span l10n="logic.turn-on-delay.label"><?= l10n_text('logic.turn-on-delay.label') ?></span></td>
                                <td colspan="3">
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pg0-on-delay',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pg0-on-delay" min="0" max="10" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,10);" onchange="vlim(this.id,10);">
                                        <div class="value-button increase" onclick="iv('pg0-on-delay',1,1);vlim('pg0-on-delay',10)"></div> sec
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target"><span l10n="logic.on-limit.label"><?= l10n_text('logic.on-limit.label') ?></span><div class="popup popup-hidden" l10n="logic.on-limit.description"><?= l10n_text('logic.on-limit.description') ?></div></td>
                                <td colspan="3">
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pg0-on-limit',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pg0-on-limit" min="0" max="10" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,10);" onchange="vlim(this.id,10);">
                                        <div class="value-button increase" onclick="iv('pg0-on-limit',1,1);vlim('pg0-on-limit',10)"></div> sec
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target"><span l10n="logic.loop.label"><?= l10n_text('logic.loop.label') ?></span><div class="popup popup-hidden" l10n="logic.loop.description"><?= l10n_text('logic.loop.description') ?></div></td>
                                <td colspan="3"><label class="switch"><input type="checkbox" id="pg0-loop"><span class="slider round"></span></label></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="pg0-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>

            <!-- Контейнер 2 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="logic.pg1.title"><?= l10n_text('logic.pg1.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td l10n="dialog.maintenance.en"><?= l10n_text('dialog.maintenance.en') ?></td>
                                <td colspan="3"><label class="switch"><input type="checkbox" id="pg1-status"><span class="slider round"></span></label></td>
                            </tr>
                            <tr>
                                <td class="popup-target"><span l10n="logic.engine-run.label"><?= l10n_text('logic.engine-run.label') ?></span><div class="popup popup-hidden" l10n="logic.engine-run.description"><?= l10n_text('logic.engine-run.description') ?></div></td>
                                <td colspan="3"><label class="switch"><input type="checkbox" id="pg1-engine-run"><span class="slider round"></span></label></td>
                            </tr>
                            <tr>
                                <th></th>
                                <th><span l10n="logic.var.label"><?= l10n_text('logic.var.label') ?></span></th>
                                <th><span l10n="logic.operator.label"><?= l10n_text('logic.operator.label') ?></span></th>
                                <th><span l10n="logic.value.label"><?= l10n_text('logic.value.label') ?></span></th>
                            </tr>
                            <tr>
                                <td><span l10n="logic.condition-a.label"><?= l10n_text('logic.condition-a.label') ?></span></td>
                                <td>
                                    <select id="pg1-a-var" class="remote-button wh st" onchange="document.getElementById('pg1-a-value').value='0';limits_logic();">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                        <option value="7">TPS</option>
                                        <option value="8">SPD</option>
                                        <option value="9">RLC</option>
                                        <option value="10">BST</option>
                                        <option value="11">EOP</option>
                                        <option value="12">FLP</option>
                                        <option value="13">MAP</option>
                                        <option value="14">RPM</option>
                                        <option value="15">VLT</option>
                                        <option value="16">EGT</option>
                                        <option value="17">KNK</option>
                                        <option value="18">AFR</option>
                                        <option value="19">ERT</option>
                                        <option value="20">MH</option>
                                        <option value="21">BS1</option>
                                        <option value="22">BS2</option>
                                    </select>
                                </td>
                                <td>
                                    <select id="pg1-a-operand" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="1">&gt;</option>
                                        <option value="0">&lt;</option>
                                    </select>
                                </td>
                                <td>
                                    <div class="inc-dec popup-target">
                                        <input type="number" class="form-control" required="" id="pg1-a-value" min="0" max="65535" placeholder="..." onkeydown="return nolet(event);" onchange="limits_logic();" onkeyup="limits_logic();" step="1">
                                        <div class="popup popup-hidden" id="pg1-a-label" hidden=""></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td><span l10n="logic.condition-b.label"><?= l10n_text('logic.condition-b.label') ?></span></td>
                                <td>
                                    <select id="pg1-b-var" class="remote-button wh st" onchange="document.getElementById('pg1-b-value').value='0';limits_logic();">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                        <option value="7">TPS</option>
                                        <option value="8">SPD</option>
                                        <option value="9">RLC</option>
                                        <option value="10">BST</option>
                                        <option value="11">EOP</option>
                                        <option value="12">FLP</option>
                                        <option value="13">MAP</option>
                                        <option value="14">RPM</option>
                                        <option value="15">VLT</option>
                                        <option value="16">EGT</option>
                                        <option value="17">KNK</option>
                                        <option value="18">AFR</option>
                                        <option value="19">ERT</option>
                                        <option value="20">MH</option>
                                        <option value="21">BS1</option>
                                        <option value="22">BS2</option>
                                    </select>
                                </td>
                                <td>
                                    <select id="pg1-b-operand" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="1">&gt;</option>
                                        <option value="0">&lt;</option>
                                    </select>
                                </td>
                                <td>
                                    <div class="inc-dec popup-target">
                                        <input type="number" class="form-control" required="" id="pg1-b-value" min="0" max="65535" placeholder="..." onkeydown="return nolet(event);" onchange="limits_logic();" onkeyup="limits_logic();" step="1">
                                        <div class="popup popup-hidden" id="pg1-b-label" hidden=""></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td><span l10n="logic.function.label"><?= l10n_text('logic.function.label') ?></span></td>
                                <td colspan="3">
                                    <select id="pg1-func" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">A</option>
                                        <option value="1" l10n="logic.anb"><?= l10n_text('logic.anb') ?></option>
                                        <option value="2" l10n="logic.aorb"><?= l10n_text('logic.aorb') ?></option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td><span l10n="logic.turn-off-delay.label"><?= l10n_text('logic.turn-off-delay.label') ?></span></td>
                                <td colspan="3">
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pg1-off-delay',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pg1-off-delay" min="0" max="65" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,65);" onchange="vlim(this.id,65);">
                                        <div class="value-button increase" onclick="iv('pg1-off-delay',1,1);vlim('pg1-off-delay',65)"></div> sec
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td><span l10n="logic.turn-on-delay.label"><?= l10n_text('logic.turn-on-delay.label') ?></span></td>
                                <td colspan="3">
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pg1-on-delay',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pg1-on-delay" min="0" max="10" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,10);" onchange="vlim(this.id,10);">
                                        <div class="value-button increase" onclick="iv('pg1-on-delay',1,1);vlim('pg1-on-delay',10)"></div> sec
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target"><span l10n="logic.on-limit.label"><?= l10n_text('logic.on-limit.label') ?></span><div class="popup popup-hidden" l10n="logic.on-limit.description"><?= l10n_text('logic.on-limit.description') ?></div></td>
                                <td colspan="3">
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('pg1-on-limit',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pg1-on-limit" min="0" max="10" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,10);" onchange="vlim(this.id,10);">
                                        <div class="value-button increase" onclick="iv('pg1-on-limit',1,1);vlim('pg1-on-limit',10)"></div> sec
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target"><span l10n="logic.loop.label"><?= l10n_text('logic.loop.label') ?></span><div class="popup popup-hidden" l10n="logic.loop.description"><?= l10n_text('logic.loop.description') ?></div></td>
                                <td colspan="3"><label class="switch"><input type="checkbox" id="pg1-loop"><span class="slider round"></span></label></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="pg1-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>

            <!-- logic.vars -->
            <div class="card-remote">
                <h1 l10n="logic.variables.title"><?= l10n_text('logic.variables.title') ?></h1>
                <table class="remote-table remote-table-horizontal">
                    <tbody>
                        <tr>
                            <td class="bld">ECT</td>
                            <td l10n="logic.var.ect.description"><?= l10n_text('logic.var.ect.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">EOT</td>
                            <td l10n="logic.var.eot.description"><?= l10n_text('logic.var.eot.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">IAT</td>
                            <td l10n="logic.var.iat.description"><?= l10n_text('logic.var.iat.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">ATF</td>
                            <td l10n="logic.var.atf.description"><?= l10n_text('logic.var.atf.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">AAT</td>
                            <td l10n="logic.var.aat.description"><?= l10n_text('logic.var.aat.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">EXT</td>
                            <td l10n="logic.var.ext.description"><?= l10n_text('logic.var.ext.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">TPS</td>
                            <td l10n="logic.var.tps.description"><?= l10n_text('logic.var.tps.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">SPD</td>
                            <td l10n="logic.var.spd.description"><?= l10n_text('logic.var.spd.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">RLC</td>
                            <td l10n="logic.var.rlc.description"><?= l10n_text('logic.var.rlc.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">BST</td>
                            <td l10n="logic.var.bst.description"><?= l10n_text('logic.var.bst.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">EOP</td>
                            <td l10n="logic.var.eop.description"><?= l10n_text('logic.var.eop.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">FLP</td>
                            <td l10n="logic.var.flp.description"><?= l10n_text('logic.var.flp.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">MAP</td>
                            <td l10n="logic.var.map.description"><?= l10n_text('logic.var.map.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">RPM</td>
                            <td l10n="logic.var.rpm.description"><?= l10n_text('logic.var.rpm.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">VLT</td>
                            <td l10n="logic.var.vlt.description"><?= l10n_text('logic.var.vlt.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">EGT</td>
                            <td l10n="logic.var.egt.description"><?= l10n_text('logic.var.egt.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">KNK</td>
                            <td l10n="logic.var.knk.description"><?= l10n_text('logic.var.knk.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">AFR</td>
                            <td l10n="logic.var.afr.description"><?= l10n_text('logic.var.afr.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">ERT</td>
                            <td l10n="logic.var.ert.description"><?= l10n_text('logic.var.ert.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">MH</td>
                            <td l10n="logic.var.mh.description"><?= l10n_text('logic.var.mh.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">BS1</td>
                            <td l10n="logic.var.bs1.description"><?= l10n_text('logic.var.bs1.description') ?></td>
                        </tr>
                        <tr>
                            <td class="bld">BS2</td>
                            <td l10n="logic.var.bs2.description"><?= l10n_text('logic.var.bs2.description') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="inputs" class="tab-content">
            <!-- Контейнер 1 -->
            <div class="card-remote">
                    <h1 l10n="inputs.aux.inputs.title"><?= l10n_text('inputs.aux.inputs.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td>AUX0</td>
                                <td>
                                    <select id="aux0-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                        <option value="7">MAP</option>
                                        <option value="8">FLP</option>
                                        <option value="9">AFR</option>
                                        <option value="10">EOP</option>
                                    </select>
                                </td>
                                <td class="popup-target">
                                    <label class="switch"><input type="checkbox" id="a0-pullup"><span class="slider round"></span></label>
                                    <div class="popup popup-hidden" l10n="inputs.aux.pullup.description"><?= l10n_text('inputs.aux.pullup.description') ?></div>
                                </td>
                                <td l10n="inputs.aux.pullup"><?= l10n_text('inputs.aux.pullup') ?></td>
                            </tr>
                            <tr>
                                <td>AUX1</td>
                                <td>
                                    <select id="aux1-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                        <option value="7">MAP</option>
                                        <option value="8">FLP</option>
                                        <option value="9">AFR</option>
                                        <option value="10">EOP</option>
                                    </select>
                                </td>
                                <td class="popup-target">
                                    <label class="switch"><input type="checkbox" id="a1-pullup"><span class="slider round"></span></label>
                                    <div class="popup popup-hidden" l10n="inputs.aux.pullup.description"><?= l10n_text('inputs.aux.pullup.description') ?></div>
                                </td>
                                <td l10n="inputs.aux.pullup"><?= l10n_text('inputs.aux.pullup') ?></td>
                            </tr>
                            <tr>
                                <td>AUX2</td>
                                <td>
                                    <select id="aux2-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                        <option value="7">MAP</option>
                                        <option value="8">FLP</option>
                                        <option value="9">AFR</option>
                                        <option value="10">EOP</option>
                                    </select>
                                </td>
                                <td></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td>AUX3</td>
                                <td>
                                    <select id="aux3-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                        <option value="7">MAP</option>
                                        <option value="8">FLP</option>
                                        <option value="9">AFR</option>
                                        <option value="10">EOP</option>
                                    </select>
                                </td>
                                <td></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td>AUX4</td>
                                <td>
                                    <select id="aux4-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                        <option value="7">MAP</option>
                                        <option value="8">FLP</option>
                                        <option value="9">AFR</option>
                                        <option value="10">EOP</option>
                                    </select>
                                </td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="aux-set-btn" class="btn btn-info btn-sm" l10n="btn.apply"><?= l10n_text('btn.apply') ?></button>
                    </div>
            </div>

            <!-- Контейнер 2 -->
            <div class="card-remote">
                    <h1 l10n="inputs.dsx.input.title"><?= l10n_text('inputs.dsx.input.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <th l10n="inputs.dsx.sensor"><?= l10n_text('inputs.dsx.sensor') ?></th>
                                <th l10n="inputs.dsx.bind"><?= l10n_text('inputs.dsx.bind') ?></th>
                                <th l10n="inputs.dsx.status"><?= l10n_text('inputs.dsx.status') ?></th>
                            </tr>
                            <tr>
                                <td>DS0</td>
                                <td>
                                    <select id="ds0-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                    </select>
                                </td>
                                <td class="popup-target">
                                    <div id="ds0-color"><span id="ds0-stat"></span></div>
                                    <div class="popup popup-hidden"><span id="ds0-addr"></span></div>
                                </td>
                            </tr>
                            <tr>
                                <td>DS1</td>
                                <td>
                                    <select id="ds1-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                    </select>
                                </td>
                                <td class="popup-target">
                                    <div id="ds1-color"><span id="ds1-stat"></span></div>
                                    <div class="popup popup-hidden"><span id="ds1-addr"></span></div>
                                </td>
                            </tr>
                            <tr>
                                <td>DS2</td>
                                <td>
                                    <select id="ds2-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                    </select>
                                </td>
                                <td class="popup-target">
                                    <div id="ds2-color"><span id="ds2-stat"></span></div>
                                    <div class="popup popup-hidden"><span id="ds2-addr"></span></div>
                                </td>
                            </tr>
                            <tr>
                                <td>DS3</td>
                                <td>
                                    <select id="ds3-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                    </select>
                                </td>
                                <td class="popup-target">
                                    <div id="ds3-color"><span id="ds3-stat"></span></div>
                                    <div class="popup popup-hidden"><span id="ds3-addr"></span></div>
                                </td>
                            </tr>
                            <tr>
                                <td>DS4</td>
                                <td>
                                    <select id="ds4-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="select.off"><?= l10n_text('select.off') ?></option>
                                        <option value="1">ECT</option>
                                        <option value="2">EOT</option>
                                        <option value="3">IAT</option>
                                        <option value="4">ATF</option>
                                        <option value="5">AAT</option>
                                        <option value="6">EXT</option>
                                    </select>
                                </td>
                                <td class="popup-target">
                                    <div id="ds4-color"><span id="ds4-stat"></span></div>
                                    <div class="popup popup-hidden"><span id="ds4-addr"></span></div>
                                </td>
                            </tr>
                            <tr>
                                <td l10n="inputs.dsx.sensors"><span id="ds-online"></span></td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="ds-set-btn" class="btn btn-info btn-sm" l10n="btn.apply"><?= l10n_text('btn.apply') ?></button>
                    </div>
            </div>

            <!-- Контейнер 3 -->
            <div class="card-remote">
                    <h1 l10n="inputs.bsx.inputs.title"><?= l10n_text('inputs.bsx.inputs.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td><span l10n="inputs.bsx.mode"><?= l10n_text('inputs.bsx.mode') ?></span></td>
                                <td>
                                    <select id="bsx-mode" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0" l10n="inputs.bsx.mode.gear"><?= l10n_text('inputs.bsx.mode.gear') ?></option>
                                        <option value="1" l10n="inputs.bsx.mode.logic"><?= l10n_text('inputs.bsx.mode.logic') ?></option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td l10n="inputs.bsx.bs1.pullup"><?= l10n_text('inputs.bsx.bs1.pullup') ?></td>
                                <td class="popup-target">
                                    <label class="switch"><input type="checkbox" id="bs1-pullup"><span class="slider round"></span></label>
                                    <div class="popup popup-hidden" l10n="inputs.bsx.pullup.description"><?= l10n_text('inputs.bsx.pullup.description') ?></div>
                                </td>
                            </tr>
                            <tr>
                                <td l10n="inputs.bsx.bs2.pullup"><?= l10n_text('inputs.bsx.bs2.pullup') ?></td>
                                <td class="popup-target">
                                    <label class="switch"><input type="checkbox" id="bs2-pullup"><span class="slider round"></span></label>
                                    <div class="popup popup-hidden" l10n="inputs.bsx.pullup.description"><?= l10n_text('inputs.bsx.pullup.description') ?></div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="bsx-set-btn" class="btn btn-info btn-sm" l10n="btn.apply"><?= l10n_text('btn.apply') ?></button>
                    </div>
            </div>

            <!-- Контейнер 4 -->
            <div class="card-remote">
                    <h1 l10n="inputs.vfd.input.title"><?= l10n_text('inputs.vfd.input.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td><span class="popup-target" l10n="inputs.vfd.mode"><?= l10n_text('inputs.vfd.mode') ?><div class="popup popup-hidden" l10n="inputs.vfd.description"><?= l10n_text('inputs.vfd.description') ?></div></span></td>
                                <td>
                                    <select id="vfd-mode" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">RPM (R6/V6)</option>
                                        <option value="1">RPM (R4/V8)</option>
                                        <option value="2">OBD1</option>
                                        <option value="3">OBD1+RPM (R6/V6)</option>
                                        <option value="4">OBD1+RPM (R4/V8)</option>
                                        <option value="5">RPM (V2)</option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="vfd-set-btn" class="btn btn-info btn-sm" l10n="btn.apply"><?= l10n_text('btn.apply') ?></button>
                    </div>
            </div>
        </div>

        <div id="calibration" class="tab-content">
            <!-- Контейнер 1 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="calibration.ntc.title"><?= l10n_text('calibration.ntc.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <th colspan="2" class="popup-target"><span l10n="calibration.ntc.input.label"><?= l10n_text('calibration.ntc.input.label') ?></span><div class="popup popup-hidden"><span l10n="calibration.ntc.input.description"><?= l10n_text('calibration.ntc.input.description') ?></span></div></th>
                                <th style="font-weight:normal">
                                    <select id="aux-in" class="remote-button" onchange="select_aux(); step();">
                                        <option value="" disabled="">...</option>
                                        <option value="0" selected="">AUX0</option>
                                        <option value="1">AUX1</option>
                                        <option value="2">AUX2</option>
                                        <option value="3">AUX3</option>
                                        <option value="4">AUX4</option>
                                    </select>
                                </th>
                            </tr>
                            <tr>
                                <th></th>
                                <th id="nom"></th>
                                <th><span l10n="calibration.ntc.unit"><?= l10n_text('calibration.ntc.unit') ?></span></th>
                            </tr>
                            <tr>
                                <td>0</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-v0',step(),step())"></div>
                                        <input type="number" class="form-control" required="" id="aux-v0" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,limits_calibration());" onchange="vlim(this.id,limits_calibration());" step="0.01" min="0.01" max="5">
                                        <div class="value-button increase" onclick="iv('aux-v0',step(),step());vlim('aux-v0',limits_calibration())"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-t0',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="aux-t0" min="0" max="150" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,150);" onchange="vlim(this.id,150);">
                                        <div class="value-button increase" onclick="iv('aux-t0',1,1);vlim('aux-t0',150)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>1</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-v1',step(),step())"></div>
                                        <input type="number" class="form-control" required="" id="aux-v1" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,limits_calibration());" onchange="vlim(this.id,limits_calibration());" step="0.01" min="0.01" max="5">
                                        <div class="value-button increase" onclick="iv('aux-v1',step(),step());vlim('aux-v1',limits_calibration())"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-t1',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="aux-t1" min="0" max="150" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,150);" onchange="vlim(this.id,150);">
                                        <div class="value-button increase" onclick="iv('aux-t1',1,1);vlim('aux-t1',150)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>2</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-v2',step(),step())"></div>
                                        <input type="number" class="form-control" required="" id="aux-v2" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,limits_calibration());" onchange="vlim(this.id,limits_calibration());" step="0.01" min="0.01" max="5">
                                        <div class="value-button increase" onclick="iv('aux-v2',step(),step());vlim('aux-v2',limits_calibration())"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-t2',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="aux-t2" min="0" max="150" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,150);" onchange="vlim(this.id,150);">
                                        <div class="value-button increase" onclick="iv('aux-t2',1,1);vlim('aux-t2',150)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>3</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-v3',step(),step())"></div>
                                        <input type="number" class="form-control" required="" id="aux-v3" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,limits_calibration());" onchange="vlim(this.id,limits_calibration());" step="0.01" min="0.01" max="5">
                                        <div class="value-button increase" onclick="iv('aux-v3',step(),step());vlim('aux-v3',limits_calibration())"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-t3',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="aux-t3" min="0" max="150" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,150);" onchange="vlim(this.id,150);">
                                        <div class="value-button increase" onclick="iv('aux-t3',1,1);vlim('aux-t3',150)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>4</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-v4',step(),step())"></div>
                                        <input type="number" class="form-control" required="" id="aux-v4" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,limits_calibration());" onchange="vlim(this.id,limits_calibration());" step="0.01" min="0.01" max="5">
                                        <div class="value-button increase" onclick="iv('aux-v4',step(),step());vlim('aux-v4',limits_calibration())"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-t4',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="aux-t4" min="0" max="150" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,150);" onchange="vlim(this.id,150);">
                                        <div class="value-button increase" onclick="iv('aux-t4',1,1);vlim('aux-t4',150)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>5</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-v5',step(),step())"></div>
                                        <input type="number" class="form-control" required="" id="aux-v5" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,limits_calibration());" onchange="vlim(this.id,limits_calibration());" step="0.01" min="0.01" max="5">
                                        <div class="value-button increase" onclick="iv('aux-v5',step(),step());vlim('aux-v5',limits_calibration())"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-t5',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="aux-t5" min="0" max="150" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,150);" onchange="vlim(this.id,150);">
                                        <div class="value-button increase" onclick="iv('aux-t5',1,1);vlim('aux-t5',150)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>6</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-v6',step(),step())"></div>
                                        <input type="number" class="form-control" required="" id="aux-v6" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,limits_calibration());" onchange="vlim(this.id,limits_calibration());" step="0.01" min="0.01" max="5">
                                        <div class="value-button increase" onclick="iv('aux-v6',step(),step());vlim('aux-v6',limits_calibration())"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-t6',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="aux-t6" min="0" max="150" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,150);" onchange="vlim(this.id,150);">
                                        <div class="value-button increase" onclick="iv('aux-t6',1,1);vlim('aux-t6',150)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>7</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-v7',step(),step())"></div>
                                        <input type="number" class="form-control" required="" id="aux-v7" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,limits_calibration());" onchange="vlim(this.id,limits_calibration());" step="0.01" min="0.01" max="5">
                                        <div class="value-button increase" onclick="iv('aux-v7',step(),step());vlim('aux-v7',limits_calibration())"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-t7',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="aux-t7" min="0" max="150" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,150);" onchange="vlim(this.id,150);">
                                        <div class="value-button increase" onclick="iv('aux-t7',1,1);vlim('aux-t7',150)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>8</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-v8',step(),step())"></div>
                                        <input type="number" class="form-control" required="" id="aux-v8" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,limits_calibration());" onchange="vlim(this.id,limits_calibration());" step="0.01" min="0.01" max="5">
                                        <div class="value-button increase" onclick="iv('aux-v8',step(),step());vlim('aux-v8',limits_calibration())"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-t8',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="aux-t8" min="0" max="150" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,150);" onchange="vlim(this.id,150);">
                                        <div class="value-button increase" onclick="iv('aux-t8',1,1);vlim('aux-t8',150)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>9</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-v9',step(),step())"></div>
                                        <input type="number" class="form-control" required="" id="aux-v9" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,limits_calibration());" onchange="vlim(this.id,limits_calibration());" step="0.01" min="0.01" max="5">
                                        <div class="value-button increase" onclick="iv('aux-v9',step(),step());vlim('aux-v9',limits_calibration())"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('aux-t9',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="aux-t9" min="0" max="150" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,150);" onchange="vlim(this.id,150);">
                                        <div class="value-button increase" onclick="iv('aux-t9',1,1);vlim('aux-t9',150)"></div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="cal-aux-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>

            <!-- Контейнер 2 -->
            <div class="card-remote">
                    <h1 l10n="calibration.pressure.title"><?= l10n_text('calibration.pressure.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td><span l10n="calibration.pressure.oil.label"><?= l10n_text('calibration.pressure.oil.label') ?></span></td>
                                <td>
                                    <select id="eop-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">10 bar</option>
                                        <option value="1">7 bar</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td><span l10n="calibration.pressure.fuel.label"><?= l10n_text('calibration.pressure.fuel.label') ?></span></td>
                                <td>
                                    <select id="fp-sel" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">10 bar</option>
                                        <option value="1">7 bar</option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="ps-set-btn" class="btn btn-info btn-sm" l10n="btn.apply"><?= l10n_text('btn.apply') ?></button>
                    </div>
            </div>

            <!-- Контейнер 3 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="calibration.afr.title"><?= l10n_text('calibration.afr.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td><span l10n="calibration.afr.0v.label"><?= l10n_text('calibration.afr.0v.label') ?></span></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('afr-0v',0,0.01)"></div>
                                        <input type="number" class="form-control" required="" id="afr-0v" min="0" max="25" step="0.01" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,25);" onchange="vlim(this.id,25);">
                                        <div class="value-button increase" onclick="iv('afr-0v',0,0.01);vlim('afr-0v',25)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td><span l10n="calibration.afr.5v.label"><?= l10n_text('calibration.afr.5v.label') ?></span></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('afr-5v',0,0.01)"></div>
                                        <input type="number" class="form-control" required="" id="afr-5v" min="0" max="25" step="0.01" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,25);" onchange="vlim(this.id,25);">
                                        <div class="value-button increase" onclick="iv('afr-5v',0,0.01);vlim('afr-5v',25)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target"><span l10n="calibration.afr.filter.label"><?= l10n_text('calibration.afr.filter.label') ?></span><div class="popup popup-hidden"><span l10n="calibration.afr.filter.description"><?= l10n_text('calibration.afr.filter.description') ?></span></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('afr-filter',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="afr-filter" min="0" max="20" step="1" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,20);" onchange="vlim(this.id,20);">
                                        <div class="value-button increase" onclick="iv('afr-filter',1,1);vlim('afr-filter',20)"></div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="afr-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>

            <!-- Контейнер 4 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="calibration.custom-map.title"><?= l10n_text('calibration.custom-map.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <th></th>
                                <th l10n="datasum.min"><?= l10n_text('datasum.min') ?></th>
                                <th l10n="datasum.max"><?= l10n_text('datasum.max') ?></th>
                            </tr>
                            <tr>
                                <td>Volt</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('map-0v',0,0.01)"></div>
                                        <input type="number" class="form-control" required="" id="map-0v" min="0" max="5" step="0.01" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,5);" onchange="vlim(this.id,5);">
                                        <div class="value-button increase" onclick="iv('map-0v',0,0.01);vlim('map-0v',5)"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('map-1v',0,0.01)"></div>
                                        <input type="number" class="form-control" required="" id="map-1v" min="0" max="5" step="0.01" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,5);" onchange="vlim(this.id,5);">
                                        <div class="value-button increase" onclick="iv('map-1v',0,0.01);vlim('map-1v',5)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target"><div class="popup popup-hidden"><span l10n="calibration.custom-map.kpa.description"><?= l10n_text('calibration.custom-map.kpa.description') ?></span></div>kPa</td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('map-0p',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="map-0p" min="0" max="1000" step="1" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,1000);" onchange="vlim(this.id,1000);">
                                        <div class="value-button increase" onclick="iv('map-0p',1,1);vlim('map-0p',1000)"></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('map-1p',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="map-1p" min="0" max="1000" step="1" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,1000);" onchange="vlim(this.id,1000);">
                                        <div class="value-button increase" onclick="iv('map-1p',1,1);vlim('map-1p',1000)"></div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="map-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>
        </div>

        <div id="other" class="tab-content">
            <!-- Контейнер 1 -->
            <form>
                <div class="card-remote">
                    <h1 l10n="other.title"><?= l10n_text('other.title') ?></h1>
                    <table class="remote-table remote-table-horizontal">
                        <tbody>
                            <tr>
                                <td l10n="other.voltmeter.correction"><?= l10n_text('other.voltmeter.correction') ?></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('vlt-corr',0,0.01)"></div>
                                        <input type="number" class="form-control" required="" id="vlt-corr" min="0" max="2.55" step="0.01" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,2.55);" onchange="vlim(this.id,2.55);">
                                        <div class="value-button increase" onclick="iv('vlt-corr',0,0.01);vlim('vlt-corr',2.55)"></div> V
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="other.rpm.multiplier"><?= l10n_text('other.rpm.multiplier') ?><div class="popup popup-hidden" l10n="other.rpm.multiplier.description"></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('rpm-mult',0,0.01)"></div>
                                        <input type="number" class="form-control" required="" id="rpm-mult" min="0.01" max="1.99" step="0.01" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,1.99);" onchange="vlim(this.id,1.99);">
                                        <div class="value-button increase" onclick="iv('rpm-mult',0,0.01);vlim('rpm-mult',1.99)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="other.speed.multiplier"><?= l10n_text('other.speed.multiplier') ?><div class="popup popup-hidden" l10n="other.speed.multiplier.description"></div></td>
                                <td>
                                    <div class="inc-dec">
                                        <div class="value-button decrease" onclick="dv('spd-mult',0,0.01)"></div>
                                        <input type="number" class="form-control" required="" id="spd-mult" min="0.01" max="1.99" step="0.01" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,1.99);" onchange="vlim(this.id,1.99);">
                                        <div class="value-button increase" onclick="iv('spd-mult',0,0.01);vlim('spd-mult',1.99)"></div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td l10n="other.pim.signal.mode"><?= l10n_text('other.pim.signal.mode') ?></td>
                                <td>
                                    <select id="pim-mode" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">Static</option>
                                        <option value="1">MAP</option>
                                        <option value="2">MAF</option>
                                        <option value="3">ECT</option>
                                        <option value="4">EOT</option>
                                        <option value="5">IAT</option>
                                        <option value="6">ATF</option>
                                        <option value="7">AAT</option>
                                        <option value="8">EXT</option>
                                        <option value="9">BST</option>
                                        <option value="10">FLP</option>
                                        <option value="11">EOP</option>
                                        <option value="12">AFR</option>
                                        <option value="13">EGT</option>
                                        <option value="14">RPM</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td l10n="other.pim.signal.output"><?= l10n_text('other.pim.signal.output') ?></td>
                                <td>
                                    <div class="inc-dec" id="pim-off" style="pointer-events: auto;">
                                        <div class="value-button decrease" onclick="dv('pim-out',1,1)"></div>
                                        <input type="number" class="form-control" required="" id="pim-out" min="0" max="85" placeholder="..." onkeydown="return nolet(event);" onkeyup="vlim(this.id,85);" onchange="vlim(this.id,85);">
                                        <div class="value-button increase" onclick="iv('pim-out',1,1);vlim('pim-out',85)"></div> %
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="other.motorhours.mode"><?= l10n_text('other.motorhours.mode') ?><div class="popup popup-hidden" l10n="other.motorhours.mode.description"></div></td>
                                <td>
                                    <select id="mh-mode" class="remote-button">
                                        <option value="" disabled="" selected="">...</option>
                                        <option value="0">Simple</option>
                                        <option value="1">Advanced</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td class="popup-target" l10n="other.motorhours.history"><?= l10n_text('other.motorhours.history') ?><div class="popup popup-hidden" l10n="other.motorhours.history.description"><?= l10n_text('other.motorhours.history.description') ?></div></td>
                                <td><span id="mr-hist">1092h</span></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="cntr">
                        <button id="misc-set-btn" class="btn btn-info btn-sm" l10n="btn.apply" type="button"><?= l10n_text('btn.apply') ?></button>
                    </div>
                </div>
            </form>
        </div>

        <div id="config" class="tab-content">
            <!-- Контейнер 1 -->
            <div class="card-remote" id="log">
                <h1 l10n="config.title"><?= l10n_text('config.title') ?></h1>
                <div id="" style="display: flex; justify-content: center;">
                    <div style="display:flex; justify-content:center;">
                             <input class="btn btn-default" style="border-radius:5px;width:100%" type="file" name="file[]" id="cfgFile" onchange="checkCfg();" accept=".b64">
                    </div>
                </div>
                <div class="cntr" style="gap:10px">
                    <button id="config-upload-btn" disabled class="btn btn-info btn-sm" l10n="btn.upload" type="button"><?= l10n_text('btn.upload') ?></button>
                    <button id="config-download-btn" class="btn btn-info btn-sm" l10n="btn.download" type="button"><?= l10n_text('btn.download') ?></button>
                </div>
            </div>

        </div>
    </div>

    <script>
    window.REMOTE_CONFIG = <?php
    // Shared pages get only their existing remote-scoped HMAC capability.
    // The primary device API token is present ONLY on the authenticated owner page.
    $remoteConfig = [
        'dataStr' => $data ?? '',
        'hasUid'  => isset($uid),
    ];
    if (isset($uid)) {
        $remoteConfig['shareAccess'] = [
            'u'   => $uid,
            'sig' => $sig,
        ];
    } else {
        $remoteConfig['token'] = $token ?? '';
    }
    echo json_encode($remoteConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    ?>;
    </script>
    <script src="<?php echo version_url('/static/js/remote_inc.js'); ?>"></script>
<?php } else { ?>
        <div id="right-container" class="col-md-auto col-xs-12">
            <div class="login" style="text-align:center; width:fit-content; margin: 50px auto">
                <h4 l10n="nodata.show"><?= l10n_text('nodata.show') ?></h4>
                <h6 l10n="remote.empty.label"><?= l10n_text('remote.empty.label') ?></h6>
            </div>
        </div>
<?php } ?>
</body>
</html>
