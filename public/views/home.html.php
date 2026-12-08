    <main class="stack">
        <h1 class="visually-hidden"><?= htmlspecialchars(t('home.heading'), ENT_QUOTES, 'UTF-8') ?></h1>

        <section class="stream-banner" aria-labelledby="stream-title">
            <div class="stream-banner__inner">
                <div class="stream-banner__info">
                    <div class="stream-banner__tags">
                        <?php if ($stream['isLive']): ?>
                            <span class="badge badge--live">
                                <span class="pulse" aria-hidden="true"></span>
                                <?= htmlspecialchars(t('home.badge.live'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php else: ?>
                            <span class="badge badge--offline"><?= htmlspecialchars(t('home.badge.offline'), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>

                        <a class="badge badge--channel" href="<?= htmlspecialchars($stream['channelUrl']) ?>" rel="noopener">
                            <span class="icon" aria-hidden="true">sensors</span>
                            <?= htmlspecialchars($stream['channel']) ?>
                        </a>

                        <span class="badge badge--category"><?= htmlspecialchars($stream['category']) ?></span>
                    </div>

                    <h2 class="stream-banner__title" id="stream-title"><?= htmlspecialchars($stream['title']) ?></h2>

                    <ul class="stream-banner__status" role="list">
                        <li class="is-accent">
                            <span class="icon" aria-hidden="true">sync_alt</span>
                            <span><?= htmlspecialchars(t('home.stream.chat_connection', ['status' => $stream['chatStatus']]), ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                        <li>
                            <span class="icon" aria-hidden="true">bolt</span>
                            <span><?= htmlspecialchars(t('home.stream.drops_note'), ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                    </ul>
                </div>

                <div class="stream-banner__stats">
                    <div class="viewer-count">
                        <span class="viewer-count__icon">
                            <span class="icon" aria-hidden="true">visibility</span>
                        </span>
                        <div>
                            <strong class="viewer-count__value"><?= format_number($stream['viewers']) ?></strong>
                            <span class="viewer-count__label"><?= htmlspecialchars(tn('home.stream.viewers_label', $stream['viewers']), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <p class="stream-banner__server">
                        <span class="dot dot--sync" aria-hidden="true"></span>
                        <?= htmlspecialchars($stream['server']) ?>
                    </p>
                </div>
            </div>
        </section>

        <section class="catalog" aria-labelledby="catalog-heading">
            <h2 id="catalog-heading" class="visually-hidden"><?= htmlspecialchars(t('home.catalog_heading'), ENT_QUOTES, 'UTF-8') ?></h2>

            <?php
            $catalogUrl = static function (?string $rarityCode) use ($query): string {
                $params = [];

                if ($query !== null) {
                    $params['q'] = $query;
                }

                if ($rarityCode !== null) {
                    $params['rarity'] = $rarityCode;
                }

                return $params === [] ? '/' : '/?' . http_build_query($params);
            };
            ?>

            <div class="catalog__controls">
                <form class="search" role="search" action="/" method="get" data-live-search>
                    <label class="visually-hidden" for="card-search"><?= htmlspecialchars(t('home.search_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <span class="icon search__icon" aria-hidden="true">search</span>
                    <input class="search__input" type="search" id="card-search" name="q" value="<?= htmlspecialchars($query ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(t('home.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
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
