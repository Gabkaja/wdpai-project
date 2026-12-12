<?php
$errors = $errors ?? [];
$imageUrl = $imageUrl ?? null;
$old = array_merge([
    'name' => '',
    'code' => '',
    'rarity' => '',
    'drop_chance' => '',
    'icon' => '',
    'description' => '',
], $old ?? []);
?>
<form class="admin-form" method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data" data-card-form>
    <fieldset class="admin-form__fieldset">
        <legend class="visually-hidden"><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></legend>

        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="admin-form__grid">
            <div class="admin-form__field<?= isset($errors['name']) ? ' admin-form__field--error' : '' ?>">
                <label for="card-name"><?= htmlspecialchars(t('common.name'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="text" id="card-name" name="name" maxlength="100" value="<?= htmlspecialchars($old['name'], ENT_QUOTES, 'UTF-8') ?>"<?= isset($errors['name']) ? ' aria-describedby="card-name-error" aria-invalid="true"' : '' ?> required>
                <?php if (isset($errors['name'])): ?>
                    <span class="admin-form__error" id="card-name-error" role="alert"><?= htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="admin-form__field<?= isset($errors['code']) ? ' admin-form__field--error' : '' ?>">
                <label for="card-code"><?= htmlspecialchars(t('admin.cards.code'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="text" id="card-code" name="code" maxlength="20" pattern="[A-Za-z0-9-]+" value="<?= htmlspecialchars($old['code'], ENT_QUOTES, 'UTF-8') ?>"<?= isset($errors['code']) ? ' aria-describedby="card-code-error" aria-invalid="true"' : '' ?> required>
                <?php if (isset($errors['code'])): ?>
                    <span class="admin-form__error" id="card-code-error" role="alert"><?= htmlspecialchars($errors['code'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="admin-form__field<?= isset($errors['rarity']) ? ' admin-form__field--error' : '' ?>">
                <label for="card-rarity"><?= htmlspecialchars(t('common.rarity'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="card-rarity" name="rarity"<?= isset($errors['rarity']) ? ' aria-describedby="card-rarity-error" aria-invalid="true"' : '' ?> required>
                    <?php foreach ($rarities as $rarity): ?>
                        <option value="<?= htmlspecialchars($rarity->getCode()) ?>"<?= $old['rarity'] === $rarity->getCode() ? ' selected' : '' ?>><?= htmlspecialchars($rarity->getName()) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['rarity'])): ?>
                    <span class="admin-form__error" id="card-rarity-error" role="alert"><?= htmlspecialchars($errors['rarity'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="admin-form__field<?= isset($errors['drop_chance']) ? ' admin-form__field--error' : '' ?>">
                <label for="card-drop"><?= htmlspecialchars(t('admin.cards.drop_chance_percent'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="number" id="card-drop" name="drop_chance" min="0" max="100" step="0.01" value="<?= htmlspecialchars($old['drop_chance'], ENT_QUOTES, 'UTF-8') ?>"<?= isset($errors['drop_chance']) ? ' aria-describedby="card-drop-error" aria-invalid="true"' : '' ?> required>
                <?php if (isset($errors['drop_chance'])): ?>
                    <span class="admin-form__error" id="card-drop-error" role="alert"><?= htmlspecialchars($errors['drop_chance'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="admin-form__field<?= isset($errors['icon']) ? ' admin-form__field--error' : '' ?>">
                <label for="card-icon"><?= htmlspecialchars(t('admin.cards.icon'), ENT_QUOTES, 'UTF-8') ?></label>
                <div class="admin-form__icon-row">
                    <input type="text" id="card-icon" name="icon" maxlength="50" pattern="[a-z0-9_]+" value="<?= htmlspecialchars($old['icon'], ENT_QUOTES, 'UTF-8') ?>" data-icon-input<?= isset($errors['icon']) ? ' aria-describedby="card-icon-error" aria-invalid="true"' : '' ?> required>
                    <span class="admin-form__icon-preview icon" aria-hidden="true" data-icon-preview><?= htmlspecialchars($old['icon'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <?php if (isset($errors['icon'])): ?>
                    <span class="admin-form__error" id="card-icon-error" role="alert"><?= htmlspecialchars($errors['icon'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-form__field<?= isset($errors['image']) ? ' admin-form__field--error' : '' ?>">
            <label for="card-image"><?= htmlspecialchars(t('admin.cards.image'), ENT_QUOTES, 'UTF-8') ?></label>
            <p class="admin-form__hint" id="card-image-hint"><?= htmlspecialchars(t('admin.cards.image_hint'), ENT_QUOTES, 'UTF-8') ?></p>
            <input class="admin-form__file" type="file" id="card-image" name="image" accept="image/jpeg,image/png,image/webp" data-image-input<?= isset($errors['image']) ? ' aria-describedby="card-image-hint card-image-error" aria-invalid="true"' : ' aria-describedby="card-image-hint"' ?>>
            <div class="admin-form__image-preview" data-image-preview>
                <?php if ($imageUrl !== null): ?>
                    <img class="admin-form__image" src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" width="600" height="840" loading="lazy" decoding="async">
                <?php endif; ?>
            </div>
            <?php if ($imageUrl !== null): ?>
                <label class="admin-form__checkbox">
                    <input type="checkbox" name="remove_image" value="1" data-image-remove>
                    <?= htmlspecialchars(t('admin.cards.image_remove'), ENT_QUOTES, 'UTF-8') ?>
                </label>
            <?php endif; ?>
            <?php if (isset($errors['image'])): ?>
                <span class="admin-form__error" id="card-image-error" role="alert"><?= htmlspecialchars($errors['image'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="admin-form__field<?= isset($errors['description']) ? ' admin-form__field--error' : '' ?>">
            <label for="card-description"><?= htmlspecialchars(t('admin.cards.description'), ENT_QUOTES, 'UTF-8') ?></label>
            <textarea id="card-description" name="description" rows="4"<?= isset($errors['description']) ? ' aria-describedby="card-description-error" aria-invalid="true"' : '' ?> required><?= htmlspecialchars($old['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
            <?php if (isset($errors['description'])): ?>
                <span class="admin-form__error" id="card-description-error" role="alert"><?= htmlspecialchars($errors['description'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <button class="button button--primary" type="submit">
            <span class="icon" aria-hidden="true"><?= htmlspecialchars($submitIcon, ENT_QUOTES, 'UTF-8') ?></span>
            <?= htmlspecialchars($submitLabel, ENT_QUOTES, 'UTF-8') ?>
        </button>
    </fieldset>
</form>
