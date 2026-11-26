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

test('U-13', 'rate limiter blocks after the limit and forgets old attempts (AC-09.3)', function (): void {
    $limiter = new RateLimiter(memoryDb(), 5, 900, 'login');
    $now = 1_800_000_000;
    for ($i = 0; $i < 4; $i++) {
        $limiter->hit('user|1.2.3.4', $now);
    }
    check(!$limiter->tooManyAttempts('user|1.2.3.4', $now), '4 attempts must be allowed');
    $limiter->hit('user|1.2.3.4', $now);
    check($limiter->tooManyAttempts('user|1.2.3.4', $now), '5 attempts must block');
    check(!$limiter->tooManyAttempts('other|1.2.3.4', $now), 'other keys are not affected');
    check(!$limiter->tooManyAttempts('user|1.2.3.4', $now + 901), 'window must expire after 15 minutes');
});

test('U-14', 'rate limiter stores only hashes, not usernames or IPs (privacy)', function (): void {
    $pdo = memoryDb();
    (new RateLimiter($pdo, 5, 900, 'login'))->hit('alice|10.0.0.1');
    $row = $pdo->query('SELECT key_hash FROM login_attempts')->fetch();
    same(64, strlen($row['key_hash']));
    check(!str_contains($row['key_hash'], 'alice'));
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
    $latest = $repo->latest();
    same(1, count($latest), 'message older than 365 days must be deleted');
    same('New', $latest[0]['name']);
    $repo->delete((int) $latest[0]['id']);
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
