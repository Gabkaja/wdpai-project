<dialog class="card-preview" data-card-preview-dialog aria-modal="true" aria-labelledby="card-preview-title">
    <div class="card-preview__panel" data-card-preview-panel>
        <button class="icon-button card-preview__close" type="button" data-card-preview-close aria-label="<?= htmlspecialchars(t('card_preview.close'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="icon" aria-hidden="true">close</span>
        </button>
        <div class="card-preview__stage">
            <div class="card-preview__card" data-card-preview-card tabindex="0"></div>
            <p class="card-preview__hint" id="card-preview-hint" data-card-preview-hint hidden></p>
        </div>
        <div class="card-preview__info">
            <span class="rarity-badge card-preview__rarity" data-card-preview-rarity></span>
            <h2 class="card-preview__title" id="card-preview-title" data-card-preview-name></h2>
            <p class="card-preview__description" data-card-preview-description></p>
            <dl class="card-preview__facts" aria-label="<?= htmlspecialchars(t('card_preview.facts_label'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="card-preview__fact" data-card-preview-quantity-row>
                    <dt><?= htmlspecialchars(t('card_preview.quantity'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd data-card-preview-quantity></dd>
                </div>
                <div class="card-preview__fact" data-card-preview-acquired-row>
                    <dt><?= htmlspecialchars(t('card_preview.acquired'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd data-card-preview-acquired></dd>
                </div>
                <div class="card-preview__fact">
                    <dt><?= htmlspecialchars(t('card_preview.code'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd data-card-preview-code></dd>
                </div>
            </dl>
            <a class="button button--primary card-preview__details" data-card-preview-details href="/cards">
                <?= htmlspecialchars(t('card_preview.details'), ENT_QUOTES, 'UTF-8') ?>
            </a>
        </div>
    </div>
</dialog>
