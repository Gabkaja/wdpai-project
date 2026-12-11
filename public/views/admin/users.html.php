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
<section class="admin-section" aria-labelledby="users-heading">
    <div class="admin-section__head">
        <h1 class="admin-section__title" id="users-heading"><?= htmlspecialchars(t('admin.users.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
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
                            <?php $isSelf = $currentUser !== null && $user->getId() === $currentUser->getId(); ?>
                            <form class="admin-table__role" method="post" action="/admin/users/<?= (int) $user->getId() ?>/role">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="return_query" value="<?= htmlspecialchars($returnQuery, ENT_QUOTES, 'UTF-8') ?>">
                                <select name="role" aria-label="<?= htmlspecialchars(t('admin.users.role_label', ['username' => $user->getUsername()]), ENT_QUOTES, 'UTF-8') ?>"<?= $isSelf ? ' disabled aria-describedby="own-role-hint-' . (int) $user->getId() . '"' : '' ?>>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= htmlspecialchars($role) ?>"<?= $role === $user->getRole() ? ' selected' : '' ?>>
                                            <?= htmlspecialchars($role === 'admin' ? t('role.admin') : t('role.viewer'), ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button button--secondary admin-table__save" type="submit"<?= $isSelf ? ' disabled' : '' ?>><?= htmlspecialchars(t('common.save'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                            <?php if ($isSelf): ?>
                                <p class="admin-table__muted" id="own-role-hint-<?= (int) $user->getId() ?>"><?= htmlspecialchars(t('admin.users.own_role_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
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
<?php
$content = (string) ob_get_clean();
$this->partial('admin-layout', ['section' => 'users', 'content' => $content]);
