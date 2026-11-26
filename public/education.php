<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$pageKey = 'education';
require APP_ROOT . '/templates/header.php';
?>
<header class="page-header reveal">
    <h1><?= View::e($i18n->t('pages.education.title')) ?></h1>
    <p class="lead"><?= View::e($i18n->t('education.intro')) ?></p>
</header>

<section class="section reveal" aria-labelledby="uni-title">
    <h2 id="uni-title"><?= View::e($i18n->t('education.university_title')) ?></h2>
    <div class="panel">
        <h3><?= View::e($i18n->t('education.university_name')) ?></h3>
        <dl class="facts">
            <div>
                <dt><?= View::e($i18n->t('education.school_label')) ?></dt>
                <dd><?= View::e($i18n->t('education.school_value')) ?></dd>
            </div>
            <div>
                <dt><?= View::e($i18n->t('education.major_label')) ?></dt>
                <dd><?= View::e($i18n->t('education.major_value')) ?></dd>
            </div>
            <div>
                <dt><?= View::e($i18n->t('education.years_label')) ?></dt>
                <dd><?= View::e($i18n->t('education.years_value')) ?></dd>
            </div>
        </dl>
    </div>
</section>

<section class="section reveal" aria-labelledby="schools-title">
    <h2 id="schools-title"><?= View::e($i18n->t('education.schools_title')) ?></h2>
    <ul class="cards cards-2">
<?php foreach ($i18n->list('education.schools') as $school): ?>
        <li class="card">
            <h3><?= View::e($school['name']) ?></h3>
            <p><?= View::e($school['text']) ?></p>
        </li>
<?php endforeach; ?>
    </ul>
</section>

<section class="section reveal" aria-labelledby="subjects-title">
    <h2 id="subjects-title"><?= View::e($i18n->t('education.subjects_title')) ?></h2>
    <p><?= View::e($i18n->t('education.subjects_intro')) ?></p>
    <ul class="subject-list">
<?php foreach ($i18n->list('education.subjects') as $subject): ?>
        <li>
            <h3><?= View::e($subject['name']) ?></h3>
            <p><?= View::e($subject['text']) ?></p>
        </li>
<?php endforeach; ?>
    </ul>
</section>
<?php require APP_ROOT . '/templates/footer.php';
