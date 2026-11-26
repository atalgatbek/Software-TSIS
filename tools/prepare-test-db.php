<?php
/*
 * Creates a fresh SQLite database and configuration for the automated tests:
 *   .data/test.sqlite        tables + two test accounts (or MySQL, see TEST_MYSQL_DSN)
 *   .data/test-config.php    points the site to that database
 *   .data/broken-config.php  (--broken-only) a database that cannot be opened,
 *                            used to test graceful failure (NFR-08)
 * The test accounts exist only in this local file, never on the real server.
 */
declare(strict_types=1);

const OWNER = ['test-owner', 'owner-password-123'];
const REVIEWER = ['test-reviewer', 'reviewer-password-123'];

$dataDir = dirname(__DIR__) . '/.data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0700, true);
}
$config = static fn (string $dsn): string => "<?php\nreturn ['db' => ['dsn' => " . var_export($dsn, true)
    . ", 'user' => null, 'password' => null], 'setup_token' => '', 'debug' => false];\n";

// --broken-only: used by the second test server, does not touch the real test DB.
if (in_array('--broken-only', $argv, true)) {
    file_put_contents($dataDir . '/broken-config.php', $config('sqlite:' . $dataDir . '/missing-dir/none.sqlite'));
    echo "Broken config ready\n";
    exit(0);
}

// Optional: run the same tests on MySQL/MariaDB (like InfinityFree) when
// TEST_MYSQL_DSN is set, e.g. mysql:host=127.0.0.1;dbname=sitetest;charset=utf8mb4
$mysqlDsn = getenv('TEST_MYSQL_DSN') ?: '';
if ($mysqlDsn !== '') {
    $user = getenv('TEST_MYSQL_USER') ?: null;
    $password = getenv('TEST_MYSQL_PASSWORD') ?: null;
    $pdo = new PDO($mysqlDsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('DROP TABLE IF EXISTS users, login_attempts, messages');
    $schemaFile = 'schema.mysql.sql';
    $configDsn = $mysqlDsn;
} else {
    $dbFile = $dataDir . '/test.sqlite';
    if (is_file($dbFile)) {
        unlink($dbFile);
    }
    [$user, $password] = [null, null];
    $pdo = new PDO('sqlite:' . $dbFile, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $schemaFile = 'schema.sqlite.sql';
    $configDsn = 'sqlite:' . $dbFile;
}
$schema = preg_replace('/^--.*$/m', '', (string) file_get_contents(dirname(__DIR__) . '/public/app/sql/' . $schemaFile));
foreach (explode(';', (string) $schema) as $statement) {
    if (trim($statement) !== '') {
        $pdo->exec($statement);
    }
}
$insert = $pdo->prepare('INSERT INTO users (username, password_hash, role, created_at) VALUES (?, ?, ?, ?)');
$insert->execute([OWNER[0], password_hash(OWNER[1], PASSWORD_DEFAULT), 'owner', time()]);
$insert->execute([REVIEWER[0], password_hash(REVIEWER[1], PASSWORD_DEFAULT), 'reviewer', time()]);

file_put_contents($dataDir . '/test-config.php', "<?php\nreturn ['db' => ['dsn' => " . var_export($configDsn, true)
    . ", 'user' => " . var_export($user, true) . ", 'password' => " . var_export($password, true)
    . "], 'app_secret' => 'test-secret-not-used-in-production', 'setup_token' => '', 'debug' => false];\n");
echo "Test database ready: $configDsn\n";
