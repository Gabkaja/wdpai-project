<!doctype html>
<html lang="<?= htmlspecialchars(current_lang(), ENT_QUOTES, 'UTF-8') ?>"<?= ($liteMode ?? false) ? ' class="is-lite"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle ?? t('page.default.title'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Outfit:wght@600;700;800&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&amp;display=block" rel="stylesheet">
    <script>
        (function () {
            try {
                var stored = window.localStorage.getItem('streamrip-theme');
                var theme = stored === 'light' || stored === 'dark'
                    ? stored
                    : (window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (error) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
    <link rel="stylesheet" href="/css/style.css">
    <?php foreach ($stylesheets ?? [] as $stylesheet): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($stylesheet, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <?php if (isset($currentUser) && $currentUser !== null): ?>
        <meta name="csrf-token" content="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <script type="application/json" id="i18n-data"><?= json_encode(\App\Translator::current()->jsCatalog(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
    <script src="/js/theme.js" defer></script>
    <script type="module" src="/js/ui/index.js"></script>
</head>
<body>
    <a class="skip-link" href="#main-content"><?= htmlspecialchars(t('a11y.skip_to_content'), ENT_QUOTES, 'UTF-8') ?></a>
    <?php $this->partial('header', ['currentUser' => $currentUser ?? null]); ?>

    <main id="main-content" class="site-main" tabindex="-1">
        <?= $content ?>
    </main>

    <?php $this->partial('card-preview-dialog'); ?>
    <?php $this->partial('footer'); ?>
</body>
</html>
