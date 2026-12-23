<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/localization.php';

// Extract cache-busting timestamp for localStorage key
preg_match('/\d+/', version_url('translations.php'), $l10n_match);
$l10n_time = $l10n_match[0] ?? '';

// A public share exposes only the signed resource, never the account name.
// Keep $username for server-side queries; do not include it in the page HTML.
$is_public_share = defined('RATEL_PUBLIC_SHARE_REQUEST') && RATEL_PUBLIC_SHARE_REQUEST;
$head_username = (!$is_public_share && isset($username) && isset($admin) && $username != $admin)
    ? $username
    : '';
// Admin pages still need their own theme key, but public shares must not reveal it.
$head_theme_username = $is_public_share
    ? ''
    : (isset($_SESSION['admin'])
        ? (string)($_SESSION['torque_user'] ?? ($admin ?? ''))
        : $head_username);
$head_host = htmlspecialchars($_SERVER['HTTP_HOST'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?= escapeHtml($l10n_page_locale) ?>" data-theme="light"<?php if (!empty($settings_unified_page)) echo ' class="settings-document"'; ?>>
<head>
<meta charset="utf-8">
<meta name="theme-color" content="#e6e6e6">
<link rel="preload" href="/static/css/lato.woff2" as="font" type="font/woff2" crossorigin>
<script>
window.HEAD_CONFIG = <?php echo json_encode([
    'l10nTime'   => $l10n_time,
    'l10nLocale' => $l10n_page_locale,
    'l10nCatalog' => $l10n_page_catalog,
    'username'   => $head_username,
    'themeUsername' => $head_theme_username,
    'forceLightTheme' => !empty($head_force_light_theme),
    'publicShare' => $is_public_share,
    'torqueUser' => !$is_public_share && isset($_SESSION['torque_user']),
    'authPoll'   => !$is_public_share && !is_maintenance()
                    && isset($_SESSION['torque_user']),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="<?php echo version_url('/static/js/theme.js'); ?>"></script>
<script>
document.documentElement.classList.add('choices-pending', 'l10n-pending');
<?php if (!empty($session_id) && ($is_public_share || !isset($_SESSION['admin']))) { ?>
document.documentElement.classList.add('session-initial-loading');
<?php } ?>
</script>
<script src="<?php echo version_url('/static/js/localization.js'); ?>"></script>
<meta property="og:title" content="RedBox Telemetry">
<meta property="og:type" content="website">
<meta property="og:image" content="https://<?php echo $head_host; ?>/static/img/android-chrome-192x192.png">
<meta property="og:description" content="Go hard!">
<meta property="og:site_name" content="RedBox Automotive">
<link rel="apple-touch-icon" sizes="180x180" href="/static/img/apple-touch-icon.png">
<link rel="icon" type="image/png" sizes="32x32" href="/static/img/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/static/img/favicon-16x16.png">
<link rel="manifest" href="/static/img/manifest.json">
<link rel="mask-icon" href="/static/img/safari-pinned-tab.svg" color="#5bbad5">
<?php if (!$is_public_share): // Public pages do not require or rotate account CSRF tokens. ?>
<meta name="csrf-token" content="<?php echo generate_csrf_token(); ?>">
<meta name="csrf-token-expiry" content="<?php echo $_SESSION['csrf_token_time'] + 3300; ?>">
<?php endif; ?>
<meta name="viewport" content="width=device-width, initial-scale=0.8">
<title>RedBox Telemetry</title>
<meta name="description" content="RedBox Telemetry">
<link rel="stylesheet" href="<?php echo escapeHtml(version_url('/static/css/bootstrap.min.css')); ?>">
<link rel="stylesheet" href="<?php echo escapeHtml(version_url('/static/css/choices.min.css')); ?>">
<link rel="stylesheet" href="<?php echo escapeHtml(version_url('/static/css/main.css')); ?>">
<link rel="stylesheet" href="<?php echo escapeHtml(version_url('/static/css/localization.css')); ?>">
<link rel="stylesheet" href="<?php echo escapeHtml(version_url('/static/css/remote.css')); ?>">
<link rel="stylesheet" href="<?php echo escapeHtml(version_url('/static/css/Control.FullScreen.css')); ?>">
<?php if (isset($_SESSION['admin']) && !$is_public_share) {?>
<link rel="stylesheet" href="<?php echo escapeHtml(version_url('/static/css/admin.css')); ?>">
<script src="<?php echo version_url('/static/js/admin.js'); ?>"></script>
<?php } ?>
<script src="<?php echo version_url('/static/js/jquery.min.js'); ?>"></script>
<script src="<?php echo version_url('/static/js/js.cookie.min.js'); ?>"></script>
<script src="<?php echo version_url('/static/js/jquery-ui.min.js'); ?>"></script>
<script src="<?php echo version_url('/static/js/jquery-ui.touch-punch.min.js'); ?>"></script>
<script src="<?php echo version_url('/static/js/jquery.peity.min.js'); ?>"></script>
<script src="<?php echo version_url('/static/js/choices.min.js'); ?>"></script>
<link rel="stylesheet" href="<?php echo escapeHtml(version_url('/static/css/leaflet.css')); ?>">
<script src="<?php echo version_url('/static/js/leaflet.js'); ?>"></script>
<script src="<?php echo version_url('/static/js/leaflet.hotline.min.js'); ?>"></script>
<script src="<?php echo version_url('/static/js/coords.js'); ?>"></script>
<script src="<?php echo version_url('/static/js/nosleep.js'); ?>"></script>
<script src="<?php echo version_url('/static/js/head.js'); ?>"></script>
<script src="<?php echo version_url('/static/js/helpers.js'); ?>"></script>
<?php if (!$is_public_share && isset($_SESSION['torque_user']) && empty($mcp_page_body_overlays)) {
    require __DIR__ . '/templates/loading_overlays.php';
} ?>
<?php if (!empty($settings_unified_page)): ?>
<link rel="stylesheet" href="<?php echo escapeHtml(version_url('/static/css/mcp.css')); ?>">
<link rel="stylesheet" href="<?php echo escapeHtml(version_url('/static/css/settings.css')); ?>">
<?php endif; ?>
</head>
