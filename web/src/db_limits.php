<?php
if (!isset($_SESSION['admin'])) { //admin not need db tables
    require_once __DIR__ . '/auth_user.php';
    refresh_browser_account_limit($db);
    require_once __DIR__ . '/get_sessions.php';
    require_once __DIR__ . '/get_columns.php';
    require_once __DIR__ . '/helpers.php';

    // Cache keys
    $db_limit_cache_key    = "session_count_{$user_id}";

    $db_limit = false;
    if ($memcached_connected) {
        $db_limit = $memcached->get($db_limit_cache_key);
    }

    if ($db_limit === false) {
        $db_limit = (int)$db->execute_query(
            "SELECT COUNT(*) FROM sessions WHERE user_id = ?",
            [$user_id]
        )->fetch_row()[0];
        if ($memcached_connected) {
            try {
                // короткий TTL — счётчик меняется на каждой загрузке
                $memcached->set($db_limit_cache_key, $db_limit, 60);
            } catch (Exception $e) {
                $errorMessage = sprintf("Ratel cache error for user %s: %s (Code: %d)", $username, $e->getMessage(), $e->getCode());
                error_log($errorMessage);
            }
        }
    }

    // Current browser quota has already been refreshed above.
    // The cached count is for display, not account authorization.
    $db_used = $limit == -1 ? 0 : $db_limit . '/' . $limit;

    if (!headers_sent()) {
        setcookie("storage_usage", $db_used, 0, "/");
    }
}
