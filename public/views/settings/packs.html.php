<?php
ob_start();
?>
<h1 class="settings__title"><?= htmlspecialchars(t('settings.packs.title'), ENT_QUOTES, 'UTF-8') ?></h1>
<form class="settings-form packs__form" data-form="settings" method="post" action="/api/settings/packs">
    <div class="packs__field packs__field--radios">
        <span class="packs__label"><?= htmlspecialchars(t('settings.packs.reveal_mode'), ENT_QUOTES, 'UTF-8') ?></span>
        <p class="packs__field-description"><?= htmlspecialchars(t('settings.packs.reveal_mode.description'), ENT_QUOTES, 'UTF-8') ?></p>
        <div class="packs__radios" role="radiogroup" aria-label="<?= htmlspecialchars(t('settings.packs.reveal_mode'), ENT_QUOTES, 'UTF-8') ?>">
            <label class="packs__radio">
                <input type="radio" name="reveal_mode" value="auto"<?= $userSettings->getRevealMode() === 'auto' ? ' checked' : '' ?>>
                <span class="packs__radio-title"><?= htmlspecialchars(t('settings.packs.reveal.auto'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="packs__radio-desc"><?= htmlspecialchars(t('settings.packs.reveal.auto_description'), ENT_QUOTES, 'UTF-8') ?></span>
            </label>
            <label class="packs__radio">
                <input type="radio" name="reveal_mode" value="manual"<?= $userSettings->getRevealMode() === 'manual' ? ' checked' : '' ?>>
                <span class="packs__radio-title"><?= htmlspecialchars(t('settings.packs.reveal.manual'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="packs__radio-desc"><?= htmlspecialchars(t('settings.packs.reveal.manual_description'), ENT_QUOTES, 'UTF-8') ?></span>
            </label>
        </div>
    </div>

    <div class="packs__field packs__field--radios">
        <span class="packs__label"><?= htmlspecialchars(t('settings.packs.multi_open'), ENT_QUOTES, 'UTF-8') ?></span>
        <p class="packs__field-description"><?= htmlspecialchars(t('settings.packs.multi_open.description'), ENT_QUOTES, 'UTF-8') ?></p>
        <div class="packs__radios" role="radiogroup" aria-label="<?= htmlspecialchars(t('settings.packs.multi_open'), ENT_QUOTES, 'UTF-8') ?>">
            <label class="packs__radio">
                <input type="radio" name="multi_open_mode" value="queue"<?= $userSettings->getMultiOpenMode() === 'queue' ? ' checked' : '' ?>>
                <span class="packs__radio-title"><?= htmlspecialchars(t('settings.packs.multi.queue'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="packs__radio-desc"><?= htmlspecialchars(t('settings.packs.multi.queue_description'), ENT_QUOTES, 'UTF-8') ?></span>
            </label>
            <label class="packs__radio">
                <input type="radio" name="multi_open_mode" value="all_at_once"<?= $userSettings->getMultiOpenMode() === 'all_at_once' ? ' checked' : '' ?>>
                <span class="packs__radio-title"><?= htmlspecialchars(t('settings.packs.multi.all_at_once'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="packs__radio-desc"><?= htmlspecialchars(t('settings.packs.multi.all_at_once_description'), ENT_QUOTES, 'UTF-8') ?></span>
            </label>
        </div>
    </div>

    <div class="packs__field">
        <label class="packs__label" for="packs-settings-sound"><?= htmlspecialchars(t('settings.packs.sound'), ENT_QUOTES, 'UTF-8') ?></label>
        <p class="packs__field-description"><?= htmlspecialchars(t('settings.packs.sound.description'), ENT_QUOTES, 'UTF-8') ?></p>
        <input class="packs__switch" id="packs-settings-sound" name="sound_enabled" type="checkbox"<?= $userSettings->isSoundEnabled() ? ' checked' : '' ?>>
    </div>

    <div class="packs__field">
        <label class="packs__label" for="packs-settings-volume"><?= htmlspecialchars(t('settings.packs.volume'), ENT_QUOTES, 'UTF-8') ?></label>
        <p class="packs__field-description"><?= htmlspecialchars(t('settings.packs.volume.description'), ENT_QUOTES, 'UTF-8') ?></p>
        <div class="packs__range">
            <input class="packs__range-input" id="packs-settings-volume" name="sound_volume" type="range" min="0" max="100" value="<?= (int) $userSettings->getSoundVolume() ?>">
            <output class="packs__range-output" for="packs-settings-volume"><?= (int) $userSettings->getSoundVolume() ?></output>
        </div>
    </div>

    <button class="button button--primary" type="submit"><?= htmlspecialchars(t('settings.packs.submit'), ENT_QUOTES, 'UTF-8') ?></button>
    <p class="packs__message" data-status="settings" role="status" aria-live="polite"></p>
</form>
<script type="module" src="/js/settings/pack-settings.js"></script>
<?php
$content = (string) ob_get_clean();
$this->partial('settings-layout', ['section' => 'packs', 'content' => $content]);
