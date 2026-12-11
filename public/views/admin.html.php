<?php
ob_start();
?>
<?php $flash = $flash ?? null; ?>
<?php if ($flash !== null): ?>
    <div class="auth-alert<?= $flash['type'] === 'error' ? ' auth-alert--error' : '' ?>" role="alert">
        <span class="icon" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
        <p class="auth-alert__text"><?= htmlspecialchars(flash_message($flash), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
<?php endif; ?>
<?php $currentRoleLabel = $currentUser->getRole() === 'admin' ? t('role.admin') : t('role.viewer'); ?>
<section class="admin-hero" aria-labelledby="admin-title">
    <div class="admin-hero__inner">
        <div class="admin-hero__intro">
            <p class="admin-hero__eyebrow">
                <span class="dot dot--sync" aria-hidden="true"></span>
                <?= htmlspecialchars(t('admin.hero.eyebrow'), ENT_QUOTES, 'UTF-8') ?>
                <span class="admin-hero__brand"><?= htmlspecialchars(t('admin.hero.brand'), ENT_QUOTES, 'UTF-8') ?></span>
            </p>

            <h1 class="admin-hero__title" id="admin-title"><?= htmlspecialchars(t('admin.title'), ENT_QUOTES, 'UTF-8') ?></h1>

            <div class="admin-hero__identity">
                <span class="admin-hero__identity-label"><?= htmlspecialchars(t('admin.signed_in_as'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-hero__identity-name"><?= htmlspecialchars($currentUser->getUsername(), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-hero__identity-role"><?= htmlspecialchars($currentRoleLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>

        <ul class="admin-status" role="list">
            <li>
                <span class="pulse" aria-hidden="true"></span>
                <div>
                    <span class="admin-status__label"><?= htmlspecialchars(t('admin.status.kick_api'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="admin-status__value"><?= htmlspecialchars(t('admin.status.connected'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </li>
            <li>
                <span class="icon" aria-hidden="true">settings_suggest</span>
                <div>
                    <span class="admin-status__label"><?= htmlspecialchars(t('admin.status.system'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="admin-status__value"><?= htmlspecialchars(t('admin.status.operational'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </li>
            <li>
                <span class="icon" aria-hidden="true">style</span>
                <div>
                    <span class="admin-status__label"><?= htmlspecialchars(t('admin.status.active_cards'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="admin-status__value"><?= htmlspecialchars(tn('admin.status.active_cards_count', $cardCount), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </li>
            <li>
                <span class="icon" aria-hidden="true">admin_panel_settings</span>
                <div>
                    <span class="admin-status__label"><?= htmlspecialchars(t('admin.status.session_root'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="admin-status__value"><?= htmlspecialchars(t('admin.status.root'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </li>
        </ul>
    </div>
</section>
<?php
$content = (string) ob_get_clean();
$this->partial('admin-layout', ['section' => 'overview', 'content' => $content]);
