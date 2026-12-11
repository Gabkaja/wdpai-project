<main class="admin-layout">
    <aside class="admin-layout__sidebar">
        <nav class="admin-layout__nav" aria-label="<?= htmlspecialchars(t('admin.nav.label'), ENT_QUOTES, 'UTF-8') ?>">
            <ul class="admin-layout__list" role="list">
                <?php
                $sections = [
                    'overview' => ['href' => '/admin', 'label' => t('admin.nav.overview'), 'icon' => 'dashboard'],
                    'cards' => ['href' => '/admin/cards', 'label' => t('admin.nav.cards'), 'icon' => 'style'],
                    'users' => ['href' => '/admin/users', 'label' => t('admin.nav.users'), 'icon' => 'group'],
                    'logs' => ['href' => '/admin/logs', 'label' => t('admin.nav.logs'), 'icon' => 'receipt_long'],
                    'bot' => ['href' => '/admin/bot', 'label' => t('admin.nav.bot'), 'icon' => 'smart_toy'],
                ];
                foreach ($sections as $key => $item): ?>
                    <li class="admin-layout__item">
                        <a class="admin-layout__link<?= $section === $key ? ' admin-layout__link--active' : '' ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $section === $key ? ' aria-current="page"' : '' ?>>
                            <span class="icon" aria-hidden="true"><?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </aside>

    <div class="admin-layout__content">
        <?= $content ?>
    </div>
</main>
