<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$pageKey = 'interests';
// Proper names are the same in every language.
$hobbies = [
    'basketball' => ['teams' => ['Golden State Warriors'], 'players' => ['Stephen Curry', 'Kyrie Irving']],
    'football' => ['teams' => ['FC Barcelona', 'Como 1907'], 'players' => ['Lionel Messi', 'Pedri']],
    'esports' => ['teams' => ['FURIA'], 'players' => ['molodoy']],
];
require APP_ROOT . '/templates/header.php';
?>
<header class="page-header reveal">
    <h1><?= View::e($i18n->t('pages.interests.title')) ?></h1>
    <p class="lead"><?= View::e($i18n->t('interests.intro')) ?></p>
</header>

<section class="section reveal" aria-labelledby="hobbies-title">
    <h2 id="hobbies-title"><?= View::e($i18n->t('interests.hobbies_title')) ?></h2>
    <ul class="cards cards-3">
<?php foreach ($hobbies as $key => $hobby): ?>
        <li class="card">
            <h3><?= View::e($i18n->t("interests.$key")) ?></h3>
            <dl class="facts facts-compact">
                <div>
                    <dt><?= View::e($i18n->t(count($hobby['teams']) > 1 ? 'interests.team_label' : 'interests.team_one_label')) ?></dt>
                    <dd><?= View::e(implode(', ', $hobby['teams'])) ?></dd>
                </div>
                <div>
                    <dt><?= View::e($i18n->t(count($hobby['players']) > 1 ? 'interests.players_label' : 'interests.player_one_label')) ?></dt>
                    <dd><?= View::e(implode(', ', $hobby['players'])) ?></dd>
                </div>
            </dl>
        </li>
<?php endforeach; ?>
    </ul>
</section>

<section class="section reveal" aria-labelledby="milestones-title">
    <h2 id="milestones-title"><?= View::e($i18n->t('interests.milestones_title')) ?></h2>
    <ol class="timeline timeline-compact">
<?php foreach ($i18n->list('interests.milestones') as $item): ?>
        <li class="timeline-item">
            <p class="timeline-period"><?= View::e($item['period']) ?></p>
            <p><?= View::e($item['text']) ?></p>
        </li>
<?php endforeach; ?>
    </ol>
</section>
<?php require APP_ROOT . '/templates/footer.php';
