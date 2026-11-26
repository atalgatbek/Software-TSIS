<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$pageKey = 'home';
require APP_ROOT . '/templates/header.php';
?>
<section class="hero reveal" aria-labelledby="hero-title">
    <p class="eyebrow"><?= View::e($i18n->t('home.role')) ?></p>
    <h1 id="hero-title"><?= View::e($i18n->t('home.greeting')) ?></h1>
    <p class="lead"><?= View::e($i18n->t('home.intro')) ?></p>
    <p class="actions">
        <a class="button" href="<?= View::e($i18n->url('/projects.php')) ?>"><?= View::e($i18n->t('home.cta_project')) ?> <span aria-hidden="true">→</span></a>
        <a class="button button-secondary" href="<?= View::e($i18n->url('/contact.php')) ?>"><?= View::e($i18n->t('home.cta_contact')) ?></a>
    </p>
</section>

<section class="section reveal" aria-labelledby="path-title">
    <h2 id="path-title"><?= View::e($i18n->t('home.path_title')) ?></h2>
    <ol class="timeline">
<?php foreach ($i18n->list('home.timeline') as $item): ?>
        <li class="timeline-item">
            <p class="timeline-period"><?= View::e($item['period']) ?></p>
            <h3 class="timeline-title"><?= View::e($item['title']) ?></h3>
            <p><?= View::e($item['text']) ?></p>
        </li>
<?php endforeach; ?>
    </ol>
</section>

<section class="section reveal" aria-labelledby="explore-title">
    <h2 id="explore-title"><?= View::e($i18n->t('home.explore_title')) ?></h2>
    <ul class="cards">
<?php foreach (['education' => '/education.php', 'projects' => '/projects.php', 'interests' => '/interests.php', 'plans' => '/plans.php'] as $key => $path): ?>
        <li class="card">
            <h3><a class="card-link" href="<?= View::e($i18n->url($path)) ?>"><?= View::e($i18n->t("nav.$key")) ?></a></h3>
            <p><?= View::e($i18n->t("home.cards.$key")) ?></p>
        </li>
<?php endforeach; ?>
    </ul>
</section>
<?php require APP_ROOT . '/templates/footer.php';
