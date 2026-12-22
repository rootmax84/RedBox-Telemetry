<?php

function get_db_connection() {
    global $live_data_rate, $db_engine, $admin, $salt, $username;
    include __DIR__ . '/creds.php';

    if (!isset($db)) {
        try {
            $db = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
        } catch (Exception $e) {
            if (is_maintenance()) {
                header('Location: /catch?c=maintenance');
                exit;
            } else {
                header('Location: /catch?c=dberror');
                exit;
            }
        }
    }

    return $db;
}

//Get Username from Browser-Request
function get_user()
{
    if (isset($_POST["user"])) {
        $user = $_POST['user'];
    }
    elseif (isset($_GET["user"])) {
        $user = $_GET['user'];
    }
    else
    {
        $user = "";
    }

    return $user;
}

//Get Password from Browser-Request
function get_pass()
{
    if (isset($_POST["pass"])) {
        $pass = $_POST['pass'];
    }
    elseif (isset($_GET["pass"])) {
        $pass = $_GET['pass'];
    }
    else
    {
        $pass = "";
    }

    return $pass;
}

function check_login_attempts($user) {
    $db = get_db_connection();

    // Clean install — таблица users ещё не создана
    if (!check_table_exists($db, 'users')) {
        return true;
    }

    $result = $db->execute_query("SELECT login_attempts, UNIX_TIMESTAMP(last_attempt) as last_attempt FROM users WHERE user=?", [$user]);

    if (!$result || !$result->num_rows) {
        return true;
    }

    $row = $result->fetch_assoc();

    if (isset($row['login_attempts']) && isset($row['last_attempt'])) {
        if ($row['login_attempts'] >= 5 && (time() - $row['last_attempt']) < 300) {
            return false; // Blocked
        }
    }

    return true; // Not blocked
}

function update_login_attempts($user, $success) {
    $db = get_db_connection();

    if ($success) {
        $db->execute_query("UPDATE users SET login_attempts = 0, last_attempt = NOW() WHERE user=?", [$user]);
    } else {
        $db->execute_query("UPDATE users SET login_attempts = login_attempts + 1, last_attempt = NOW() WHERE user=?", [$user]);
    }
}

/**
 * Only password-authenticated users have a browser login session.
 * A signed public /share link is authorization for that one resource,
 * never a substitute for this account identity.
 */
