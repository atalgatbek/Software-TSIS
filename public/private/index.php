<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

start_session();
no_store();
header('X-Robots-Tag: noindex, nofollow');

// Real access control on the server (FR-11): no session -> no content.
$user = Auth::user();
if ($user === null) {
    View::redirect($i18n->url('/login.php'));
}
$isOwner = $user['role'] === 'owner';
$pageKey = 'private';
$notice = null;

// Owner can delete a visitor message (privacy: deletion on request).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isOwner && Csrf::verify($_POST['csrf_token'] ?? null) && $db->available()
        && ($_POST['action'] ?? '') === 'delete' && ctype_digit((string) ($_POST['id'] ?? ''))) {
        (new MessageRepository($db->pdo()))->delete((int) $_POST['id']);
        View::redirect($i18n->url('/private/') . '&deleted=1#messages');
    }
    // Not allowed (reviewer, bad token or bad id): ignore and show the page again.
    View::redirect($i18n->url('/private/'));
}
if (isset($_GET['deleted']) && $isOwner) {
    $notice = $i18n->t('private.deleted');
}

// Private texts are stored outside Git (design decision D4).
$contentFile = APP_ROOT . '/private-content.php';
$contentMissing = !is_file($contentFile);
$content = require($contentMissing ? APP_ROOT . '/private-content.example.php' : $contentFile);

/** Text for the current language, falling back to English. */
$pick = static function (array $section) use ($i18n): array {
    return $section[$i18n->lang()] ?? $section['en'] ?? [];
};

$messages = [];
$messagesUnavailable = false;
if ($isOwner) {
    if ($db->available()) {
        $messages = (new MessageRepository($db->pdo()))->latest(50);
    } else {
        $messagesUnavailable = true;
    }
}

$contentSections = ['cv', 'notes', 'contacts', 'drafts'];
$sections = $isOwner ? [...$contentSections, 'messages'] : $contentSections;

require APP_ROOT . '/templates/header.php';
?>
<header class="page-header private-header">
    <h1><?= View::e($i18n->t('pages.private.title')) ?></h1>
    <p class="lead"><?= View::e($i18n->t('private.logged_in_as', [
        'name' => $user['username'],
        'role' => $i18n->t('private.role_' . $user['role']),
    ])) ?></p>
    <form method="post" action="<?= View::e($i18n->url('/logout.php')) ?>">
        <input type="hidden" name="csrf_token" value="<?= View::e(Csrf::token()) ?>">
        <button class="button button-secondary" type="submit"><?= View::e($i18n->t('private.logout')) ?></button>
    </form>
</header>

<?php if ($contentMissing): ?>
<p class="notice notice-error" role="status"><?= View::e($i18n->t('private.missing_content')) ?></p>
<?php endif; ?>
<?php if ($notice !== null): ?>
<p class="notice notice-success" role="status"><?= View::e($notice) ?></p>
<?php endif; ?>

<nav class="section-nav" aria-label="<?= View::e($i18n->t('private.sections_label')) ?>">
    <ul>
<?php foreach ($sections as $section): ?>
        <li><a href="#<?= View::e($section) ?>"><?= View::e($i18n->t("private.$section")) ?></a></li>
<?php endforeach; ?>
    </ul>
</nav>

<?php foreach ($contentSections as $section): ?>
<section class="section panel" id="<?= View::e($section) ?>" aria-labelledby="<?= View::e($section) ?>-title">
    <h2 id="<?= View::e($section) ?>-title"><?= View::e($i18n->t("private.$section")) ?></h2>
<?php foreach ($pick($content[$section] ?? []) as $block): ?>
<?php if (!empty($block['heading'])): ?>
    <h3><?= View::e($block['heading']) ?></h3>
<?php endif; ?>
<?php if (!empty($block['text'])): ?>
    <p><?= View::e($block['text']) ?></p>
<?php endif; ?>
<?php if (!empty($block['items']) && is_array($block['items'])): ?>
    <ul>
<?php foreach ($block['items'] as $item): ?>
        <li><?= View::e($item) ?></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php endforeach; ?>
</section>
<?php endforeach; ?>

<?php if ($isOwner): ?>
<section class="section panel" id="messages" aria-labelledby="messages-title">
    <h2 id="messages-title"><?= View::e($i18n->t('private.messages')) ?></h2>
<?php if ($messagesUnavailable): ?>
    <p class="notice notice-error" role="status"><?= View::e($i18n->t('login.error_unavailable')) ?></p>
<?php elseif ($messages === []): ?>
    <p><?= View::e($i18n->t('private.no_messages')) ?></p>
<?php else: ?>
    <ol class="messages">
<?php foreach ($messages as $message): ?>
        <li class="message">
            <p class="message-meta"><?= View::e($i18n->t('private.message_from', [
                'name' => $message['name'],
                'email' => $message['email'],
                'date' => gmdate('Y-m-d H:i', (int) $message['created_at']) . ' UTC',
                'lang' => $message['lang'],
            ])) ?></p>
            <p class="message-body"><?= nl2br(View::e($message['body'])) ?></p>
            <form method="post" action="<?= View::e($i18n->url('/private/')) ?>">
                <input type="hidden" name="csrf_token" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= View::e($message['id']) ?>">
                <button class="button button-small button-secondary" type="submit"><?= View::e($i18n->t('private.delete')) ?></button>
            </form>
        </li>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
</section>
<?php endif; ?>
<?php require APP_ROOT . '/templates/footer.php';
