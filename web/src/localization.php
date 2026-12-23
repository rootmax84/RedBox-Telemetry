<?php
/** First-paint catalog for HTML pages; the user's language cookie takes precedence. */
require_once __DIR__ . '/../translations.php';

$l10n_page_locale = $_COOKIE['lang'] ?? null;
if (!is_string($l10n_page_locale) || !isset($translations[$l10n_page_locale])) {
    $l10n_page_locale = strtolower(substr((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'en'), 0, 2));
}
if (!isset($translations[$l10n_page_locale])) {
    $l10n_page_locale = 'en';
}
$l10n_page_catalog = array_replace($translations['en'], $translations[$l10n_page_locale]);

/** Plain captions, option labels and input placeholders (safe in HTML attributes, too). */
function l10n_text(string $key): string
{
    global $l10n_page_catalog;
    $value = $l10n_page_catalog[$key] ?? '';
    return escapeHtml(is_string($value) ? $value : '');
}
