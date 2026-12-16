<?php $artImageUrl = $card->getImageUrl(); ?>
<?php $artLoading = $loading ?? 'lazy'; ?>
<?php if ($artImageUrl !== null): ?>
    <img class="card-art card-art--image" src="<?= htmlspecialchars($artImageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($card->getName(), ENT_QUOTES, 'UTF-8') ?>" width="600" height="840" loading="<?= htmlspecialchars($artLoading, ENT_QUOTES, 'UTF-8') ?>" decoding="async">
<?php else: ?>
    <span class="card-art card-art--placeholder" aria-hidden="true">
        <span class="card-art__pattern"></span>
        <span class="card-art__frame"></span>
        <span class="card-art__icon icon"><?= htmlspecialchars($card->getIcon(), ENT_QUOTES, 'UTF-8') ?></span>
        <span class="card-art__bar"></span>
    </span>
<?php endif; ?>
