<ul class="card-grid" role="list">
    <?php foreach ($cards as $card): ?>
        <?php $imageUrl = $this->cardImageUrl($card->getImagePath()); ?>
        <li>
            <article class="card rarity-<?= htmlspecialchars($card->getRarityCode()) ?>" data-rarity="<?= htmlspecialchars($card->getRarityCode()) ?>">
                <div class="card__media">
                    <span class="card__code">#<?= htmlspecialchars($card->getCode()) ?></span>
                    <?php if ($imageUrl !== null): ?>
                        <img class="card__image" src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($card->getName(), ENT_QUOTES, 'UTF-8') ?>" width="600" height="840" loading="lazy" decoding="async">
                    <?php else: ?>
                        <span class="card__icon">
                            <span class="icon" aria-hidden="true"><?= htmlspecialchars($card->getIcon()) ?></span>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="card__body">
                    <div class="card__content">
                        <div class="card__heading">
                            <h3 class="card__title">
                                <a class="card__link" href="/cards/<?= (int) $card->getId() ?>"><?= htmlspecialchars($card->getName()) ?></a>
                            </h3>
                            <span class="rarity-badge"><?= htmlspecialchars(ucfirst($card->getRarityCode())) ?></span>
                        </div>
                        <p class="card__description"><?= htmlspecialchars($card->getDescription()) ?></p>
                    </div>

                    <p class="card__drop">
                        <span class="card__drop-label"><?= htmlspecialchars(t('card.drop_chance'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="card__drop-value"><?= htmlspecialchars(format_percent($card->getDropChance()), ENT_QUOTES, 'UTF-8') ?></span>
                    </p>
                </div>
            </article>
        </li>
    <?php endforeach; ?>
</ul>
