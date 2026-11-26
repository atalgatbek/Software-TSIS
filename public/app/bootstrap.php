<?php
declare(strict_types=1);

/*
 * Included by every page. Loads configuration, sends security headers,
 * resolves the language and prepares (lazily) the database and session.
 */

// Already loaded (e.g. setup.php shows 404.php): keep the existing state.
if (defined('APP_ROOT')) {
    return;
}
define('APP_ROOT', __DIR__);

require APP_ROOT . '/lib/I18n.php';
require APP_ROOT . '/lib/Db.php';
require APP_ROOT . '/lib/Csrf.php';
require APP_ROOT . '/lib/Auth.php';
require APP_ROOT . '/lib/RateLimiter.php';
require APP_ROOT . '/lib/Validator.php';
require APP_ROOT . '/lib/MessageRepository.php';
require APP_ROOT . '/lib/View.php';

// --- Configuration --------------------------------------------------------
// SITE_CONFIG lets the automated tests use their own SQLite configuration.
$configFile = getenv('SITE_CONFIG') ?: APP_ROOT . '/config.php';
if (!is_file($configFile)) {
    $configFile = APP_ROOT . '/config.example.php';
}
$config = require $configFile;

ini_set('display_errors', !empty($config['debug']) ? '1' : '0');
ini_set('log_errors', '1');
mb_internal_encoding('UTF-8');

// --- HTTPS detection ------------------------------------------------------
function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

/**
 * Client address used for rate limits. Only REMOTE_ADDR is used: forwarded
 * headers (X-Forwarded-For) can be faked by visitors and we do not know the
 * host's proxy addresses (review R3, suggestion rejected in part). IPv6
 * addresses are grouped by /64, because one user usually controls a whole /64.
 */
function client_ip(): string
{
    return RateLimiter::normalizeIp((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
}

/** Secret for keyed hashes (RateLimiter). Set 'app_secret' in config.php. */
function app_secret(): string
{
    return (string) ($GLOBALS['config']['app_secret'] ?? '');
}

// --- Security headers (PHP is the single source for pages; review R10) ----
header_remove('X-Powered-By');
header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; "
    . "form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()');
if (is_https()) {
    header('Strict-Transport-Security: max-age=31536000');
}

// --- Language -------------------------------------------------------------
$queryLang = isset($_GET['lang']) && is_string($_GET['lang']) ? $_GET['lang'] : null;
$lang = I18n::resolve($queryLang, $_COOKIE[I18n::COOKIE] ?? null, $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? null);
if (I18n::isSupported($queryLang) && ($_COOKIE[I18n::COOKIE] ?? null) !== $queryLang) {
    setcookie(I18n::COOKIE, $queryLang, [
        'expires' => time() + 365 * 86400,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
$i18n = new I18n($lang, APP_ROOT . '/lang');
header('Content-Language: ' . $i18n->lang());

// --- Language-independent site data (links, skills, hobbies) -------------
$site = require APP_ROOT . '/site.php';

// --- Database (connects only when a page asks for it) ---------------------
$db = new Db($config['db'] ?? null);

// --- Session --------------------------------------------------------------
/**
 * Sessions start only on pages that need them (form, login, private area),
 * or when the visitor already has a session cookie. Visitors who only read
 * the site get no session cookie (privacy by default).
 */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    // Keep server-side session data at least as long as the idle timeout (review R11).
    ini_set('session.gc_maxlifetime', (string) Auth::IDLE_TIMEOUT);
    session_name('ta_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function resume_session_if_cookie(): void
{
    if (!empty($_COOKIE['ta_session'])) {
        start_session();
    }
}

/** Pages with personal data must not be stored by browsers or proxies. */
function no_store(): void
{
    header('Cache-Control: no-store, max-age=0');
    header('Pragma: no-cache');
}

// --- Friendly error page instead of a stack trace (NFR-08) ----------------
set_exception_handler(static function (Throwable $e) use ($i18n, $site): void {
    error_log('Unhandled: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    $pageKey = 'error';
    require APP_ROOT . '/templates/header.php';
    echo '<h1>' . View::e($i18n->t('error.h1')) . '</h1><p>' . View::e($i18n->t('error.text')) . '</p>';
    echo '<p><a class="button" href="' . View::e($i18n->url('/')) . '">' . View::e($i18n->t('error.back')) . '</a></p>';
    require APP_ROOT . '/templates/footer.php';
});
