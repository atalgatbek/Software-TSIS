<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

start_session();
no_store();

$pageKey = 'login';

if (Auth::user() !== null) {
    View::redirect($i18n->url('/private/'));
}

$error = null;
$notice = isset($_GET['logged_out']) ? $i18n->t('login.logged_out') : null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mb_substr(trim((string) ($_POST['username'] ?? '')), 0, 40);
    $password = (string) ($_POST['password'] ?? '');

    if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = $i18n->t('login.error_csrf');
    } elseif (!$db->available()) {
        http_response_code(503);
        $error = $i18n->t('login.error_unavailable');
    } else {
        $pdo = $db->pdo();
        $userKey = mb_strtolower($username);
        $ipKey = $userKey . '|' . client_ip();
        // Two limits: 5 per username + IP, and a wider one per username that also
        // stops guessing spread over many IP addresses. The per-user limit is high
        // (50) so that a stranger cannot easily lock the real owner out (review R3).
        $perIp = new RateLimiter($pdo, 5, 900, 'login-ip', app_secret());
        $perUser = new RateLimiter($pdo, 50, 900, 'login-user', app_secret());

        // Record first, check second: parallel requests cannot slip through (review R2).
        $allowed = $perIp->attempt($ipKey);
        $allowed = $perUser->attempt($userKey) && $allowed;

        if (!$allowed) {
            http_response_code(429);
            $error = $i18n->t('login.error_rate');
        } elseif (Auth::validUsername($username) && (new Auth($pdo))->attempt($username, $password)) {
            // Usernames are plain ASCII only. MySQL would otherwise match "révièwer"
            // to "reviewer" and every spelling would get its own counter (review R1).
            $perIp->clear($ipKey);
            View::redirect($i18n->url('/private/'));
        } else {
            http_response_code(401);
            $error = $i18n->t('login.error_invalid');
        }
    }
}

require APP_ROOT . '/templates/header.php';
?>
<header class="page-header">
    <h1><?= View::e($i18n->t('pages.login.title')) ?></h1>
    <p class="lead"><?= View::e($i18n->t('login.intro')) ?></p>
</header>

<?php if ($notice !== null): ?>
<p class="notice notice-success" role="status"><?= View::e($notice) ?></p>
<?php endif; ?>
<?php if ($error !== null): ?>
<p class="notice notice-error" role="alert"><?= View::e($error) ?></p>
<?php endif; ?>

<form class="form form-narrow" method="post" action="<?= View::e($i18n->url('/login.php')) ?>">
    <input type="hidden" name="csrf_token" value="<?= View::e(Csrf::token()) ?>">
    <div class="field">
        <label for="username"><?= View::e($i18n->t('login.username')) ?></label>
        <input id="username" name="username" type="text" autocomplete="username" required maxlength="40"
               autocapitalize="none" spellcheck="false" value="<?= View::e($username) ?>">
    </div>
    <div class="field">
        <label for="password"><?= View::e($i18n->t('login.password')) ?></label>
        <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="200">
    </div>
    <p><button class="button" type="submit"><?= View::e($i18n->t('login.submit')) ?></button></p>
    <p class="form-note"><?= View::e($i18n->t('login.timeout')) ?></p>
</form>
<?php require APP_ROOT . '/templates/footer.php';
