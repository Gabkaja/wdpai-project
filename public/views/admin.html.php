    <main class="admin">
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

                    <nav class="admin-tabs" aria-label="<?= htmlspecialchars(t('admin.nav.label'), ENT_QUOTES, 'UTF-8') ?>">
                        <a class="admin-tab admin-tab--active" href="#cards">
                            <span class="icon" aria-hidden="true">style</span>
                            <?= htmlspecialchars(t('admin.nav.cards'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <a class="admin-tab" href="#users">
                            <span class="icon" aria-hidden="true">group</span>
                            <?= htmlspecialchars(t('admin.nav.users'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <a class="admin-tab" href="#logs">
                            <span class="icon" aria-hidden="true">receipt_long</span>
                            <?= htmlspecialchars(t('admin.nav.logs'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <a class="admin-tab" href="/admin/bot">
                            <span class="icon" aria-hidden="true">smart_toy</span>
                            <?= htmlspecialchars(t('admin.nav.bot'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </nav>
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
                            <span class="admin-status__value"><?= htmlspecialchars(tn('admin.status.active_cards_count', count($cards)), ENT_QUOTES, 'UTF-8') ?></span>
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

        <section class="admin-section" id="cards" aria-labelledby="cards-heading">
            <div class="admin-section__head">
                <h2 class="admin-section__title" id="cards-heading"><?= htmlspecialchars(t('admin.cards.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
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

        <section class="admin-section" id="users" aria-labelledby="users-heading">
            <div class="admin-section__head">
                <h2 class="admin-section__title" id="users-heading"><?= htmlspecialchars(t('admin.users.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <caption class="visually-hidden"><?= htmlspecialchars(t('admin.users.caption'), ENT_QUOTES, 'UTF-8') ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('common.id'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.username'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.email'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.role'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.points'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <th scope="row"><span class="admin-table__id">#<?= htmlspecialchars(format_number($user->getId()), ENT_QUOTES, 'UTF-8') ?></span></th>
                                <td>
                                    <div class="admin-table__user">
                                        <span class="admin-table__avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr($user->getUsername(), 0, 1))) ?></span>
                                        <span class="admin-table__name"><?= htmlspecialchars($user->getUsername()) ?></span>
                                    </div>
                                </td>
                                <td><span class="admin-table__muted"><?= htmlspecialchars($user->getEmail()) ?></span></td>
                                <td>
                                    <form class="admin-table__role" method="post" action="/admin/users/<?= (int) $user->getId() ?>/role">
                                        <select name="role" aria-label="<?= htmlspecialchars(t('admin.users.role_label', ['username' => $user->getUsername()]), ENT_QUOTES, 'UTF-8') ?>">
                                            <?php foreach ($roles as $role): ?>
                                                <option value="<?= htmlspecialchars($role) ?>"<?= $role === $user->getRole() ? ' selected' : '' ?>>
                                                    <?= htmlspecialchars($role === 'admin' ? t('role.admin') : t('role.viewer'), ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="button button--secondary admin-table__save" type="submit"><?= htmlspecialchars(t('common.save'), ENT_QUOTES, 'UTF-8') ?></button>
                                    </form>
                                </td>
                                <td>
                                    <span class="admin-table__points-value"><?= htmlspecialchars(format_number($user->getPoints()), ENT_QUOTES, 'UTF-8') ?></span>
                                    <form class="admin-table__points" method="post" action="/admin/users/<?= (int) $user->getId() ?>/points">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="number" name="amount" min="-100000" max="100000" step="1" aria-label="<?= htmlspecialchars(t('admin.users.grant_points_label', ['username' => $user->getUsername()]), ENT_QUOTES, 'UTF-8') ?>" required>
                                        <button class="button button--secondary admin-table__save" type="submit"><?= htmlspecialchars(t('admin.users.set'), ENT_QUOTES, 'UTF-8') ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-section" id="logs" aria-labelledby="logs-heading">
            <div class="admin-section__head">
                <h2 class="admin-section__title" id="logs-heading"><?= htmlspecialchars(t('admin.logs.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <caption class="visually-hidden"><?= htmlspecialchars(t('admin.logs.caption'), ENT_QUOTES, 'UTF-8') ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('common.time'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.level'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.user'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.message'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><time class="admin-table__time" datetime="<?= htmlspecialchars($log->getCreatedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars(format_datetime($log->getCreatedAt(), true), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(format_datetime($log->getCreatedAt()), ENT_QUOTES, 'UTF-8') ?></time></td>
                                <td><span class="log-badge log-badge--<?= htmlspecialchars($log->getLevel()) ?>"><?= htmlspecialchars($log->getLevel()) ?></span></td>
                                <td><?= htmlspecialchars($log->getUsername() ?? '-') ?></td>
                                <td><span class="admin-table__message"><?= htmlspecialchars($log->getMessage()) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php
            $lastRun = new DateTimeImmutable($cleanup['lastRun']);
            $nextRun = new DateTimeImmutable($cleanup['nextRun']);
            ?>
            <div class="admin-cleanup">
                <article class="admin-cleanup__item">
                    <span class="admin-cleanup__label"><?= htmlspecialchars(t('admin.cleanup.last_run'), ENT_QUOTES, 'UTF-8') ?></span>
                    <strong class="admin-cleanup__value"><?= htmlspecialchars(format_datetime($lastRun), ENT_QUOTES, 'UTF-8') ?></strong>
                </article>
                <article class="admin-cleanup__item">
                    <span class="admin-cleanup__label"><?= htmlspecialchars(t('admin.cleanup.removed'), ENT_QUOTES, 'UTF-8') ?></span>
                    <strong class="admin-cleanup__value"><?= htmlspecialchars(format_number($cleanup['removed']), ENT_QUOTES, 'UTF-8') ?></strong>
                </article>
                <article class="admin-cleanup__item">
                    <span class="admin-cleanup__label"><?= htmlspecialchars(t('admin.cleanup.next_run'), ENT_QUOTES, 'UTF-8') ?></span>
                    <strong class="admin-cleanup__value"><?= htmlspecialchars(format_datetime($nextRun), ENT_QUOTES, 'UTF-8') ?></strong>
                </article>
            </div>
        </section>
    </main>
