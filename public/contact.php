<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

start_session();
no_store();

$pageKey = 'contact';
$values = ['name' => '', 'email' => '', 'message' => ''];
$errors = [];
$formError = null;   // problem with the whole form (CSRF, rate limit, database)
$sent = isset($_GET['sent']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = Validator::cleanContact($_POST);

    if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $formError = $i18n->t('contact.errors.csrf');
    } elseif (trim((string) ($_POST['website'] ?? '')) !== '') {
        // Honeypot field was filled: almost certainly a bot. Pretend success, store nothing.
        View::redirect($i18n->url('/contact.php') . '&sent=1');
    } else {
        $errors = Validator::contact($values, $i18n);
        if ($errors !== []) {
            http_response_code(422);
        } elseif (!$db->available()) {
            http_response_code(503);
            $formError = $i18n->t('contact.errors.unavailable');
        } else {
            // At most 3 stored messages per visitor address in 10 minutes.
            $limiter = new RateLimiter($db->pdo(), 3, 600, 'contact', app_secret());
            if (!$limiter->attempt(client_ip())) {
                http_response_code(429);
                $formError = $i18n->t('contact.errors.rate');
            } else {
                (new MessageRepository($db->pdo()))
                    ->save($values['name'], $values['email'], $values['message'], $i18n->lang());
                Csrf::rotate();
                // Post/Redirect/Get: reloading the page does not send the message twice.
                View::redirect($i18n->url('/contact.php') . '&sent=1');
            }
        }
    }
}

/**
 * Attributes that connect a field with its hint and error message, so screen
 * readers read both (review R6).
 */
$fieldAttrs = static function (string $field, array $hintIds = []) use ($errors): string {
    $describedBy = $hintIds;
    $invalid = '';
    if (isset($errors[$field])) {
        $describedBy[] = $field . '-error';
        $invalid = ' aria-invalid="true"';
    }
    return $invalid . ($describedBy === [] ? '' : ' aria-describedby="' . implode(' ', $describedBy) . '"');
};

require APP_ROOT . '/templates/header.php';
?>
<header class="page-header reveal">
    <h1><?= View::e($i18n->t('pages.contact.title')) ?></h1>
    <p class="lead"><?= View::e($i18n->t('contact.intro')) ?></p>
</header>

<section class="section reveal" aria-labelledby="profiles-title">
    <h2 id="profiles-title"><?= View::e($i18n->t('contact.links_title')) ?></h2>
    <ul class="cards cards-2">
        <li class="card">
            <h3><a class="card-link" href="<?= View::e($site['profiles']['github']) ?>" rel="me noopener">GitHub <span aria-hidden="true">↗</span></a></h3>
            <p><?= View::e($i18n->t('contact.github_text')) ?> · <?= View::e(preg_replace('#^https://#', '', $site['profiles']['github'])) ?></p>
        </li>
        <li class="card">
            <h3><a class="card-link" href="<?= View::e($site['profiles']['linkedin']) ?>" rel="me noopener">LinkedIn <span aria-hidden="true">↗</span></a></h3>
            <p><?= View::e($i18n->t('contact.linkedin_text')) ?></p>
        </li>
    </ul>
</section>

<section class="section reveal" aria-labelledby="form-title">
    <h2 id="form-title"><?= View::e($i18n->t('contact.form_title')) ?></h2>

<?php if ($sent): ?>
    <p class="notice notice-success" role="status"><?= View::e($i18n->t('contact.success')) ?></p>
<?php endif; ?>
<?php if ($formError !== null): ?>
    <p class="notice notice-error" role="alert"><?= View::e($formError) ?></p>
<?php elseif ($errors !== []): ?>
    <div class="notice notice-error" role="alert">
        <p><?= View::e($i18n->t('contact.error_summary')) ?></p>
        <ul>
<?php foreach ($errors as $field => $message): ?>
            <li><a href="#<?= View::e($field) ?>"><?= View::e($message) ?></a></li>
<?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

    <form class="form" method="post" action="<?= View::e($i18n->url('/contact.php')) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= View::e(Csrf::token()) ?>">

        <div class="field">
            <label for="name"><?= View::e($i18n->t('contact.name')) ?> <span class="req">(<?= View::e($i18n->t('contact.required')) ?>)</span></label>
            <input id="name" name="name" type="text" autocomplete="name" required
                   minlength="<?= Validator::NAME_MIN ?>" maxlength="<?= Validator::NAME_MAX ?>"
                   value="<?= View::e($values['name']) ?>"<?= $fieldAttrs('name') ?>>
<?php if (isset($errors['name'])): ?>
            <p class="field-error" id="name-error"><?= View::e($errors['name']) ?></p>
<?php endif; ?>
        </div>

        <div class="field">
            <label for="email"><?= View::e($i18n->t('contact.email')) ?> <span class="req">(<?= View::e($i18n->t('contact.required')) ?>)</span></label>
            <p class="field-hint" id="email-hint"><?= View::e($i18n->t('contact.email_hint')) ?></p>
            <input id="email" name="email" type="email" autocomplete="email" required
                   maxlength="<?= Validator::EMAIL_MAX ?>"
                   value="<?= View::e($values['email']) ?>"<?= $fieldAttrs('email', ['email-hint']) ?>>
<?php if (isset($errors['email'])): ?>
            <p class="field-error" id="email-error"><?= View::e($errors['email']) ?></p>
<?php endif; ?>
        </div>

        <div class="field">
            <label for="message"><?= View::e($i18n->t('contact.message')) ?> <span class="req">(<?= View::e($i18n->t('contact.required')) ?>)</span></label>
            <textarea id="message" name="message" rows="6" required
                      minlength="<?= Validator::MESSAGE_MIN ?>" maxlength="<?= Validator::MESSAGE_MAX ?>"<?= $fieldAttrs('message') ?>><?= View::e($values['message']) ?></textarea>
<?php if (isset($errors['message'])): ?>
            <p class="field-error" id="message-error"><?= View::e($errors['message']) ?></p>
<?php endif; ?>
        </div>

        <div class="hp" aria-hidden="true">
            <label for="website"><?= View::e($i18n->t('contact.website')) ?></label>
            <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>

        <p class="form-note">
            <?= View::e($i18n->t('contact.privacy_note')) ?>
            <a href="<?= View::e($i18n->url('/privacy.php')) ?>"><?= View::e($i18n->t('contact.privacy_link')) ?></a>
        </p>

        <p><button class="button" type="submit"><?= View::e($i18n->t('contact.send')) ?></button></p>
    </form>
</section>
<?php require APP_ROOT . '/templates/footer.php';
