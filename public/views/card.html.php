    <main class="card-detail">
        <nav class="breadcrumb" aria-label="<?= htmlspecialchars(t('card.breadcrumb_label'), ENT_QUOTES, 'UTF-8') ?>">
            <ol>
                <li><a href="/"><?= htmlspecialchars(t('nav.catalog'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a href="/cards"><?= htmlspecialchars(t('cards.heading'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li aria-current="page"><?= htmlspecialchars($card->getName()) ?></li>
            </ol>
        </nav>

        <?php $imageUrl = $this->cardImageUrl($card->getImagePath()); ?>
        <article class="card-detail__panel rarity-<?= htmlspecialchars($card->getRarityCode()) ?>">
            <div class="card-detail__media">
                <span class="card-detail__code">#<?= htmlspecialchars($card->getCode()) ?></span>
                <span class="card-detail__rarity"><?= htmlspecialchars($card->getRarityName()) ?></span>
                <?php if ($imageUrl !== null): ?>
                    <img class="card-detail__image" src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($card->getName(), ENT_QUOTES, 'UTF-8') ?>" width="600" height="840" decoding="async">
                <?php else: ?>
                    <span class="card-detail__icon">
                        <span class="icon" aria-hidden="true"><?= htmlspecialchars($card->getIcon()) ?></span>
                    </span>
                <?php endif; ?>
            </div>

            <div class="card-detail__body">
                <div class="card-detail__tags">
                    <span class="badge badge--live">
                        <span class="pulse" aria-hidden="true"></span>
                        <?= htmlspecialchars(t('card.badge.live_drop'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span class="badge badge--category"><?= htmlspecialchars(t('season.genesis'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <h1 class="card-detail__title"><?= htmlspecialchars($card->getName()) ?></h1>
                <p class="card-detail__description"><?= htmlspecialchars($card->getDescription()) ?></p>

                <dl class="card-detail__stats">
                    <div class="card-detail__stat">
                        <dt><?= htmlspecialchars(t('card.drop_chance'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd><?= htmlspecialchars(format_percent($card->getDropChance()), ENT_QUOTES, 'UTF-8') ?></dd>
                        <span class="progress__track">
                            <span class="progress__bar" style="width: <?= (float) $card->getDropChance() ?>%"></span>
                        </span>
                    </div>
                    <div class="card-detail__stat">
                        <dt><?= htmlspecialchars(t('card.rarity'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd><?= htmlspecialchars($card->getRarityName()) ?></dd>
                    </div>
                    <div class="card-detail__stat">
                        <dt><?= htmlspecialchars(t('card.code'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd>#<?= htmlspecialchars($card->getCode()) ?></dd>
                    </div>
                </dl>

                <div class="card-detail__actions">
                    <a class="button button--primary" href="/cards">
                        <span class="icon" aria-hidden="true">grid_view</span>
                        <?= htmlspecialchars(t('card.browse_catalog'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <a class="button button--secondary" href="/profile">
                        <span class="icon" aria-hidden="true">style</span>
                        <?= htmlspecialchars(t('card.view_in_collection'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>

                <p class="card-detail__note">
                    <span class="icon" aria-hidden="true">info</span>
                    <?= htmlspecialchars(t('card.note'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
        </article>

        <section class="card-detail__facts" aria-labelledby="drop-details-heading">
            <h2 class="visually-hidden" id="drop-details-heading"><?= htmlspecialchars(t('card.drop_details'), ENT_QUOTES, 'UTF-8') ?></h2>

            <ul class="card-detail__fact-list" role="list">
                <li class="card-detail__fact">
                    <span class="icon" aria-hidden="true">sensors</span>
                    <div>
                        <strong><?= htmlspecialchars(t('card.fact.sync_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <span><?= htmlspecialchars(t('card.fact.sync_text'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </li>
                <li class="card-detail__fact">
                    <span class="icon" aria-hidden="true">verified</span>
                    <div>
                        <strong><?= htmlspecialchars(t('card.fact.mint_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <span><?= htmlspecialchars(t('card.fact.mint_text'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </li>
                <li class="card-detail__fact">
                    <span class="icon" aria-hidden="true">swap_horiz</span>
                    <div>
                        <strong><?= htmlspecialchars(t('card.fact.trade_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                        <span><?= htmlspecialchars(t('card.fact.trade_text'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </li>
            </ul>
        </section>
    </main>
