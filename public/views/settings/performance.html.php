<?php
ob_start();
?>
<h1 class="settings__title"><?= htmlspecialchars(t('settings.performance.title'), ENT_QUOTES, 'UTF-8') ?></h1>
<p class="settings__text"><?= htmlspecialchars(t('settings.performance.description'), ENT_QUOTES, 'UTF-8') ?></p>
<form class="settings-form" data-form="performance" method="post" action="/api/settings/performance">
    <fieldset class="performance-form__fieldset">
        <legend class="performance-form__legend"><?= htmlspecialchars(t('settings.performance.legend'), ENT_QUOTES, 'UTF-8') ?></legend>
        <div class="performance-switch">
            <input class="performance-switch__input" id="settings-lite-mode" name="lite_mode" type="checkbox" role="switch" aria-describedby="settings-lite-mode-desc"<?= $userSettings->isLiteMode() ? ' checked' : '' ?>>
            <div class="performance-switch__text">
                <label class="performance-switch__title" for="settings-lite-mode"><?= htmlspecialchars(t('settings.performance.lite'), ENT_QUOTES, 'UTF-8') ?></label>
                <p class="performance-switch__desc" id="settings-lite-mode-desc"><?= htmlspecialchars(t('settings.performance.lite_description'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
    </fieldset>
    <p class="packs__message" data-status="performance" role="status" aria-live="polite"></p>
</form>
<script type="module" src="/js/settings/performance.js"></script>
<?php
$content = (string) ob_get_clean();
$this->partial('settings-layout', ['section' => 'performance', 'content' => $content]);
