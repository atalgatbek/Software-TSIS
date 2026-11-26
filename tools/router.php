<?php
/*
 * Router for PHP's built-in server (local preview and automated tests).
 * It imitates the Apache rules from public/.htaccess:
 *   - /app/ and source-only files are forbidden (403),
 *   - unknown paths show /404.php,
 *   - "/private/" serves private/index.php.
 *
 * Usage: php -S 127.0.0.1:8080 -t public tools/router.php
 */
declare(strict_types=1);

$docRoot = realpath(__DIR__ . '/../public');
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

if (preg_match('#^/app(/|$)#', $path) || preg_match('#(\.(sql|md|log|bak|ini|sh)|\.example\.php|/config\.php|/\.htaccess)$#', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

$file = realpath($docRoot . $path);
if ($file !== false && is_dir($file)) {
    $file = realpath($file . '/index.php');
}

if ($file === false || !str_starts_with($file, $docRoot)) {
    $_SERVER['SCRIPT_NAME'] = '/404.php';
    require $docRoot . '/404.php';
    return true;
}

if (str_ends_with($file, '.php')) {
    $_SERVER['SCRIPT_NAME'] = substr($file, strlen($docRoot));
    $_SERVER['SCRIPT_FILENAME'] = $file;
    chdir(dirname($file));
    require $file;
    return true;
}

// Static file (CSS, JS, SVG): let the built-in server send it.
return false;
