<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$pageKey = 'projects';
$languages = ['SQL', 'Python', 'C++', 'Java', 'JavaScript'];
require APP_ROOT . '/templates/header.php';
?>
<header class="page-header reveal">
    <h1><?= View::e($i18n->t('pages.projects.title')) ?></h1>
    <p class="lead"><?= View::e($i18n->t('projects.intro')) ?></p>
</header>

<section class="section reveal" aria-labelledby="project-title">
    <article class="panel project">
        <p class="badge"><?= View::e($i18n->t('projects.project_badge')) ?></p>
        <h2 id="project-title"><?= View::e($i18n->t('projects.project_title')) ?></h2>
        <p><?= View::e($i18n->t('projects.project_text')) ?></p>

        <h3><?= View::e($i18n->t('projects.features_title')) ?></h3>
        <ul class="checklist">
<?php foreach ($i18n->list('projects.features') as $feature): ?>
            <li><?= View::e($feature) ?></li>
<?php endforeach; ?>
        </ul>

        <h3><?= View::e($i18n->t('projects.stack_title')) ?></h3>
        <p><?= View::e($i18n->t('projects.stack')) ?></p>

        <p>
            <a class="button" href="https://github.com/atalgatbek/Family-Budget-Tracker" rel="noopener">
                <?= View::e($i18n->t('projects.link')) ?> <span aria-hidden="true">↗</span>
            </a>
        </p>
    </article>
</section>

<section class="section reveal" aria-labelledby="skills-title">
    <h2 id="skills-title"><?= View::e($i18n->t('projects.skills_title')) ?></h2>
    <h3><?= View::e($i18n->t('projects.skills_languages')) ?></h3>
    <ul class="tags">
<?php foreach ($languages as $language): ?>
        <li><?= View::e($language) ?></li>
<?php endforeach; ?>
    </ul>
    <h3><?= View::e($i18n->t('projects.skills_tools')) ?></h3>
    <ul class="tags">
        <li><?= View::e($i18n->t('projects.skills_tools_list')) ?></li>
    </ul>
</section>

<section class="section reveal" aria-labelledby="site-title">
    <h2 id="site-title"><?= View::e($i18n->t('projects.this_site_title')) ?></h2>
    <p><?= View::e($i18n->t('projects.this_site_text')) ?></p>
</section>
<?php require APP_ROOT . '/templates/footer.php';
