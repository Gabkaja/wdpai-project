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
<section class="admin-section" aria-labelledby="cards-heading">
    <div class="admin-section__head">
        <h1 class="admin-section__title" id="cards-heading"><?= htmlspecialchars(t('admin.cards.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
        <a class="button button--primary" href="#add-card">
            <span class="icon" aria-hidden="true">add_circle</span>
            <?= htmlspecialchars(t('admin.cards.add'), ENT_QUOTES, 'UTF-8') ?>
        </a>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <caption class="visually-hidden"><?= htmlspecialchars(t('admin.cards.heading'), ENT_QUOTES, 'UTF-8') ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?= htmlspecialchars(t('common.id'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th scope="col"><?= htmlspecialchars(t('common.name'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th scope="col"><?= htmlspecialchars(t('common.rarity'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th scope="col"><?= htmlspecialchars(t('common.drop_chance'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th scope="col"><?= htmlspecialchars(t('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cards as $card): ?>
                    <tr class="rarity-<?= htmlspecialchars($card->getRarityCode()) ?>">
                        <th scope="row"><span class="admin-table__id">#<?= htmlspecialchars($card->getCode()) ?></span></th>
                        <td>
                            <div class="admin-table__card">
                                <span class="admin-table__icon">
                                    <span class="icon" aria-hidden="true"><?= htmlspecialchars($card->getIcon()) ?></span>
                                </span>
                                <span class="admin-table__name">
                                    <?= htmlspecialchars($card->getName()) ?>
                                    <?php if ($card->getRarityCode() === 'legendary'): ?>
                                        <span class="icon admin-table__star" aria-hidden="true">star</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </td>
                        <td><span class="rarity-badge"><?= htmlspecialchars($card->getRarityName()) ?></span></td>
                        <td><span class="admin-table__value"><?= htmlspecialchars(format_percent($card->getDropChance(), 1), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                            <div class="admin-table__actions">
                                <button class="admin-table__action admin-table__action--edit" type="button"><?= htmlspecialchars(t('common.edit'), ENT_QUOTES, 'UTF-8') ?></button>
                                <form method="post" action="/admin/cards/<?= (int) $card->getId() ?>/delete">
                                    <button class="admin-table__action admin-table__action--delete" type="submit"><?= htmlspecialchars(t('common.delete'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <form class="admin-form" id="add-card" method="post" action="/admin/cards" enctype="multipart/form-data">
        <fieldset class="admin-form__fieldset">
            <legend class="admin-form__legend"><?= htmlspecialchars(t('admin.cards.add_heading'), ENT_QUOTES, 'UTF-8') ?></legend>

            <div class="admin-form__grid">
                <div>
                    <label for="card-name"><?= htmlspecialchars(t('common.name'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="text" id="card-name" name="name" required>
                </div>

                <div>
                    <label for="card-rarity"><?= htmlspecialchars(t('common.rarity'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select id="card-rarity" name="rarity" required>
                        <?php foreach ($rarities as $rarity): ?>
                            <option value="<?= htmlspecialchars($rarity->getCode()) ?>"><?= htmlspecialchars($rarity->getName()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="card-drop"><?= htmlspecialchars(t('admin.cards.drop_chance_percent'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="number" id="card-drop" name="drop_chance" min="0" max="100" step="0.1" required>
                </div>

                <div>
                    <label for="card-image"><?= htmlspecialchars(t('admin.cards.artwork'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="file" id="card-image" name="image" accept="image/*">
                </div>
            </div>

            <div>
                <label for="card-lore"><?= htmlspecialchars(t('admin.cards.lore'), ENT_QUOTES, 'UTF-8') ?></label>
                <textarea id="card-lore" name="lore" rows="4"></textarea>
            </div>

            <button class="button button--primary" type="submit">
                <span class="icon" aria-hidden="true">add_circle</span>
                <?= htmlspecialchars(t('admin.cards.add'), ENT_QUOTES, 'UTF-8') ?>
            </button>
        </fieldset>
    </form>
</section>
<?php
$content = (string) ob_get_clean();
$this->partial('admin-layout', ['section' => 'cards', 'content' => $content]);