function has_authenticated_browser_identity(array $session): bool
{
    return !empty($session['torque_logged_in'])
        && isset($session['torque_user'])
        && is_string($session['torque_user'])
        && trim($session['torque_user']) !== ''
        && isset($session['uid'])
        && (filter_var($session['uid'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false);
}

/**
 * Browser account revoked. Keep a marker until logout so concurrent
 * heartbeat/plot requests also report disabled instead of login expired.
 */
function deny_disabled_browser_account(): never
{
    $_SESSION = ['torque_disabled' => true];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    header('Cache-Control: no-store');
    header('X-Ratel-Auth: disabled');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $mode = strtolower($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '');
    $script = basename($_SERVER['SCRIPT_FILENAME'] ?? '');
    $background = $method === 'HEAD'
        || $script === 'auth.php'
        || ($mode !== '' && $mode !== 'navigate')
        || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
        || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/event-stream') !== false
        || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;

    if ($background) {
        // Older head.js redirects to / on 401; the revoked marker then
        // sends it to catch. Updated tabs navigate directly on 403.
        $legacy = $method === 'HEAD' && $script === 'auth.php'
            && ($_SERVER['HTTP_X_RATEL_AUTH_CHECK'] ?? '') !== '1';
        http_response_code($legacy ? 401 : 403);
        header('Content-Type: application/json');
        if ($method !== 'HEAD') {
            echo json_encode(['error' => 'disabled', 'redirect' => '/catch?c=disabled']);
        }
    } else {
        header('Location: /catch?c=disabled', true, 302);
    }
    exit;
}

/**
 * Refresh browser quota using the existing user_status_<login> cache.
 * Called only by the Redis-backed heartbeat and existing db_limits.php pages.
 * The admin update already invalidates this key via cache_flush().
 */
function refresh_browser_account_limit(mysqli $db): void
{
    global $memcached, $memcached_connected, $db_cache_meta_ttl, $limit;

    if (!has_authenticated_browser_identity($_SESSION ?? []) || isset($_SESSION['admin'])) {
        return;
    }

    $username = $_SESSION['torque_user'];
    $key = "user_status_{$username}";
    $status = $memcached_connected ? $memcached->get($key) : false;

    // 0 is a cached disabled account, not a cache miss.
    if (!is_int($status)) {
        $row = $db->execute_query(
            'SELECT s FROM users WHERE id=? AND user=?',
            [(int)$_SESSION['uid'], $username]
        )->fetch_assoc();
        $status = (int)($row['s'] ?? 0);

        if ($memcached_connected) {
            $memcached->set($key, $status, $db_cache_meta_ttl ?? 300);
        }
    }

    $limit = $_SESSION['torque_limit'] = $status;
    if ($status === 0) {
        deny_disabled_browser_account();
    }
}

//Auth user by user/pass
/** Admin account is identified by the configured login, never by its session quota (s=0). */
function is_admin_account(string $authenticatedUser, string $configuredAdmin): bool
{
    return $configuredAdmin !== '' && hash_equals($configuredAdmin, $authenticatedUser);
}

/** Assign the session role exclusively from a password-verified account name. */
function assign_authenticated_role(string $authenticatedUser, string $configuredAdmin): void
{
    if (is_admin_account($authenticatedUser, $configuredAdmin)) {
        $_SESSION['admin'] = true;
    } else {
        unset($_SESSION['admin']);
    }
}

function auth_user()
{
    $db = get_db_connection();
    global $live_data_rate, $admin;

    // ── Clean install: файл `install` создаётся startup-скриптом контейнера,
    //    удаляется после первого успешного захода на страницу логина.
    //    Гарантирует, что таблица users + admin существуют.
    //    Идемпотентно (CREATE TABLE IF NOT EXISTS + INSERT при пустой таблице).
    if (file_exists(__DIR__ . '/../install')) {
        create_users_table();
        unlink(__DIR__ . '/../install');
    }

    $user = preg_replace('/\s+/', '', get_user());
    $pass = preg_replace('/\s+/', '', get_pass());

    if (!check_login_attempts($user)) {
        header('Location: /catch?c=toomanyattempts');
        exit;
    }

    $userqry = $db->execute_query("SELECT id, user, pass, s, time, sessions_filter, share_secret FROM users WHERE user=?", [$user]);

    if (!$userqry->num_rows) {
        update_login_attempts($user, false);
        return false;
    } else {
        $row = $userqry->fetch_assoc();
        if (password_verify($pass, $row["pass"])) {
            // A fresh authenticated session must not inherit a previous role.
            // The built-in administrator is created with s=0 by design;
            // db_limits.php skips the disabled-user check only for this role.
            assign_authenticated_role((string)$row['user'], (string)($admin ?? ''));
            $_SESSION['torque_user'] = $row["user"];
            $_SESSION['torque_limit'] = $row["s"];
            setcookie("stream", true);
            setcookie("timeformat", $row["time"], 0, "/");
            $_COOKIE['timeformat'] = $row["time"];
            setcookie("tracking-rate", $live_data_rate);
            $_SESSION['sessions_filter'] = $row["sessions_filter"];
            $_SESSION['uid'] = $row["id"];
            $_SESSION['share_secret'] = $row["share_secret"];
            update_login_attempts($user, true);
            $db->close();

            $usr_new_sess = sys_get_temp_dir().'/'.$user;
            if (file_exists($usr_new_sess)) {
                unlink($usr_new_sess);
            }

            return true;
        } else {
            update_login_attempts($user, false);
            return false;
        }
    }
}

/**
 * Clean install: создать таблицу users (IF NOT EXISTS) и завести админа,
 * если таблица пуста. Вызывается из auth_user() при наличии файла `install`.
 *
 * Для уже работающей инсталляции ALTER-ы новых колонок выполняет migrate.php
 * (не эта функция). Здесь — только базовый набор колонок.
 */
function create_users_table()
{
    $db = get_db_connection();
    global $db_engine, $admin, $salt;

    $is_empty = "SELECT * FROM users LIMIT 1";

    $table = "CREATE TABLE IF NOT EXISTS users (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        s mediumint NOT NULL DEFAULT 100,
        user varchar(128) COLLATE utf8mb4_bin NOT NULL,
        pass char(60) NOT NULL,
        token char(64) NULL,
        tg_token varchar(50) NULL,
        tg_chatid bigint(20) NULL,
        share_secret char(32) NULL,
        share_id char(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
        speed enum('No conversion','km to miles','miles to km') NOT NULL DEFAULT 'No conversion',
        temp enum('No conversion','Celsius to Fahrenheit','Fahrenheit to Celsius') NOT NULL DEFAULT 'No conversion',
        pressure enum('No conversion','Psi to Bar','Bar to Psi') NOT NULL DEFAULT 'No conversion',
        boost enum('No conversion','Psi to Bar','Bar to Psi') NOT NULL DEFAULT 'No conversion',
        time enum('24','12') NOT NULL DEFAULT '24',
        lang enum('en','ru','es','de') NOT NULL DEFAULT 'en',
        sessions_filter tinyint(1) NOT NULL DEFAULT 1,
        api_gps tinyint(1) NOT NULL DEFAULT 0,
        mcp_enabled tinyint(1) NOT NULL DEFAULT 0,
        mcu_data varchar(2048) NULL,
        login_attempts tinyint UNSIGNED DEFAULT 0,
        last_attempt DATETIME,
        PRIMARY KEY (id),
        UNIQUE KEY user (user),
        UNIQUE KEY token (token),
        UNIQUE KEY idx_users_share_id (share_id))
        ENGINE=".$db_engine." DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $db->query($table);
    if (!$db->query($is_empty)->num_rows) {
        $db->execute_query("INSERT INTO users (s, user, pass) VALUES (?,?,?)", [0, $admin, password_hash('admin', PASSWORD_DEFAULT, $salt)]);
    }
    $db->close();
}

function check_table_exists($db, $table_name) {
    $query = "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param("s", $table_name);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

function logout_user()
{
    // An obsolete tab may still request /logout after the user signed out.
    // Do not destroy the new anonymous session (and its login-form CSRF).
    if (session_status() === PHP_SESSION_ACTIVE
        && (has_authenticated_browser_identity($_SESSION) || !empty($_SESSION['torque_disabled']))) {
        $_SESSION = [];
        session_destroy();
        setcookie('stream', '', time() - 3600, '/');
    }
    header('Location: /');
    exit;
}
