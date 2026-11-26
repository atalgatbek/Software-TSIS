<?php
/**
 * Shared page header. Expects:
 *   $i18n        I18n instance
 *   $pageKey     key in "pages.*" (title, description, active menu item)
 *   $currentPath (optional) root-relative path used by the language switcher
 */
declare(strict_types=1);
defined('APP_ROOT') || exit;

$currentPath ??= (static function (): string {
    $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '/');
    return match ($script) {
        '/index.php', '' => '/',
        '/private/index.php' => '/private/',
        default => $script,
    };
})();

$navItems = [
    'home' => '/',
    'education' => '/education.php',
    'projects' => '/projects.php',
    'interests' => '/interests.php',
    'plans' => '/plans.php',
    'contact' => '/contact.php',
];
resume_session_if_cookie();
$langNames = ['kk' => 'Қазақша', 'ru' => 'Русский', 'en' => 'English'];
$langShort = ['kk' => 'ҚАЗ', 'ru' => 'РУС', 'en' => 'ENG'];
$ogLocale = ['kk' => 'kk_KZ', 'ru' => 'ru_RU', 'en' => 'en_US'];
$currentUser = Auth::user();
$siteName = $i18n->t('meta.site_name');
$pageTitle = $i18n->t("pages.$pageKey.title");
$fullTitle = $pageKey === 'home' ? $siteName . ' — ' . $pageTitle : $pageTitle . ' — ' . $siteName;
?>
<!DOCTYPE html>
<html lang="<?= View::e($i18n->lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::e($fullTitle) ?></title>
    <meta name="description" content="<?= View::e($i18n->t("pages.$pageKey.description")) ?>">
    <meta name="color-scheme" content="light dark">
    <meta property="og:title" content="<?= View::e($fullTitle) ?>">
    <meta property="og:description" content="<?= View::e($i18n->t("pages.$pageKey.description")) ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="<?= View::e($ogLocale[$i18n->lang()]) ?>">
<?php foreach (I18n::SUPPORTED as $code): ?>
    <link rel="alternate" hreflang="<?= View::e($code) ?>" href="<?= View::e($i18n->url($currentPath, $code)) ?>">
<?php endforeach; ?>
    <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/main.css?v=2">
    <script src="/assets/js/theme-init.js?v=2"></script>
    <script src="/assets/js/main.js?v=2" defer></script>
</head>
<body>
<a class="skip-link" href="#main"><?= View::e($i18n->t('nav.skip')) ?></a>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= View::e($i18n->url('/')) ?>" <?= $pageKey === 'home' ? 'aria-current="page"' : '' ?>>
            <span class="brand-mark" aria-hidden="true">TA</span>
            <span class="brand-name"><?= View::e($siteName) ?></span>
        </a>

        <nav class="site-nav" id="site-nav" aria-label="<?= View::e($i18n->t('nav.primary')) ?>">
            <ul>
<?php foreach ($navItems as $key => $path): ?>
                <li>
                    <a href="<?= View::e($i18n->url($path)) ?>" <?= $key === $pageKey ? 'aria-current="page"' : '' ?>>
                        <?= View::e($i18n->t("nav.$key")) ?>
                    </a>
                </li>
<?php endforeach; ?>
                <li class="nav-account">
<?php if ($currentUser !== null): ?>
                    <a href="<?= View::e($i18n->url('/private/')) ?>" <?= $pageKey === 'private' ? 'aria-current="page"' : '' ?>>
                        <?= View::e($i18n->t('nav.private')) ?>
                    </a>
<?php else: ?>
                    <a href="<?= View::e($i18n->url('/login.php')) ?>" <?= $pageKey === 'login' ? 'aria-current="page"' : '' ?>>
                        <?= View::e($i18n->t('nav.login')) ?>
                    </a>
<?php endif; ?>
                </li>
            </ul>
        </nav>

        <div class="header-tools">
            <nav class="lang-switch" aria-label="<?= View::e($i18n->t('nav.lang_label')) ?>">
                <ul>
<?php foreach (I18n::SUPPORTED as $code): ?>
                    <li>
                        <a href="<?= View::e($i18n->url($currentPath, $code)) ?>"
                           hreflang="<?= View::e($code) ?>" lang="<?= View::e($code) ?>"
                           title="<?= View::e($langNames[$code]) ?>"
                           <?= $code === $i18n->lang() ? 'aria-current="true"' : '' ?>>
                            <span aria-hidden="true"><?= View::e($langShort[$code]) ?></span>
                            <span class="visually-hidden"><?= View::e($langNames[$code]) ?></span>
                        </a>
                    </li>
<?php endforeach; ?>
                </ul>
            </nav>

            <button class="icon-button theme-toggle" type="button"
                    data-label-dark="<?= View::e($i18n->t('nav.theme_dark')) ?>"
                    data-label-light="<?= View::e($i18n->t('nav.theme_light')) ?>"
                    aria-label="<?= View::e($i18n->t('nav.theme_dark')) ?>">
                <svg class="icon icon-moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M20.5 14.6A8.5 8.5 0 0 1 9.4 3.5a8.5 8.5 0 1 0 11.1 11.1Z"/>
                </svg>
                <svg class="icon icon-sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <circle cx="12" cy="12" r="4.2"/>
                    <path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/>
                </svg>
            </button>

            <button class="icon-button menu-toggle" type="button" aria-controls="site-nav" aria-expanded="false"
                    aria-label="<?= View::e($i18n->t('nav.menu')) ?>">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
        </div>
    </div>
</header>
<main id="main" class="container" tabindex="-1">
