<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

http_response_code(404);
$pageKey = 'notfound';
// The switcher must not point to the wrong URL itself; send visitors to the
// 404 page in another language instead.
$currentPath = '/404.php';
require APP_ROOT . '/templates/header.php';
?>
<section class="page-header">
    <p class="eyebrow">404</p>
    <h1><?= View::e($i18n->t('pages.notfound.title')) ?></h1>
    <p class="lead"><?= View::e($i18n->t('notfound.text')) ?></p>
    <p><a class="button" href="<?= View::e($i18n->url('/')) ?>"><?= View::e($i18n->t('notfound.back')) ?></a></p>
</section>
<?php require APP_ROOT . '/templates/footer.php';
