    <footer class="site-footer">
        <div class="site-footer__inner container">
            <a class="brand brand--small" href="/">StreamRip</a>
            <nav aria-label="<?= htmlspecialchars(t('footer.nav_label'), ENT_QUOTES, 'UTF-8') ?>">
                <a href="/about"><?= htmlspecialchars(t('footer.about'), ENT_QUOTES, 'UTF-8') ?></a>
            </nav>
            <p class="site-footer__copy">&copy; <?= htmlspecialchars(t('footer.copyright', ['year' => (int) date('Y')]), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </footer>