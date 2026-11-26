<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$pageKey = 'plans';
require APP_ROOT . '/templates/header.php';
?>
<header class="page-header reveal">
    <h1><?= View::e($i18n->t('pages.plans.title')) ?></h1>
    <p class="lead"><?= View::e($i18n->t('plans.intro')) ?></p>
</header>

<section class="section reveal" aria-label="<?= View::e($i18n->t('pages.plans.title')) ?>">
    <ol class="steps">
<?php foreach ($i18n->list('plans.items') as $item): ?>
        <li class="step">
            <h2><?= View::e($item['title']) ?></h2>
            <p><?= View::e($item['text']) ?></p>
        </li>
<?php endforeach; ?>
    </ol>
</section>
<?php require APP_ROOT . '/templates/footer.php';
