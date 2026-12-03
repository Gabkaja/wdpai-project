    <main class="stack">
        <section class="stream-banner" aria-labelledby="about-title">
            <div class="stream-banner__inner">
                <div class="stream-banner__info">
                    <div class="stream-banner__tags">
                        <span class="badge badge--live">
                            <span class="pulse" aria-hidden="true"></span>
                            <?= htmlspecialchars(t('about.badge'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="badge badge--category"><?= htmlspecialchars(t('about.badge.season'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <h1 class="stream-banner__title" id="about-title"><?= htmlspecialchars(t('about.heading'), ENT_QUOTES, 'UTF-8') ?></h1>

                    <ul class="stream-banner__status" role="list">
                        <li class="is-accent">
                            <span class="icon" aria-hidden="true">sensors</span>
                            <span><?= htmlspecialchars(t('about.status.chat'), ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                        <li>
                            <span class="icon" aria-hidden="true">bolt</span>
                            <span><?= htmlspecialchars(t('about.status.sync'), ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                        <li>
                            <span class="icon" aria-hidden="true">groups</span>
                            <span><?= htmlspecialchars(t('about.status.pool'), ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                    </ul>
                </div>

                <div class="stream-banner__stats">
                    <div class="viewer-count">
                        <span class="viewer-count__icon">
                            <span class="icon" aria-hidden="true">inventory_2</span>
                        </span>
                        <div>
                            <strong class="viewer-count__value"><?= format_number((int) $cardCount) ?></strong>
                            <span class="viewer-count__label"><?= htmlspecialchars(tn('about.cards_in_catalog', (int) $cardCount), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <p class="stream-banner__server">
                        <span class="dot dot--sync" aria-hidden="true"></span>
                        <?= htmlspecialchars($edition) ?>
                    </p>
                </div>
            </div>
        </section>

        <section class="catalog" aria-labelledby="how-heading">
            <h2 id="how-heading"><?= htmlspecialchars(t('about.how_title'), ENT_QUOTES, 'UTF-8') ?></h2>

            <ul class="card-grid" role="list">
                <?php foreach ($features as $feature): ?>
                    <li>
                        <article class="card rarity-<?= htmlspecialchars($feature['rarity']) ?>">
                            <div class="card__media">
                                <span class="card__icon">
                                    <span class="icon" aria-hidden="true"><?= htmlspecialchars($feature['icon']) ?></span>
                                </span>
                            </div>

                            <div class="card__body">
                                <div class="card__content">
                                    <div class="card__heading">
                                        <h3 class="card__title"><?= htmlspecialchars($feature['title']) ?></h3>
                                    </div>
                                    <p class="card__description"><?= htmlspecialchars($feature['description']) ?></p>
                                </div>
                            </div>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p>
                <a class="button button--primary" href="/"><?= htmlspecialchars(t('about.cta'), ENT_QUOTES, 'UTF-8') ?></a>
            </p>
        </section>
    </main>
