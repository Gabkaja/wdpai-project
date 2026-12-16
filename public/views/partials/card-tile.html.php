<?php
$tileQuantity = $quantity ?? null;
$tileAcquiredAt = $acquiredAt ?? null;
$tileLocked = (bool) ($locked ?? false);
$tileShowDescription = (bool) ($showDescription ?? false);
$tileShowDropChance = (bool) ($showDropChance ?? false);
$tileAcquiredLabel = $tileAcquiredAt !== null ? format_date($tileAcquiredAt, 'short') : null;
$tileDescription = $tileShowDescription ? $card->getDescription() : '';
?>
<li class="card-tile-item">
    <a class="card-tile rarity-<?= htmlspecialchars($card->getRarityCode(), ENT_QUOTES, 'UTF-8') ?><?= $tileLocked ? ' card-tile--locked' : '' ?>" href="/cards/<?= (int) $card->getId() ?>" data-card-preview
        data-card-id="<?= (int) $card->getId() ?>"
        data-card-name="<?= htmlspecialchars($card->getName(), ENT_QUOTES, 'UTF-8') ?>"
        data-card-code="<?= htmlspecialchars($card->getCode(), ENT_QUOTES, 'UTF-8') ?>"
        data-card-icon="<?= htmlspecialchars($card->getIcon(), ENT_QUOTES, 'UTF-8') ?>"
        data-card-rarity="<?= htmlspecialchars($card->getRarityCode(), ENT_QUOTES, 'UTF-8') ?>"
        data-card-rarity-name="<?= htmlspecialchars($card->getRarityName(), ENT_QUOTES, 'UTF-8') ?>"
        data-card-description="<?= htmlspecialchars($card->getDescription(), ENT_QUOTES, 'UTF-8') ?>"
        <?php if ($card->getImageUrl() !== null): ?>data-card-image="<?= htmlspecialchars((string) $card->getImageUrl(), ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>
        <?php if ($tileQuantity !== null): ?>data-card-quantity="<?= (int) $tileQuantity ?>"<?php endif; ?>
        <?php if ($tileAcquiredAt !== null): ?>data-card-acquired="<?= htmlspecialchars($tileAcquiredAt->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>
        <?php if ($tileAcquiredLabel !== null): ?>data-card-acquired-label="<?= htmlspecialchars($tileAcquiredLabel, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>
        <?= $tileLocked ? 'data-card-locked="true"' : '' ?>>
        <span class="card-tile__art">
            <span class="card-tile__code">#<?= htmlspecialchars($card->getCode(), ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($tileQuantity !== null && (int) $tileQuantity > 0): ?>
                <span class="card-tile__quantity"><?= htmlspecialchars(t('js.collection.quantity', ['count' => format_number((int) $tileQuantity)]), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <?php $this->partial('card-art', ['card' => $card]); ?>
            <?php if ($tileLocked): ?>
                <span class="card-tile__lock" aria-hidden="true">
                    <span class="icon">lock</span>
                </span>
            <?php endif; ?>
        </span>
        <span class="card-tile__body">
            <span class="rarity-badge card-tile__rarity"><?= htmlspecialchars($card->getRarityName(), ENT_QUOTES, 'UTF-8') ?></span>
            <h3 class="card-tile__name"><?= htmlspecialchars($card->getName(), ENT_QUOTES, 'UTF-8') ?></h3>
            <?php if ($tileDescription !== ''): ?>
                <span class="card-tile__description"><?= htmlspecialchars($tileDescription, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <?php if ($tileShowDropChance): ?>
                <span class="card-tile__drop">
                    <span class="card-tile__drop-label"><?= htmlspecialchars(t('card.drop_chance'), ENT_QUOTES, 'UTF-8') ?></span>
                    <strong class="card-tile__drop-value"><?= htmlspecialchars(format_percent($card->getDropChance()), ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
            <?php elseif ($tileLocked || $tileAcquiredAt !== null): ?>
                <span class="card-tile__meta">
                    <?php if ($tileLocked): ?>
                        <span class="card-tile__meta-item"><?= htmlspecialchars(t('profile.collection.not_owned'), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php elseif ($tileAcquiredLabel !== null): ?>
                        <span class="card-tile__meta-item"><?= htmlspecialchars(t('profile.collection.acquired', ['date' => $tileAcquiredLabel]), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </span>
            <?php endif; ?>
        </span>
    </a>
</li>
