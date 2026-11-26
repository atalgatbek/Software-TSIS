<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$pageKey = 'privacy';
require APP_ROOT . '/templates/header.php';
?>
<header class="page-header reveal">
    <h1><?= View::e($i18n->t('pages.privacy.title')) ?></h1>
    <p class="lead"><?= View::e($i18n->t('privacy.intro')) ?></p>
</header>

<div class="prose reveal">
<?php foreach ($i18n->list('privacy.sections') as $section): ?>
    <section>
        <h2><?= View::e($section['title']) ?></h2>
        <p><?= View::e($section['text']) ?></p>
    </section>
<?php endforeach; ?>
</div>
<?php require APP_ROOT . '/templates/footer.php';
