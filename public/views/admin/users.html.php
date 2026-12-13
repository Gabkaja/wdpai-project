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
<?php
$filterUrl = static function (string $value) use ($query): string {
    $params = [];

    if ($query !== null) {
        $params['q'] = $query;
    }

    if ($value !== 'all') {
        $params['role'] = $value;
    }

    return $params === [] ? '/admin/users' : '/admin/users?' . http_build_query($params);
};
$pageUrl = static function (int $target) use ($query, $role): string {
    $params = [];

    if ($query !== null) {
        $params['q'] = $query;
    }

    if ($role !== 'all') {
        $params['role'] = $role;
    }

    if ($target > 1) {
        $params['page'] = $target;
    }

    return $params === [] ? '/admin/users' : '/admin/users?' . http_build_query($params);
};
?>
<section class="admin-section" aria-labelledby="users-heading">
    <div class="admin-section__head">
        <h1 class="admin-section__title" id="users-heading"><?= htmlspecialchars(t('admin.users.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
    </div>

    <div class="admin-users-controls">
        <form class="search" role="search" action="/admin/users" method="get" data-live-search>
            <label class="visually-hidden" for="admin-users-search"><?= htmlspecialchars(t('admin.users.search_label'), ENT_QUOTES, 'UTF-8') ?></label>
            <span class="icon search__icon" aria-hidden="true">search</span>
            <input class="search__input" type="search" id="admin-users-search" name="q" value="<?= htmlspecialchars($query ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(t('admin.users.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($role !== 'all'): ?>
                <input type="hidden" name="role" value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
        </form>

        <div class="filters" role="group" aria-label="<?= htmlspecialchars(t('admin.users.filters_label'), ENT_QUOTES, 'UTF-8') ?>" data-live-search-results="admin-user-filters">
            <a class="pill" href="<?= htmlspecialchars($filterUrl('all'), ENT_QUOTES, 'UTF-8') ?>"<?= $role === 'all' ? ' aria-current="true"' : '' ?>><?= htmlspecialchars(t('admin.users.filter.all'), ENT_QUOTES, 'UTF-8') ?></a>
            <a class="pill" href="<?= htmlspecialchars($filterUrl('viewer'), ENT_QUOTES, 'UTF-8') ?>"<?= $role === 'viewer' ? ' aria-current="true"' : '' ?>><?= htmlspecialchars(t('admin.users.filter.viewer'), ENT_QUOTES, 'UTF-8') ?></a>
            <a class="pill" href="<?= htmlspecialchars($filterUrl('admin'), ENT_QUOTES, 'UTF-8') ?>"<?= $role === 'admin' ? ' aria-current="true"' : '' ?>><?= htmlspecialchars(t('admin.users.filter.admin'), ENT_QUOTES, 'UTF-8') ?></a>
        </div>

        <p class="pool-metric">
            <span class="icon" aria-hidden="true">group</span>
            <span data-live-search-count><?= htmlspecialchars(tn('admin.users.results', $totalUsers), ENT_QUOTES, 'UTF-8') ?></span>
        </p>
    </div>

    <div data-live-search-results="admin-user-results">
        <?php if ($users === []): ?>
            <div class="admin-users-empty">
                <p class="catalog__empty"><?= htmlspecialchars(t('admin.users.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <a class="button button--secondary" href="/admin/users"><?= htmlspecialchars(t('admin.users.clear_filters'), ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <caption class="visually-hidden"><?= htmlspecialchars(t('admin.users.caption'), ENT_QUOTES, 'UTF-8') ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('common.id'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.username'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.users.logs'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.email'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.role'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.users.registered'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.points'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <th scope="row"><span class="admin-table__id">#<?= htmlspecialchars(format_number($user->getId()), ENT_QUOTES, 'UTF-8') ?></span></th>
                                <td>
                                    <div class="admin-table__user">
                                        <?php $this->partial('avatar', [
                                            'username' => $user->getUsername(),
                                            'avatarPath' => $user->getAvatarPath(),
                                            'avatarUrl' => $this->avatarUrl($user->getAvatarPath()),
                                            'size' => 'sm',
                                        ]); ?>
                                        <a class="admin-table__name admin-table__name--link" href="/users/<?= (int) $user->getId() ?>"><?= htmlspecialchars($user->getUsername(), ENT_QUOTES, 'UTF-8') ?></a>
                                    </div>
                                </td>
                                <td>
                                    <a class="admin-table__action admin-table__action--edit" href="/admin/logs?user_id=<?= (int) $user->getId() ?>"><?= htmlspecialchars(t('admin.users.logs'), ENT_QUOTES, 'UTF-8') ?></a>
                                </td>
                                <td><span class="admin-table__muted"><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <?php $isSelf = $currentUser !== null && $user->getId() === $currentUser->getId(); ?>
                                    <form class="admin-table__role" method="post" action="/admin/users/<?= (int) $user->getId() ?>/role">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="return_query" value="<?= htmlspecialchars($returnQuery, ENT_QUOTES, 'UTF-8') ?>">
                                        <select name="role" aria-label="<?= htmlspecialchars(t('admin.users.role_label', ['username' => $user->getUsername()]), ENT_QUOTES, 'UTF-8') ?>"<?= $isSelf ? ' disabled aria-describedby="own-role-hint-' . (int) $user->getId() . '"' : '' ?>>
                                            <?php foreach ($roles as $roleOption): ?>
                                                <option value="<?= htmlspecialchars($roleOption) ?>"<?= $roleOption === $user->getRole() ? ' selected' : '' ?>>
                                                    <?= htmlspecialchars($roleOption === 'admin' ? t('role.admin') : t('role.viewer'), ENT_QUOTES, 'UTF-8') ?>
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
                                    <time class="admin-table__time" datetime="<?= htmlspecialchars($user->getCreatedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars(format_datetime($user->getCreatedAt()), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(format_date($user->getCreatedAt(), 'short'), ENT_QUOTES, 'UTF-8') ?></time>
                                </td>
                                <td>
                                    <div class="admin-table__points-list">
                                        <span class="admin-table__points-value"><?= htmlspecialchars(format_number($user->getPoints()), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="admin-table__muted"><?= htmlspecialchars(t('common.kick_points'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars(format_number($user->getKickPoints()), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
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

            <?php if ($pageCount > 1): ?>
                <nav class="pagination admin-users-pagination" aria-label="<?= htmlspecialchars(t('admin.users.pagination_label'), ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($page > 1): ?>
                        <a class="pagination__link pagination__link--arrow" href="<?= htmlspecialchars($pageUrl($page - 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('admin.users.prev_page'), ENT_QUOTES, 'UTF-8') ?>">
                            <span class="icon" aria-hidden="true">chevron_left</span>
                        </a>
                    <?php else: ?>
                        <span class="pagination__link pagination__link--arrow pagination__link--disabled" aria-disabled="true" aria-label="<?= htmlspecialchars(t('admin.users.prev_page'), ENT_QUOTES, 'UTF-8') ?>">
                            <span class="icon" aria-hidden="true">chevron_left</span>
                        </span>
                    <?php endif; ?>

                    <span class="pagination__link" aria-current="page"><?= htmlspecialchars(t('admin.users.page_of', ['page' => format_number($page), 'pages' => format_number($pageCount)]), ENT_QUOTES, 'UTF-8') ?></span>

                    <?php if ($page < $pageCount): ?>
                        <a class="pagination__link pagination__link--arrow" href="<?= htmlspecialchars($pageUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('admin.users.next_page'), ENT_QUOTES, 'UTF-8') ?>">
                            <span class="icon" aria-hidden="true">chevron_right</span>
                        </a>
                    <?php else: ?>
                        <span class="pagination__link pagination__link--arrow pagination__link--disabled" aria-disabled="true" aria-label="<?= htmlspecialchars(t('admin.users.next_page'), ENT_QUOTES, 'UTF-8') ?>">
                            <span class="icon" aria-hidden="true">chevron_right</span>
                        </span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <p class="visually-hidden" role="status" aria-live="polite" aria-atomic="true" data-live-search-announcer></p>
</section>
<?php
$content = (string) ob_get_clean();
$this->partial('admin-layout', ['section' => 'users', 'content' => $content]);
