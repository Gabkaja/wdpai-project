<?php
ob_start();
?>
<h1 class="settings__title"><?= htmlspecialchars(t('settings.privacy.title'), ENT_QUOTES, 'UTF-8') ?></h1>
<p class="settings__text"><?= htmlspecialchars(t('settings.privacy.description'), ENT_QUOTES, 'UTF-8') ?></p>
<form class="settings-form" data-form="privacy" method="post" action="/api/settings/privacy">
    <fieldset class="privacy-form__fieldset">
        <legend class="privacy-form__legend"><?= htmlspecialchars(t('settings.privacy.legend'), ENT_QUOTES, 'UTF-8') ?></legend>
        <div class="packs__radios">
            <label class="packs__radio">
                <input type="radio" name="collection_visibility" value="public" aria-describedby="collection-visibility-public"<?= $userSettings->getCollectionVisibility() === 'public' ? ' checked' : '' ?>>
                <span class="packs__radio-title"><?= htmlspecialchars(t('settings.privacy.public'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="packs__radio-desc" id="collection-visibility-public"><?= htmlspecialchars(t('settings.privacy.public.description'), ENT_QUOTES, 'UTF-8') ?></span>
            </label>
            <label class="packs__radio">
                <input type="radio" name="collection_visibility" value="private" aria-describedby="collection-visibility-private"<?= $userSettings->getCollectionVisibility() === 'private' ? ' checked' : '' ?>>
                <span class="packs__radio-title"><?= htmlspecialchars(t('settings.privacy.private'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="packs__radio-desc" id="collection-visibility-private"><?= htmlspecialchars(t('settings.privacy.private.description'), ENT_QUOTES, 'UTF-8') ?></span>
            </label>
        </div>
    </fieldset>
    <p class="packs__message" data-status="privacy" role="status" aria-live="polite"></p>
</form>
<p class="privacy-form__profile"><a href="/users/<?= (int) $userId ?>"><?= htmlspecialchars(t('settings.privacy.view_profile'), ENT_QUOTES, 'UTF-8') ?></a></p>
<script type="module" src="/js/settings/privacy.js"></script>
<?php
$content = (string) ob_get_clean();
$this->partial('settings-layout', ['section' => 'privacy', 'content' => $content]);
