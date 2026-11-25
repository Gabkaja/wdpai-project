<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$navItems = [
    ['href' => '/', 'label' => t('nav.catalog')],
    ['href' => '/profile', 'label' => t('nav.profile')],
    ['href' => '/leaderboard', 'label' => t('nav.leaderboard')],
];

if (isset($currentUser) && $currentUser !== null) {
    $navItems[] = ['href' => '/packs', 'label' => t('nav.packs')];
}

if (isset($currentUser) && $currentUser !== null && $currentUser->getRole() === 'admin') {
    $navItems[] = ['href' => '/admin', 'label' => t('nav.admin')];
}

$isCurrent = static function (string $href) use ($currentPath): bool {
    if ($href === '/') {
        return $currentPath === '/' || str_starts_with($currentPath, '/cards');
    }

    return str_starts_with($currentPath, $href);
};
?>
    <header class="site-header">
        <div class="site-header__inner container">
            <a class="brand" href="/">StreamRip</a>

            <button class="nav-toggle" type="button" data-nav-toggle aria-label="<?= htmlspecialchars(t('nav.toggle_label'), ENT_QUOTES, 'UTF-8') ?>" aria-expanded="false" aria-controls="main-nav">
                <span class="nav-toggle__bar" aria-hidden="true"></span>
                <span class="nav-toggle__bar" aria-hidden="true"></span>
                <span class="nav-toggle__bar" aria-hidden="true"></span>
            </button>

            <nav class="main-nav" id="main-nav" data-nav aria-label="<?= htmlspecialchars(t('nav.main_label'), ENT_QUOTES, 'UTF-8') ?>">
                <ul class="main-nav__list">
                    <?php foreach ($navItems as $item): ?>
                        <li>
                            <a class="nav__link" href="<?= htmlspecialchars($item['href']) ?>"<?= $isCurrent($item['href']) ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="header-tools">
                <?php $this->partial('lang-menu'); ?>

                <button class="icon-button" type="button" aria-label="<?= htmlspecialchars(t('theme.switch_to_light'), ENT_QUOTES, 'UTF-8') ?>" data-label-dark="<?= htmlspecialchars(t('theme.switch_to_dark'), ENT_QUOTES, 'UTF-8') ?>" data-label-light="<?= htmlspecialchars(t('theme.switch_to_light'), ENT_QUOTES, 'UTF-8') ?>" data-theme-toggle>
                    <span class="icon" aria-hidden="true">light_mode</span>
                </button>

                <?php $this->partial('user-menu', ['currentUser' => $currentUser ?? null]); ?>
            </div>
        </div>
    </header>
