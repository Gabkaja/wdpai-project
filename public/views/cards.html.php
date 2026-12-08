    <main>
        <h1><?= htmlspecialchars(t('cards.heading'), ENT_QUOTES, 'UTF-8') ?></h1>

        <section aria-labelledby="cards-heading">
            <h2 id="cards-heading"><?= htmlspecialchars(t('cards.overview'), ENT_QUOTES, 'UTF-8') ?></h2>

            <?php
            $catalogUrl = static function (?string $rarityCode) use ($query): string {
                $params = [];

                if ($query !== null) {
                    $params['q'] = $query;
                }

                if ($rarityCode !== null) {
                    $params['rarity'] = $rarityCode;
                }

                return $params === [] ? '/cards' : '/cards?' . http_build_query($params);
            };
            ?>

            <div class="catalog__controls">
                <form class="search" role="search" action="/cards" method="get" data-live-search>
                    <label class="visually-hidden" for="cards-search"><?= htmlspecialchars(t('home.search_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <span class="icon search__icon" aria-hidden="true">search</span>
                    <input class="search__input" type="search" id="cards-search" name="q" value="<?= htmlspecialchars($query ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(t('home.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($selectedRarity !== null): ?>
                        <input type="hidden" name="rarity" value="<?= htmlspecialchars($selectedRarity, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                </form>

                <p class="pool-metric">
                    <span class="icon" aria-hidden="true">inventory_2</span>
                    <span data-live-search-count><?= htmlspecialchars(tn('home.cards_active', count($cards)), ENT_QUOTES, 'UTF-8') ?></span>
                </p>
            </div>

            <div class="filters" role="group" aria-label="<?= htmlspecialchars(t('home.filters_label'), ENT_QUOTES, 'UTF-8') ?>" data-live-search-results="catalog-filters">
                <a class="pill" href="<?= htmlspecialchars($catalogUrl(null), ENT_QUOTES, 'UTF-8') ?>"<?= $selectedRarity === null ? ' aria-current="true"' : '' ?>>
                    <span class="icon" aria-hidden="true">apps</span>
                    <?= htmlspecialchars(t('home.filter.all', ['count' => format_number($totalCards)]), ENT_QUOTES, 'UTF-8') ?>
                </a>
                <?php foreach ($rarities as $rarity): ?>
                    <a class="pill" href="<?= htmlspecialchars($catalogUrl($rarity->getCode()), ENT_QUOTES, 'UTF-8') ?>"<?= $selectedRarity === $rarity->getCode() ? ' aria-current="true"' : '' ?>>
                        <span class="dot dot--rarity rarity-<?= htmlspecialchars($rarity->getCode()) ?>" aria-hidden="true"></span>
                        <?= htmlspecialchars($rarity->getName()) ?> (<?= format_number((int) ($rarityCounts[$rarity->getCode()] ?? 0)) ?>)
                    </a>
                <?php endforeach; ?>
            </div>

            <div data-live-search-results="catalog-results">
                <?php if ($cards === []): ?>
                    <p class="catalog__empty"><?= htmlspecialchars(t('home.cards_empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <?php $this->partial('card-list', ['cards' => $cards]); ?>
                <?php endif; ?>
            </div>
            <p class="visually-hidden" role="status" aria-live="polite" aria-atomic="true" data-live-search-announcer></p>
        </section>
    </main>
