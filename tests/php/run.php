<?php
/*
 * Unit tests for the PHP code. No framework needed: run with
 *   php tests/php/run.php
 * Each test has an ID that is used in the traceability table (docs/06-testing.md).
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 2) . '/public/app');
foreach (['I18n', 'Db', 'Csrf', 'Auth', 'RateLimiter', 'Validator', 'MessageRepository', 'View'] as $class) {
    require APP_ROOT . "/lib/$class.php";
}

// A real PHP session for the Auth tests. It must start before any output.
ini_set('session.save_path', sys_get_temp_dir());
ini_set('session.use_cookies', '0');
ini_set('error_log', '/dev/null'); // expected "DB connection failed" logs in U-18
session_start();

$results = ['pass' => 0, 'fail' => 0];

function test(string $id, string $name, callable $body): void
{
    global $results;
    try {
        $body();
        $results['pass']++;
        echo "  ✔ $id $name\n";
    } catch (Throwable $e) {
        $results['fail']++;
        echo "  ✘ $id $name\n      " . $e->getMessage() . "\n";
    }
}

function check(bool $condition, string $message = 'assertion failed'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(trim($message . ' expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)));
    }
}

function memoryDb(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $schema = preg_replace('/^--.*$/m', '', (string) file_get_contents(APP_ROOT . '/sql/schema.sqlite.sql'));
    foreach (explode(';', (string) $schema) as $sql) {
        if (trim($sql) !== '') {
            $pdo->exec($sql);
        }
    }
    return $pdo;
}

$lang = [];
foreach (I18n::SUPPORTED as $code) {
    $lang[$code] = require APP_ROOT . "/lang/$code.php";
}
$flat = array_map(static fn (array $data): array => I18n::flatten($data), $lang);

echo "Translations\n";

test('U-01', 'kk, ru and en files have exactly the same keys (AC-07.4)', function () use ($flat): void {
    foreach (['kk', 'ru'] as $code) {
        $missing = array_diff(array_keys($flat['en']), array_keys($flat[$code]));
        $extra = array_diff(array_keys($flat[$code]), array_keys($flat['en']));
        check($missing === [] && $extra === [], "$code missing: " . implode(', ', $missing) . ' extra: ' . implode(', ', $extra));
    }
});

test('U-02', 'no empty translations (AC-07.4)', function () use ($flat): void {
    foreach ($flat as $code => $strings) {
        foreach ($strings as $key => $value) {
            check(is_string($value) && trim($value) !== '', "$code.$key is empty");
        }
    }
});

test('U-03', 'Kazakh texts are really Kazakh (contain ә ғ қ ң ө ұ ү і) and UTF-8 (NFR-09)', function () use ($flat): void {
    $all = implode(' ', $flat['kk']);
    check(mb_check_encoding($all, 'UTF-8'), 'kk.php is not valid UTF-8');
    foreach (['ә', 'ғ', 'қ', 'ң', 'ө', 'ұ', 'ү', 'і'] as $letter) {
        check(mb_strpos($all, $letter) !== false, "letter $letter not found");
    }
});

test('U-04', 'Russian and Kazakh texts are translated (not copied from English)', function () use ($flat): void {
    $ignored = ['meta.site_name', 'projects.project_title', 'projects.stack'];
    foreach (['kk', 'ru'] as $code) {
        $same = [];
        foreach ($flat['en'] as $key => $value) {
            $isPeriod = str_ends_with($key, '.period') && preg_match('/^[0-9 –]+$/u', $value);
            if (!in_array($key, $ignored, true) && !$isPeriod && $flat[$code][$key] === $value) {
                $same[] = $key;
            }
        }
        check($same === [], "$code has untranslated keys: " . implode(', ', $same));
    }
});

test('U-05', 'no placeholder or fabricated-looking text (lorem ipsum, TODO, GPA, grades)', function () use ($flat): void {
    foreach ($flat as $code => $strings) {
        foreach ($strings as $key => $value) {
            check(!preg_match('/lorem ipsum|\bTODO\b|\bGPA\b|\bTBD\b/i', $value), "$code.$key contains placeholder");
        }
    }
});

test('U-06', 'lists have the same number of items in every language', function () use ($lang): void {
    foreach (['home.timeline', 'education.schools', 'education.subjects', 'projects.features', 'interests.milestones', 'plans.items', 'privacy.sections'] as $key) {
        $counts = [];
        foreach (I18n::SUPPORTED as $code) {
            $counts[$code] = count((new I18n($code, APP_ROOT . '/lang'))->list($key));
        }
        check(count(array_unique($counts)) === 1, "$key counts differ: " . json_encode($counts));
    }
});

echo "I18n\n";

test('U-07', 'language resolution order: query > cookie > Accept-Language > en (FR-09)', function (): void {
    same('ru', I18n::resolve('ru', 'kk', 'en'));
    same('kk', I18n::resolve(null, 'kk', 'ru'));
    same('kk', I18n::resolve('xx', 'kk', 'ru'), 'invalid query must be ignored');
    same('ru', I18n::resolve(null, null, 'ru-RU,ru;q=0.9,en;q=0.8'));
    same('kk', I18n::resolve(null, null, 'de-DE,kk;q=0.7,en;q=0.5'));
    same('en', I18n::resolve(null, null, 'de-DE,fr;q=0.8'));
    same('en', I18n::resolve(null, null, null));
    same('en', I18n::resolve('<script>', '../../etc', ''), 'only allow-listed codes');
});

test('U-08', 't(), placeholders, fallback and url()', function (): void {
    $i18n = new I18n('ru', APP_ROOT . '/lang');
    same('Главная', $i18n->t('nav.home'));
    same('Имя должно содержать от 2 до 80 символов.', $i18n->t('contact.errors.name_length', ['min' => 2, 'max' => 80]));
    same('missing.key', $i18n->t('missing.key'));
    same('/education.php?lang=ru', $i18n->url('/education.php'));
    same('/?lang=kk', $i18n->url('/', 'kk'));
    same('/contact.php?sent=1&lang=en', $i18n->url('/contact.php?sent=1', 'en'));
    same('en', (new I18n('de', APP_ROOT . '/lang'))->lang(), 'unknown language falls back to en');
});

echo "Validation and escaping\n";

test('U-09', 'contact validation: empty, too short, invalid email (AC-05.1)', function (): void {
    $i18n = new I18n('en', APP_ROOT . '/lang');
    $errors = Validator::contact(Validator::cleanContact([]), $i18n);
    same(['name', 'email', 'message'], array_keys($errors));
    same('Please enter your name.', $errors['name']);

    $errors = Validator::contact(Validator::cleanContact(['name' => 'A', 'email' => 'not-an-email', 'message' => 'short']), $i18n);
    same(['name', 'email', 'message'], array_keys($errors));
    check(str_contains($errors['email'], 'valid email'));
});

test('U-10', 'contact validation: valid input passes, control characters are removed', function (): void {
    $i18n = new I18n('kk', APP_ROOT . '/lang');
    $clean = Validator::cleanContact([
        'name' => "  Әлия\x00 ",
        'email' => 'aliya@example.kz',
        'message' => "Сәлем!\r\nСайтыңыз ұнады.\x07",
    ]);
    same('Әлия', $clean['name']);
    same("Сәлем!\nСайтыңыз ұнады.", $clean['message']);
    same([], Validator::contact($clean, $i18n));
});

test('U-11', 'contact validation: length limits (2000 chars max)', function (): void {
    $i18n = new I18n('en', APP_ROOT . '/lang');
    $data = ['name' => 'Test', 'email' => 'a@b.co', 'message' => str_repeat('я', 2001)];
    check(isset(Validator::contact($data, $i18n)['message']));
    $data['message'] = str_repeat('я', 2000);
    same([], Validator::contact($data, $i18n));
    $data['name'] = str_repeat('n', 81);
    check(isset(Validator::contact($data, $i18n)['name']));
});

test('U-12', 'View::e escapes HTML (XSS protection, NFR-05)', function (): void {
    same('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', View::e('<script>alert("x")</script>'));
    // ENT_HTML5 encodes the single quote as &apos; (safe inside attributes).
    same('&apos; onmouseover=&apos;', View::e("' onmouseover='"));
});

echo "Database classes (SQLite in memory)\n";

test('U-13', 'rate limiter allows 5 attempts, blocks the 6th, forgets after 15 minutes (AC-09.3)', function (): void {
    $limiter = new RateLimiter(memoryDb(), 5, 900, 'login', 'secret');
    $now = 1_800_000_000;
    for ($i = 1; $i <= 5; $i++) {
        check($limiter->attempt('user|1.2.3.4', $now), "attempt $i must be allowed");
    }
    check(!$limiter->attempt('user|1.2.3.4', $now), 'attempt 6 must be blocked');
    check($limiter->attempt('other|1.2.3.4', $now), 'other keys are not affected');
    check($limiter->attempt('user|1.2.3.4', $now + 901), 'window must expire after 15 minutes');
});

test('U-14', 'rate limiter stores keyed hashes only, not usernames or IPs (privacy, review R4)', function (): void {
    $pdo = memoryDb();
    (new RateLimiter($pdo, 5, 900, 'login', 'secret-a'))->attempt('alice|10.0.0.1');
    (new RateLimiter($pdo, 5, 900, 'login', 'secret-b'))->attempt('alice|10.0.0.1');
    $rows = $pdo->query('SELECT key_hash FROM login_attempts')->fetchAll(PDO::FETCH_COLUMN);
    same(64, strlen($rows[0]));
    check(!str_contains($rows[0], 'alice'));
    check($rows[0] !== $rows[1], 'the secret must change the hash (HMAC), so hashes cannot be brute-forced without it');
});

test('U-21', 'rate limiter records BEFORE counting, so parallel requests cannot all pass (review R2)', function (): void {
    $pdo = memoryDb();
    $limiter = new RateLimiter($pdo, 5, 900, 'login', 's');
    $allowed = 0;
    for ($i = 0; $i < 30; $i++) {
        $allowed += $limiter->attempt('target|1.1.1.1', 1_800_000_000) ? 1 : 0;
    }
    same(5, $allowed);
    same(30, (int) $pdo->query('SELECT COUNT(*) FROM login_attempts')->fetchColumn(), 'blocked attempts are recorded too');
});

test('U-22', 'IPv6 addresses are grouped by /64, IPv4 kept, junk rejected (review R3)', function (): void {
    same('2001:db8:1:2::/64', RateLimiter::normalizeIp('2001:db8:1:2:aaaa:bbbb:cccc:dddd'));
    same('2001:db8:1:2::/64', RateLimiter::normalizeIp('2001:db8:1:2::1'));
    same('203.0.113.7', RateLimiter::normalizeIp('203.0.113.7'));
    same('unknown', RateLimiter::normalizeIp('not-an-ip'));
    same('unknown', RateLimiter::normalizeIp(''));
});

test('U-23', 'usernames: only lower-case ASCII, so MySQL accent-insensitive matching cannot be abused (review R1)', function (): void {
    check(Auth::validUsername('test-owner'));
    check(Auth::validUsername('abilkhaiyr.t_2024'));
    foreach (['révièwer', 'Reviewer', 'ab', 'reviewer ', 'a b c', str_repeat('a', 41), "owner\0"] as $bad) {
        check(!Auth::validUsername($bad), 'must reject ' . json_encode($bad));
    }
    try {
        Auth::createUser(memoryDb(), 'Ówner', 'password-12345', 'owner');
    } catch (InvalidArgumentException) {
        return;
    }
    throw new RuntimeException('createUser accepted a non-ASCII username');
});

test('U-24', 'session expires after 30 minutes without activity (NFR-05, review R11)', function (): void {
    $now = 1_800_000_000;
    $_SESSION = ['user' => ['id' => 1, 'username' => 'test-owner', 'role' => 'owner'], 'last_seen' => $now - 1799];
    same('test-owner', Auth::user($now)['username'] ?? null, 'still active after 29:59');
    same($now, $_SESSION['last_seen'], 'activity refreshes the timer');
    $_SESSION['last_seen'] = $now - 1801;
    same(null, Auth::user($now), 'must be logged out after 30:01');
    same(PHP_SESSION_NONE, session_status(), 'session destroyed');
});

test('U-15', 'passwords are stored as hashes and verified (NFR-05)', function (): void {
    $pdo = memoryDb();
    Auth::createUser($pdo, 'owner', 'correct horse battery', 'owner');
    $hash = $pdo->query("SELECT password_hash FROM users WHERE username = 'owner'")->fetchColumn();
    check($hash !== 'correct horse battery', 'plain text password stored');
    check(password_verify('correct horse battery', $hash));
    check(!password_verify('wrong', $hash));
    same(1, Auth::countUsers($pdo));
});

test('U-16', 'unknown role is rejected', function (): void {
    try {
        Auth::createUser(memoryDb(), 'x', 'password-12345', 'admin');
    } catch (InvalidArgumentException) {
        return;
    }
    throw new RuntimeException('no exception');
});

test('U-17', 'messages: save, newest first, delete, 12-month retention (NFR-04)', function (): void {
    $repo = new MessageRepository(memoryDb());
    $now = 1_800_000_000;
    $repo->save('Old', 'old@example.com', 'Old message text', 'en', $now - 400 * 86400);
    $repo->save('New', 'new@example.com', 'New message text', 'ru', $now);
    $latest = $repo->latest(50, $now);
    same(1, count($latest), 'message older than 365 days must be deleted');
    same('New', $latest[0]['name']);
    $repo->delete((int) $latest[0]['id']);
    same(0, $repo->count());
});

test('U-25', 'old messages are deleted when the owner reads them, even without new messages (review R4)', function (): void {
    $pdo = memoryDb();
    $pdo->prepare('INSERT INTO messages (name, email, body, lang, created_at) VALUES (?, ?, ?, ?, ?)')
        ->execute(['Old', 'old@example.com', 'Old message text', 'en', 1_800_000_000 - 366 * 86400]);
    $repo = new MessageRepository($pdo);
    same([], $repo->latest(50, 1_800_000_000));
    same(0, $repo->count());
});

test('U-18', 'Db reports unavailable instead of crashing (NFR-08)', function (): void {
    $db = new Db(['dsn' => 'sqlite:/nonexistent-dir/x.sqlite']);
    check($db->available() === false);
    check((new Db(null))->available() === false);
    check((new Db(['dsn' => 'sqlite::memory:']))->available() === true);
});

echo "Repository hygiene\n";

test('U-19', 'secrets and private content are git-ignored (risk R2)', function (): void {
    $ignore = (string) file_get_contents(dirname(__DIR__, 2) . '/.gitignore');
    check(str_contains($ignore, 'public/app/config.php'));
    check(str_contains($ignore, 'public/app/private-content.php'));
});

test('U-20', 'app/ folder is denied by .htaccess', function (): void {
    $htaccess = (string) file_get_contents(APP_ROOT . '/.htaccess');
    check(str_contains($htaccess, 'Require all denied'));
});

echo "\n{$results['pass']} passed, {$results['fail']} failed\n";
exit($results['fail'] > 0 ? 1 : 0);
