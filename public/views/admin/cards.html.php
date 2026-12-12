<?php
ob_start();
?>
<?php $flash = $flash ?? null; ?>
<?php $errors = $errors ?? []; ?>
<?php $usageByCard = $usageByCard ?? []; ?>
<?php
$catalogUrl = static function (?string $rarityCode) use ($query): string {
    $params = [];

    if ($query !== null) {
        $params['q'] = $query;
    }

    if ($rarityCode !== null) {
        $params['rarity'] = $rarityCode;
    }

    return $params === [] ? '/admin/cards' : '/admin/cards?' . http_build_query($params);
};
?>
<?php if ($flash !== null): ?>
    <div class="auth-alert<?= $flash['type'] === 'error' ? ' auth-alert--error' : '' ?>" role="alert">
        <span class="icon" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
        <p class="auth-alert__text"><?= htmlspecialchars(flash_message($flash), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
<?php endif; ?>
<section class="admin-section" aria-labelledby="cards-heading">
    <div class="admin-section__head">
        <h1 class="admin-section__title" id="cards-heading"><?= htmlspecialchars(t('admin.cards.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
        <a class="button button--primary" href="#add-card">
            <span class="icon" aria-hidden="true">add_circle</span>
            <?= htmlspecialchars(t('admin.cards.add'), ENT_QUOTES, 'UTF-8') ?>
        </a>
    </div>

    <div class="admin-users-controls">
        <form class="search" role="search" action="/admin/cards" method="get" data-live-search>
            <label class="visually-hidden" for="admin-cards-search"><?= htmlspecialchars(t('admin.cards.search_label'), ENT_QUOTES, 'UTF-8') ?></label>
            <span class="icon search__icon" aria-hidden="true">search</span>
            <input class="search__input" type="search" id="admin-cards-search" name="q" value="<?= htmlspecialchars($query ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(t('admin.cards.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($selectedRarity !== null): ?>
                <input type="hidden" name="rarity" value="<?= htmlspecialchars($selectedRarity, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
        </form>

        <div class="filters" role="group" aria-label="<?= htmlspecialchars(t('admin.cards.filters_label'), ENT_QUOTES, 'UTF-8') ?>" data-live-search-results="admin-card-filters">
            <a class="pill" href="<?= htmlspecialchars($catalogUrl(null), ENT_QUOTES, 'UTF-8') ?>"<?= $selectedRarity === null ? ' aria-current="true"' : '' ?>>
                <span class="icon" aria-hidden="true">apps</span>
                <?= htmlspecialchars(t('admin.cards.filter.all', ['count' => format_number($totalCards)]), ENT_QUOTES, 'UTF-8') ?>
            </a>
            <?php foreach ($rarities as $rarity): ?>
                <a class="pill" href="<?= htmlspecialchars($catalogUrl($rarity->getCode()), ENT_QUOTES, 'UTF-8') ?>"<?= $selectedRarity === $rarity->getCode() ? ' aria-current="true"' : '' ?>>
                    <span class="dot dot--rarity rarity-<?= htmlspecialchars($rarity->getCode()) ?>" aria-hidden="true"></span>
                    <?= htmlspecialchars($rarity->getName()) ?> (<?= format_number((int) ($rarityCounts[$rarity->getCode()] ?? 0)) ?>)
                </a>
            <?php endforeach; ?>
        </div>

        <p class="pool-metric">
            <span class="icon" aria-hidden="true">style</span>
            <span data-live-search-count><?= htmlspecialchars(tn('admin.cards.results', count($cards)), ENT_QUOTES, 'UTF-8') ?></span>
        </p>
    </div>

    <div data-live-search-results="admin-card-results">
        <?php if ($cards === []): ?>
            <div class="admin-users-empty">
                <p class="catalog__empty"><?= htmlspecialchars(t('admin.cards.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <a class="button button--secondary" href="/admin/cards"><?= htmlspecialchars(t('admin.cards.clear_filters'), ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <caption class="visually-hidden"><?= htmlspecialchars(t('admin.cards.heading'), ENT_QUOTES, 'UTF-8') ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('common.id'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.name'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.rarity'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.drop_chance'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.cards.holders'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cards as $card): ?>
                            <?php
                            $usage = $usageByCard[$card->getId()] ?? ['holders' => 0, 'in_history' => false];
                            $holders = (int) $usage['holders'];
                            $inUse = $holders > 0 || (bool) $usage['in_history'];
                            $imageUrl = $this->cardImageUrl($card->getImagePath());
                            ?>
                            <tr class="rarity-<?= htmlspecialchars($card->getRarityCode()) ?>">
                                <th scope="row"><span class="admin-table__id">#<?= htmlspecialchars($card->getCode()) ?></span></th>
                                <td>
                                    <div class="admin-table__card">
                                        <?php if ($imageUrl !== null): ?>
                                            <img class="admin-table__image" src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" width="600" height="840" loading="lazy" decoding="async">
                                        <?php else: ?>
                                            <span class="admin-table__icon">
                                                <span class="icon" aria-hidden="true"><?= htmlspecialchars($card->getIcon()) ?></span>
                                            </span>
                                        <?php endif; ?>
                                        <span class="admin-table__name">
                                            <?= htmlspecialchars($card->getName()) ?>
                                            <?php if ($card->getRarityCode() === 'legendary'): ?>
                                                <span class="icon admin-table__star" aria-hidden="true">star</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </td>
                                <td><span class="rarity-badge"><?= htmlspecialchars($card->getRarityName()) ?></span></td>
                                <td><span class="admin-table__value"><?= htmlspecialchars(format_percent($card->getDropChance(), 1), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><span class="admin-table__value"><?= htmlspecialchars(format_number($holders), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <div class="admin-table__actions">
                                        <a class="admin-table__action admin-table__action--edit" href="/admin/cards/<?= (int) $card->getId() ?>/edit"><?= htmlspecialchars(t('common.edit'), ENT_QUOTES, 'UTF-8') ?></a>
                                        <form method="post" action="/admin/cards/<?= (int) $card->getId() ?>/delete" data-card-delete data-card-name="<?= htmlspecialchars($card->getName(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                            <button class="admin-table__action admin-table__action--delete" type="submit"<?= $inUse ? ' disabled title="' . htmlspecialchars(t('admin.cards.delete_in_use'), ENT_QUOTES, 'UTF-8') . '" aria-describedby="card-delete-hint-' . (int) $card->getId() . '"' : '' ?>><?= htmlspecialchars(t('common.delete'), ENT_QUOTES, 'UTF-8') ?></button>
                                        </form>
                                    </div>
                                    <?php if ($inUse): ?>
                                        <span class="visually-hidden" id="card-delete-hint-<?= (int) $card->getId() ?>"><?= htmlspecialchars(t('admin.cards.delete_in_use'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <p class="visually-hidden" role="status" aria-live="polite" aria-atomic="true" data-live-search-announcer></p>

    <details class="pack-sidebar__section" id="add-card"<?= $errors !== [] ? ' open' : '' ?>>
        <summary class="pack-sidebar__title"><?= htmlspecialchars(t('admin.cards.add_heading'), ENT_QUOTES, 'UTF-8') ?></summary>
        <div class="container">
            <?php $this->partial('admin-card-form', [
                'formAction' => '/admin/cards',
                'heading' => t('admin.cards.add_heading'),
                'submitLabel' => t('admin.cards.add'),
                'submitIcon' => 'add_circle',
                'rarities' => $rarities,
                'errors' => $errors,
                'old' => $old ?? [],
            ]); ?>
        </div>
    </details>
</section>
<script type="module" src="/js/admin/cards.js"></script>
<?php
$content = (string) ob_get_clean();
$this->partial('admin-layout', ['section' => 'cards', 'content' => $content]);
