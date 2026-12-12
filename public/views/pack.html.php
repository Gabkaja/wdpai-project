    <main class="pack-page">
        <?php $flash = $flash ?? null; ?>
        <?php if ($flash !== null): ?>
            <div class="auth-alert<?= $flash['type'] === 'error' ? ' auth-alert--error' : '' ?>" role="alert">
                <span class="icon" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
                <p class="auth-alert__text"><?= htmlspecialchars(flash_message($flash), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <section class="pack-header" aria-labelledby="pack-title">
            <div class="pack-header__inner container">
                <a href="/packs" class="button button--primary pack-header__back">
                    <span class="icon" aria-hidden="true">arrow_back</span>
                    <?= htmlspecialchars(t('pack.back'), ENT_QUOTES, 'UTF-8') ?>
                </a>
                <h1 class="pack-header__title" id="pack-title"><?= htmlspecialchars(t('pack.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
                <div class="pack-header__meta">
                    <span class="pack-header__meta-item">
                        <span class="icon" aria-hidden="true">schedule</span>
                        <time datetime="<?= htmlspecialchars($opening->getOpenedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars(format_datetime($opening->getOpenedAt()), ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </span>
                </div>
            </div>
        </section>

        <section class="pack-cards" aria-labelledby="cards-heading">
            <div class="container">
                <h2 class="pack-cards__title" id="cards-heading">
                    <span class="icon" aria-hidden="true">playing_cards</span>
                    <?= htmlspecialchars(tn('pack.cards', count($openingCards)), ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <ul class="pack-result__cards" role="list">
                    <?php foreach ($openingCards as $openingCard): ?>
                        <?php
                        $card = $openingCard->getCard();
                        $level = (int) ($rarityLevels[$card->getRarityCode()] ?? 1);
                        $imageUrl = $this->cardImageUrl($card->getImagePath());
                        ?>
                        <li class="pack-result__item">
                            <article class="pack-card pack-card--static pack-card--revealed pack-card--level-<?= $level ?>">
                                <div class="pack-card__inner">
                                    <div class="pack-card__face pack-card__face--back" aria-hidden="true"></div>
                                    <div class="pack-card__face pack-card__face--front">
                                        <?php if ($imageUrl !== null): ?>
                                            <img class="pack-card__image" src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($card->getName(), ENT_QUOTES, 'UTF-8') ?>" width="600" height="840" loading="lazy" decoding="async">
                                        <?php else: ?>
                                            <span class="pack-card__icon icon" aria-hidden="true"><?= htmlspecialchars($card->getIcon(), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <h3 class="pack-card__title"><?= htmlspecialchars($card->getName(), ENT_QUOTES, 'UTF-8') ?></h3>
                                        <span class="pack-card__rarity"><?= htmlspecialchars($card->getRarityName(), ENT_QUOTES, 'UTF-8') ?></span>
                                        <p class="pack-card__desc"><?= htmlspecialchars($card->getDescription(), ENT_QUOTES, 'UTF-8') ?></p>
                                        <?php if ($openingCard->isNew()): ?>
                                            <span class="pack-card__new"><?= htmlspecialchars(t('common.new'), ENT_QUOTES, 'UTF-8') ?><span class="visually-hidden"><?= htmlspecialchars(t('pack.new_hidden'), ENT_QUOTES, 'UTF-8') ?></span></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    </main>
