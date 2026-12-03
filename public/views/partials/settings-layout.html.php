<main class="settings">
    <aside class="settings__sidebar">
        <nav class="settings__nav" aria-label="<?= htmlspecialchars(t('settings.nav.label'), ENT_QUOTES, 'UTF-8') ?>">
            <ul class="settings__list" role="list">
                <?php
                $sections = [
                    'account' => t('settings.nav.account'),
                    'packs' => t('settings.nav.packs'),
                    'privacy' => t('settings.nav.privacy'),
                    'performance' => t('settings.nav.performance'),
                ];
                foreach ($sections as $key => $label): ?>
                    <li class="settings__item">
                        <a class="settings__link<?= $section === $key ? ' settings__link--active' : '' ?>" href="/settings/<?= htmlspecialchars($key) ?>"<?= $section === $key ? ' aria-current="page"' : '' ?> role="menuitem"><?= htmlspecialchars($label) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </aside>

    <div class="settings__content">
        <?= $content ?>
    </div>
</main>
