<?php
declare(strict_types=1);
defined('APP_ROOT') || exit;
?>
</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <ul class="footer-links">
            <li><a href="https://github.com/atalgatbek" rel="me noopener">GitHub</a></li>
            <li><a href="https://www.linkedin.com/in/abilkhaiyr-talgatbek-7921103a2/" rel="me noopener">LinkedIn</a></li>
            <li><a href="<?= View::e($i18n->url('/privacy.php')) ?>"><?= View::e($i18n->t('nav.privacy')) ?></a></li>
        </ul>
        <p class="footer-note">© 2026 <?= View::e($i18n->t('meta.site_name')) ?>. <?= View::e($i18n->t('footer.note')) ?></p>
    </div>
</footer>
</body>
</html>
