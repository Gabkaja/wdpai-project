<?php
ob_start();
?>
<h1 class="settings__title"><?= htmlspecialchars(t('settings.account.title'), ENT_QUOTES, 'UTF-8') ?></h1>
<?php $flash = $flash ?? null; ?>
<?php if ($flash !== null): ?>
    <div class="auth-alert<?= $flash['type'] === 'error' ? ' auth-alert--error' : '' ?>" role="alert">
        <span class="icon" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
        <p class="auth-alert__text"><?= htmlspecialchars(flash_message($flash), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
<?php endif; ?>
<?php $accountEmail = trim($currentUser->getEmail()); ?>
<section class="settings-section" aria-labelledby="email-heading">
    <h2 class="settings-section__title" id="email-heading"><?= htmlspecialchars(t('settings.account.email.title'), ENT_QUOTES, 'UTF-8') ?></h2>
    <p class="settings__text"><?= htmlspecialchars(t('settings.account.email.description'), ENT_QUOTES, 'UTF-8') ?></p>
    <?php if ($accountEmail === ''): ?>
        <p class="settings__text"><?= htmlspecialchars(t('settings.account.email.missing'), ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
        <p class="settings__text settings-account__email"><?= htmlspecialchars($accountEmail, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
</section>

<?php $avatarUrl = $avatarUrl ?? null; ?>
<section class="settings-section" aria-labelledby="avatar-heading" data-avatar data-initial="<?= htmlspecialchars(strtoupper(substr($currentUser->getUsername(), 0, 1)), ENT_QUOTES, 'UTF-8') ?>">
    <h2 class="settings-section__title" id="avatar-heading"><?= htmlspecialchars(t('settings.account.avatar.title'), ENT_QUOTES, 'UTF-8') ?></h2>

    <div class="settings-avatar">
        <?php $this->partial('avatar', [
            'username' => $currentUser->getUsername(),
            'avatarPath' => $currentUser->getAvatarPath(),
            'avatarUrl' => $avatarUrl,
            'size' => 'md',
            'preview' => true,
        ]); ?>

        <div class="settings-avatar__controls">
            <span class="packs__label" id="avatar-label"><?= htmlspecialchars(t('settings.account.avatar.title'), ENT_QUOTES, 'UTF-8') ?></span>
            <p class="packs__field-description" id="avatar-hint"><?= htmlspecialchars(t('settings.account.avatar.hint'), ENT_QUOTES, 'UTF-8') ?></p>
            <input class="settings-avatar__file" type="file" id="avatar-file" name="avatar" accept="image/jpeg,image/png,image/webp" aria-labelledby="avatar-label" aria-describedby="avatar-hint">

            <div class="settings-avatar__actions">
                <button class="button button--primary" type="button" data-avatar-upload><?= htmlspecialchars(t('settings.account.avatar.upload'), ENT_QUOTES, 'UTF-8') ?></button>
                <button class="button button--secondary" type="button" data-avatar-remove<?= $avatarUrl === null ? ' hidden' : '' ?>><?= htmlspecialchars(t('settings.account.avatar.remove'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>

            <p class="packs__message" data-status="avatar" role="status" aria-live="polite"></p>
        </div>
    </div>
</section>

<section class="settings-section" aria-labelledby="password-heading">
    <h2 class="settings-section__title" id="password-heading"><?= htmlspecialchars(t('settings.account.password.title'), ENT_QUOTES, 'UTF-8') ?></h2>
    <p class="settings__text"><?= htmlspecialchars(t('settings.account.password.description'), ENT_QUOTES, 'UTF-8') ?></p>

    <form class="settings-form" data-form="password" method="post" action="/api/settings/password">
        <div class="packs__field">
            <label class="packs__label" for="current-password"><?= htmlspecialchars(t('settings.account.password.current'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="password" id="current-password" name="current_password" autocomplete="current-password" required>
        </div>

        <div class="packs__field">
            <label class="packs__label" for="new-password"><?= htmlspecialchars(t('settings.account.password.new'), ENT_QUOTES, 'UTF-8') ?></label>
            <p class="packs__field-description" id="new-password-hint"><?= htmlspecialchars(t('settings.account.password.hint'), ENT_QUOTES, 'UTF-8') ?></p>
            <input type="password" id="new-password" name="new_password" autocomplete="new-password" required minlength="8" aria-describedby="new-password-hint">
        </div>

        <div class="packs__field">
            <label class="packs__label" for="new-password-confirm"><?= htmlspecialchars(t('settings.account.password.confirm'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="password" id="new-password-confirm" name="new_password_confirm" autocomplete="new-password" required minlength="8">
        </div>

        <button class="button button--primary" type="submit"><?= htmlspecialchars(t('settings.account.password.submit'), ENT_QUOTES, 'UTF-8') ?></button>
        <p class="packs__message" data-status="password" role="status" aria-live="polite"></p>
    </form>
</section>

<section class="settings-section" aria-labelledby="kick-heading" data-kick>
    <h2 class="settings-section__title" id="kick-heading"><?= htmlspecialchars(t('settings.account.kick.title'), ENT_QUOTES, 'UTF-8') ?></h2>

    <div class="settings-kick">
        <p class="settings__text" data-kick-status>
            <?php if ($kickAccount !== null): ?>
                <?php $connectedParts = array_pad(explode('{name}', t('settings.account.kick.connected'), 2), 2, ''); ?>
                <?= htmlspecialchars($connectedParts[0], ENT_QUOTES, 'UTF-8') ?><strong data-kick-username><?= htmlspecialchars($kickAccount['kick_username'], ENT_QUOTES, 'UTF-8') ?></strong><?= htmlspecialchars($connectedParts[1], ENT_QUOTES, 'UTF-8') ?>
            <?php else: ?>
                <?= htmlspecialchars(t('settings.account.kick.not_connected'), ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
        </p>

        <div class="settings-kick__actions" data-kick-actions>
            <?php if ($kickAccount !== null): ?>
                <button class="button button--secondary" type="button" data-kick-disconnect><?= htmlspecialchars(t('settings.account.kick.disconnect'), ENT_QUOTES, 'UTF-8') ?></button>
            <?php else: ?>
                <a class="button button--primary" href="/profile/kick/connect"><?= htmlspecialchars(t('settings.account.kick.connect'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
        </div>

        <p class="packs__message" data-status="kick" role="status" aria-live="polite"></p>
    </div>
</section>
<script type="module" src="/js/settings/avatar.js"></script>
<script type="module" src="/js/settings/kick.js"></script>
<script type="module" src="/js/settings/password.js"></script>
<?php
$content = (string) ob_get_clean();
$this->partial('settings-layout', ['section' => 'account', 'content' => $content]);
