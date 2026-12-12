<main class="packs" data-packs-root
    data-cost="<?= (int) $packSettings['cost_points'] ?>"
    data-max-bulk="<?= (int) $packSettings['max_bulk_packs'] ?>"
    data-max-purchase="<?= (int) $packSettings['max_purchase_packs'] ?>"
    data-cards-per-pack="<?= (int) $packSettings['cards_per_pack'] ?>"
    data-points="<?= (int) $points ?>"
    data-kick-points="<?= (int) $kickPoints ?>"
    data-stock="<?= (int) $unopenedPacks ?>"
    data-reveal-mode="<?= htmlspecialchars($userSettings->getRevealMode(), ENT_QUOTES, 'UTF-8') ?>"
    data-multi-open-mode="<?= htmlspecialchars($userSettings->getMultiOpenMode(), ENT_QUOTES, 'UTF-8') ?>"
    data-sound-enabled="<?= $userSettings->isSoundEnabled() ? 'true' : 'false' ?>"
    data-sound-volume="<?= (int) $userSettings->getSoundVolume() ?>">

    <?php
    $rarityJson = [];

    foreach ($rarities as $rarity) {
        $rarityJson[] = [
            'code' => $rarity->getCode(),
            'name' => $rarity->getName(),
            'level' => $rarity->getLevel(),
        ];
    }
    ?>
    <script type="application/json" data-rarities><?= json_encode($rarityJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>

    <?php $flash = $flash ?? null; ?>
    <?php if ($flash !== null): ?>
        <div class="auth-alert<?= $flash['type'] === 'error' ? ' auth-alert--error' : '' ?>" role="alert">
            <span class="icon" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
            <p class="auth-alert__text"><?= htmlspecialchars(flash_message($flash), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    <?php endif; ?>

    <section class="packs__hero" aria-labelledby="packs-title">
        <div class="container">
            <h1 class="packs__title" id="packs-title"><?= htmlspecialchars(t('packs.title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="packs__eyebrow"><?= htmlspecialchars(t('packs.eyebrow'), ENT_QUOTES, 'UTF-8') ?></p>

            <div class="packs__stat-group">
                <div class="packs__stat">
                    <span class="packs__stat-label"><?= htmlspecialchars(t('common.points'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="packs__stat-value" data-stat="points"><?= htmlspecialchars(format_number($points), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="packs__stat">
                    <span class="packs__stat-label"><?= htmlspecialchars(t('common.kick_points'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="packs__stat-value" data-stat="kick-points"><?= htmlspecialchars(format_number($kickPoints), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="packs__stat">
                    <span class="packs__stat-label"><?= htmlspecialchars(t('packs.stat.unopened'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="packs__stat-value" data-stat="stock"><?= htmlspecialchars(format_number($unopenedPacks), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>

            <div class="packs__pack-wrap">
                <div class="packs__pack" aria-label="<?= htmlspecialchars(t('packs.pack_label'), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="packs__pack-flap"></div>
                    <div class="packs__pack-body"></div>
                    <div class="packs__pack-seal"></div>
                    <div class="packs__pack-shine" aria-hidden="true"></div>
                </div>
                <p class="packs__pack-note"><?= htmlspecialchars(tn('packs.cards_per_pack', (int) $packSettings['cards_per_pack']), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
    </section>

    <div class="packs__grid">
        <div class="packs__main">
            <section id="buy" class="packs__buy" aria-labelledby="buy-heading">
                <div class="container">
                    <div class="packs__panel-header">
                        <h2 class="packs__heading" id="buy-heading">
                            <span class="icon" aria-hidden="true">add_shopping_cart</span>
                            <?= htmlspecialchars(t('packs.buy.heading'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <span class="packs__panel-note"><?= htmlspecialchars(tn('packs.buy.points_per_pack', (int) $packSettings['cost_points'], ['points' => (int) $packSettings['cost_points']]), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <form class="packs__form" data-form="buy" method="post" action="/api/packs/buy">
                        <div class="packs__field packs__field--slider">
                            <div class="packs__field-head">
                                <label class="packs__label" for="packs-buy-quantity"><?= htmlspecialchars(t('packs.buy.quantity'), ENT_QUOTES, 'UTF-8') ?></label>
                                <output class="packs__slider-value" for="packs-buy-quantity" data-output="buy-quantity">1</output>
                            </div>
                            <div class="packs__slider">
                                <input class="packs__range-input" id="packs-buy-quantity" name="quantity" type="range" min="1" max="<?= (int) $packSettings['max_purchase_packs'] ?>" step="1" value="1" data-slider="buy-quantity">
                                <div class="packs__slider-ticks" data-ticks="buy-quantity" aria-hidden="true"></div>
                            </div>
                            <span class="packs__unit"><?= htmlspecialchars(t('common.packs_unit'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="packs__field packs__field--total">
                            <label class="packs__label" for="packs-buy-total"><?= htmlspecialchars(t('packs.buy.total'), ENT_QUOTES, 'UTF-8') ?></label>
                            <output class="packs__output" id="packs-buy-total" data-total-cost><?= htmlspecialchars(format_number((int) $packSettings['cost_points']), ENT_QUOTES, 'UTF-8') ?></output>
                            <span class="packs__unit"><?= htmlspecialchars(t('common.points_unit'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <button class="button button--primary packs__submit" type="submit"><?= htmlspecialchars(t('packs.buy.submit'), ENT_QUOTES, 'UTF-8') ?></button>
                        <p class="packs__message" data-message="buy" role="status"></p>
                    </form>
                </div>
            </section>

            <section class="packs__open" aria-labelledby="open-heading">
                <div class="container">
                    <div class="packs__panel-header">
                        <h2 class="packs__heading" id="open-heading">
                            <span class="icon" aria-hidden="true">playing_cards</span>
                            <?= htmlspecialchars(t('packs.open.heading'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <span class="packs__panel-note" data-open-stock><?= htmlspecialchars(tn('packs.open.in_stock', (int) $unopenedPacks), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <form class="packs__form" data-form="open" method="post" action="/api/packs/open">
                        <div class="packs__field packs__field--slider">
                            <div class="packs__field-head">
                                <label class="packs__label" for="packs-open-count"><?= htmlspecialchars(t('packs.open.count'), ENT_QUOTES, 'UTF-8') ?></label>
                                <output class="packs__slider-value" for="packs-open-count" data-output="open-count">1</output>
                            </div>
                            <div class="packs__slider">
                                <input class="packs__range-input" id="packs-open-count" name="count" type="range" min="1" max="<?= (int) max(1, min($unopenedPacks, $packSettings['max_bulk_packs'])) ?>" step="1" value="1" data-slider="open-count"<?= $unopenedPacks <= 0 ? ' disabled' : '' ?>>
                                <div class="packs__slider-ticks" data-ticks="open-count" aria-hidden="true"></div>
                            </div>
                            <span class="packs__unit"><?= htmlspecialchars(t('common.packs_unit'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <button class="button button--primary packs__submit" type="submit"<?= $unopenedPacks <= 0 ? ' disabled' : '' ?>><?= htmlspecialchars(t('packs.open.submit'), ENT_QUOTES, 'UTF-8') ?></button>
                        <button class="button button--secondary packs__open-all" type="button" data-action="open-all"<?= $unopenedPacks <= 0 ? ' disabled' : '' ?>><?= htmlspecialchars(t('packs.open.all'), ENT_QUOTES, 'UTF-8') ?></button>
                        <p class="packs__message" data-message="open" role="status"></p>
                        <p class="packs__hint" data-open-empty<?= $unopenedPacks > 0 ? ' hidden' : '' ?>><?= htmlspecialchars(t('packs.open.empty'), ENT_QUOTES, 'UTF-8') ?> <a href="#buy"><?= htmlspecialchars(t('packs.open.empty_link'), ENT_QUOTES, 'UTF-8') ?></a>.</p>
                    </form>
                </div>
            </section>

            <section class="collection" aria-labelledby="collection-heading">
                <div class="container">
                    <div class="collection__header">
                        <h2 class="collection__heading" id="collection-heading">
                            <span class="icon" aria-hidden="true">inventory</span>
                            <?= htmlspecialchars(t('packs.collection.heading'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <p class="collection__summary">
                            <span class="collection__summary-value" data-summary="unique">–</span> /
                            <span class="collection__summary-value" data-summary="total">–</span> <?= htmlspecialchars(t('packs.collection.summary_unique'), ENT_QUOTES, 'UTF-8') ?>
                            <span class="collection__summary-value" data-summary="quantity">–</span> <?= htmlspecialchars(t('packs.collection.summary_total'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>

                    <div class="collection__toolbar">
                        <label class="collection__label" for="collection-rarity"><?= htmlspecialchars(t('packs.collection.rarity'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select class="collection__select" id="collection-rarity" name="rarity">
                            <option value=""><?= htmlspecialchars(t('packs.collection.all_rarities'), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php foreach ($rarities as $rarity): ?>
                                <option value="<?= htmlspecialchars($rarity->getCode()) ?>"><?= htmlspecialchars($rarity->getName()) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label class="collection__label" for="collection-sort"><?= htmlspecialchars(t('packs.collection.sort'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select class="collection__select" id="collection-sort" name="sort">
                            <option value="rarity"><?= htmlspecialchars(t('packs.collection.sort_rarity'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="name"><?= htmlspecialchars(t('packs.collection.sort_name'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="quantity"><?= htmlspecialchars(t('packs.collection.sort_quantity'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="recent"><?= htmlspecialchars(t('packs.collection.sort_recent'), ENT_QUOTES, 'UTF-8') ?></option>
                        </select>

                        <label class="collection__label" for="collection-search"><?= htmlspecialchars(t('packs.collection.search'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input class="collection__input" id="collection-search" name="q" type="search" placeholder="<?= htmlspecialchars(t('packs.collection.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <p class="collection__loading" hidden><?= htmlspecialchars(t('packs.collection.loading'), ENT_QUOTES, 'UTF-8') ?></p>

                    <ol class="collection__grid" role="list" data-collection-list></ol>

                    <div class="collection__empty" hidden>
                        <p class="collection__empty-text" id="collection-empty-text"><?= htmlspecialchars(t('packs.collection.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <button class="button button--secondary collection__load-more" type="button" data-action="load-more" hidden><?= htmlspecialchars(t('packs.collection.load_more'), ENT_QUOTES, 'UTF-8') ?></button>

                    <div class="collection__error" hidden role="alert">
                        <p class="collection__error-message"></p>
                        <button class="button button--primary collection__retry" type="button"><?= htmlspecialchars(t('packs.collection.retry'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>

                    <template data-template="collection-item">
                        <li class="collection__card">
                            <img class="collection__image" alt="" width="600" height="840" loading="lazy" decoding="async" hidden>
                            <span class="collection__chip rarity-chip" aria-hidden="true"></span>
                            <span class="collection__name"></span>
                            <span class="collection__quantity">&times;1</span>
                        </li>
                    </template>
                </div>
            </section>
        </div>

        <aside class="packs__sidebar" aria-label="<?= htmlspecialchars(t('packs.sidebar.label'), ENT_QUOTES, 'UTF-8') ?>">
            <p class="packs__settings-note"><a class="button button--primary" href="/settings/packs"><?= htmlspecialchars(t('packs.sidebar.settings'), ENT_QUOTES, 'UTF-8') ?></a></p>

            <details class="pack-sidebar__section pack-sidebar__section--odds" id="odds-details" open>
                <summary class="pack-sidebar__title"><?= htmlspecialchars(t('packs.odds.heading'), ENT_QUOTES, 'UTF-8') ?></summary>
                <div class="container">
                    <div class="packs__panel-header">
                        <h2 class="packs__heading" id="odds-heading">
                            <span class="icon" aria-hidden="true">auto_awesome</span>
                            <?= htmlspecialchars(t('packs.odds.heading'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <span class="packs__panel-note"><?= htmlspecialchars(t('packs.odds.note'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="packs__table-wrap">
                        <table class="packs__table">
                            <caption class="visually-hidden"><?= htmlspecialchars(t('packs.odds.caption'), ENT_QUOTES, 'UTF-8') ?></caption>
                            <thead>
                                <tr>
                                    <th scope="col"><?= htmlspecialchars(t('packs.odds.rarity'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th scope="col"><?= htmlspecialchars(t('packs.odds.cards'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th scope="col"><?= htmlspecialchars(t('packs.odds.chance'), ENT_QUOTES, 'UTF-8') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rarities as $rarity): ?>
                                    <tr>
                                        <td class="packs__table-cell--rarity">
                                            <span class="rarity-chip rarity-chip--level-<?= (int) $rarity->getLevel() ?>" aria-hidden="true"><?= htmlspecialchars(strtoupper($rarity->getCode())) ?></span>
                                            <span class="packs__table-rarity"><?= htmlspecialchars($rarity->getName()) ?></span>
                                        </td>
                                        <td class="packs__table-cell--cards"><?= htmlspecialchars(format_number($rarity->getCardCount()), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="packs__table-cell--chance">
                                            <?php if ($rarity->getPercent() > 0.0): ?>
                                                <?= htmlspecialchars(format_percent($rarity->getPercent(), 1), ENT_QUOTES, 'UTF-8') ?>
                                            <?php else: ?>
                                                <span class="packs__chance-none"><?= htmlspecialchars(t('packs.odds.none'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </details>

            <details class="pack-sidebar__section pack-sidebar__section--history" id="history-details" open>
                <summary class="pack-sidebar__title"><?= htmlspecialchars(t('packs.history.summary'), ENT_QUOTES, 'UTF-8') ?></summary>
                <div class="container">
                    <div class="packs__panel-header">
                        <h2 class="packs__heading" id="history-heading">
                            <span class="icon" aria-hidden="true">history</span>
                            <?= htmlspecialchars(t('packs.history.heading'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <span class="packs__panel-note"><?= htmlspecialchars(t('packs.history.note'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <p class="packs__message" data-message="history" role="status"></p>

                    <ol class="packs__history-list" data-history-list role="list">
                        <?php foreach ($history as $opening): ?>
                            <?php $openedAt = $opening->getOpenedAt(); ?>
                            <li class="pack-history__item" data-opening-id="<?= (int) $opening->getId() ?>">
                                <a class="pack-history__link" href="/packs/<?= (int) $opening->getId() ?>">
                                    <time class="pack-history__time" datetime="<?= htmlspecialchars($openedAt->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(format_datetime($openedAt), ENT_QUOTES, 'UTF-8') ?></time>
                                    <span class="pack-history__title"><?= htmlspecialchars(t('packs.history.opening', ['id' => (int) $opening->getId()]), ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                                <ul class="pack-history__cards" role="list">
                                    <?php foreach ($opening->getCards() as $openingCard): ?>
                                        <?php $card = $openingCard->getCard(); ?>
                                        <li class="pack-history__card">
                                            <span class="rarity-chip rarity-chip--level-<?= (int) ($rarityLevels[$card->getRarityCode()] ?? 1) ?>" aria-hidden="true"><?= htmlspecialchars(strtoupper($card->getRarityCode())) ?></span>
                                            <span class="pack-history__card-name"><?= htmlspecialchars($card->getName()) ?></span>
                                            <?php if ($openingCard->isNew()): ?>
                                                <span class="pack-history__new" aria-label="<?= htmlspecialchars(t('common.new_card_label'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(t('common.new'), ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php endforeach; ?>
                    </ol>

                    <button class="button button--secondary packs__load-more" type="button" data-action="load-more" data-next-offset="<?= (int) $historyNextOffset ?>"<?= !$historyHasMore ? ' hidden' : '' ?>><?= htmlspecialchars(t('packs.history.load_more'), ENT_QUOTES, 'UTF-8') ?></button>

                    <template data-template="history-item">
                        <li class="pack-history__item">
                            <a class="pack-history__link" href="">
                                <time class="pack-history__time"></time>
                                <span class="pack-history__title"></span>
                            </a>
                            <ul class="pack-history__cards" role="list"></ul>
                        </li>
                    </template>
                </div>
            </details>
        </aside>
    </div>

    <noscript class="packs__noscript">
        <p><?= htmlspecialchars(t('packs.noscript'), ENT_QUOTES, 'UTF-8') ?></p>
    </noscript>

    <section class="packs__stage" data-stage hidden>
        <div data-live class="visually-hidden" aria-live="polite"></div>
        <div class="packs__stage-backdrop" aria-hidden="true"></div>
        <div class="packs__stage-inner">
            <button class="packs__stage-close" type="button" aria-label="<?= htmlspecialchars(t('packs.stage.close_label'), ENT_QUOTES, 'UTF-8') ?>"></button>
            <div class="packs__reveal"></div>
        </div>
    </section>
</main>
<script type="module" src="/js/packs/index.js"></script>
