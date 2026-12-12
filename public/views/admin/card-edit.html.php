<?php
ob_start();
?>
<?php $errors = $errors ?? []; ?>
<section class="admin-section" aria-labelledby="edit-card-heading">
    <div class="admin-section__head">
        <h1 class="admin-section__title" id="edit-card-heading"><?= htmlspecialchars(t('admin.cards.edit_heading'), ENT_QUOTES, 'UTF-8') ?></h1>
        <a class="button button--secondary" href="/admin/cards">
            <span class="icon" aria-hidden="true">arrow_back</span>
            <?= htmlspecialchars(t('admin.cards.back'), ENT_QUOTES, 'UTF-8') ?>
        </a>
    </div>

    <div class="container">
        <?php $this->partial('admin-card-form', [
            'formAction' => '/admin/cards/' . (int) $card->getId(),
            'heading' => t('admin.cards.edit_heading'),
            'submitLabel' => t('admin.cards.update'),
            'submitIcon' => 'save',
            'rarities' => $rarities,
            'errors' => $errors,
            'old' => $old,
            'imageUrl' => $imageUrl ?? null,
        ]); ?>
    </div>
</section>
<script type="module" src="/js/admin/cards.js"></script>
<?php
$content = (string) ob_get_clean();
$this->partial('admin-layout', ['section' => 'cards', 'content' => $content]);
