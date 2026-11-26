<?php
/*
 * Creates a fresh SQLite database and configuration for the automated tests:
 *   .data/test.sqlite        tables + two test accounts
 *   .data/test-config.php    points the site to that database
 *   .data/broken-config.php  points to a database that does not exist
 *                            (used to test graceful failure, NFR-08)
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

$dbFile = $dataDir . '/test.sqlite';
if (is_file($dbFile)) {
    unlink($dbFile);
}

$pdo = new PDO('sqlite:' . $dbFile, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$schema = preg_replace('/^--.*$/m', '', (string) file_get_contents(dirname(__DIR__) . '/public/app/sql/schema.sqlite.sql'));
foreach (explode(';', (string) $schema) as $statement) {
    if (trim($statement) !== '') {
        $pdo->exec($statement);
    }
}
$insert = $pdo->prepare('INSERT INTO users (username, password_hash, role, created_at) VALUES (?, ?, ?, ?)');
$insert->execute([OWNER[0], password_hash(OWNER[1], PASSWORD_DEFAULT), 'owner', time()]);
$insert->execute([REVIEWER[0], password_hash(REVIEWER[1], PASSWORD_DEFAULT), 'reviewer', time()]);

file_put_contents($dataDir . '/test-config.php', $config('sqlite:' . $dbFile));
echo "Test database ready: $dbFile\n";
