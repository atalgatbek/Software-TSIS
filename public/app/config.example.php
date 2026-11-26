<?php
/*
 * Example configuration. Copy to config.php (git-ignored) on the server and
 * fill in the values from the InfinityFree control panel -> MySQL Databases.
 *
 * Without config.php the site still works: public pages are shown, while the
 * contact form and login display a friendly "temporarily unavailable" message.
 */
declare(strict_types=1);
defined('APP_ROOT') || exit;

return [
    'db' => [
        // InfinityFree example: 'mysql:host=sqlXXX.infinityfree.com;dbname=if0_12345678_site;charset=utf8mb4'
        'dsn' => '',
        'user' => '',
        'password' => '',
    ],
    // Long random string (32+ characters). Used to hash usernames and IP addresses
    // in the rate-limit table so they cannot be recovered. Never change it often.
    'app_secret' => '',
    // Long random string. Needed once to open setup.php and create the accounts.
    // After setup, set it back to '' (empty) so setup.php is disabled.
    'setup_token' => '',
    // Never true on the public server: shows PHP errors to visitors.
    'debug' => false,
];
