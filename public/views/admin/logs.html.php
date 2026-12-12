<?php
ob_start();

$filters = $filters ?? [];
$logs = $logs ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$pageCount = $pageCount ?? 1;
$levelCounts = $levelCounts ?? ['info' => 0, 'warning' => 0, 'error' => 0];
$allCount = $allCount ?? array_sum($levelCounts);
$selectedUser = $selectedUser ?? null;

$baseParams = [];

foreach (['user', 'user_id', 'level', 'q', 'from', 'to'] as $key) {
    if (isset($filters[$key]) && $filters[$key] !== null && $filters[$key] !== '') {
        $baseParams[$key] = $filters[$key];
    }
}

$logsUrl = static function (array $params): string {
    return $params === [] ? '/admin/logs' : '/admin/logs?' . http_build_query($params);
};

$levelUrl = static function (?string $level) use ($baseParams, $logsUrl): string {
    $params = $baseParams;

    if ($level === null) {
        unset($params['level']);
    } else {
        $params['level'] = $level;
    }

    return $logsUrl($params);
};

$pageUrl = static function (int $target) use ($baseParams, $logsUrl): string {
    $params = $baseParams;

    if ($target > 1) {
        $params['page'] = $target;
    } else {
        unset($params['page']);
    }

    return $logsUrl($params);
};

$levelChips = [
    ['value' => null, 'label' => t('admin.logs.level.all'), 'count' => $allCount],
    ['value' => 'info', 'label' => t('admin.logs.level.info'), 'count' => $levelCounts['info'] ?? 0],
    ['value' => 'warning', 'label' => t('admin.logs.level.warning'), 'count' => $levelCounts['warning'] ?? 0],
    ['value' => 'error', 'label' => t('admin.logs.level.error'), 'count' => $levelCounts['error'] ?? 0],
];
?>
<?php $flash = $flash ?? null; ?>
<?php if ($flash !== null): ?>
    <div class="auth-alert<?= $flash['type'] === 'error' ? ' auth-alert--error' : '' ?>" role="alert">
        <span class="icon" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
        <p class="auth-alert__text"><?= htmlspecialchars(flash_message($flash), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
<?php endif; ?>
<section class="admin-section" aria-labelledby="logs-heading">
    <div class="admin-section__head">
        <h1 class="admin-section__title" id="logs-heading"><?= htmlspecialchars(t('admin.logs.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="pool-metric" data-live-search-results="admin-log-count">
            <span class="icon" aria-hidden="true">receipt_long</span>
            <span data-live-search-count><?= htmlspecialchars(tn('admin.logs.results', $total), ENT_QUOTES, 'UTF-8') ?></span>
        </p>
    </div>

    <div class="admin-logs-controls">
        <form class="admin-logs-filters" role="search" action="/admin/logs" method="get" data-live-search>
            <div class="admin-form__grid admin-logs-filters__grid">
                <div class="admin-form__field">
                    <label for="admin-logs-user"><?= htmlspecialchars(t('admin.logs.filter.user'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="search" id="admin-logs-user" name="user" maxlength="100" value="<?= htmlspecialchars((string) ($filters['user'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(t('admin.logs.filter.user_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="admin-form__field">
                    <label for="admin-logs-search"><?= htmlspecialchars(t('admin.logs.filter.search'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="search" id="admin-logs-search" name="q" maxlength="100" value="<?= htmlspecialchars((string) ($filters['q'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(t('admin.logs.filter.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="admin-form__field">
                    <label for="admin-logs-from"><?= htmlspecialchars(t('admin.logs.filter.from'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="date" id="admin-logs-from" name="from" value="<?= htmlspecialchars((string) ($filters['from'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="admin-form__field">
                    <label for="admin-logs-to"><?= htmlspecialchars(t('admin.logs.filter.to'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="date" id="admin-logs-to" name="to" value="<?= htmlspecialchars((string) ($filters['to'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>

            <?php if ($filters['level'] ?? null): ?>
                <input type="hidden" name="level" value="<?= htmlspecialchars((string) $filters['level'], ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>

            <?php if ($filters['user_id'] ?? null): ?>
                <input type="hidden" name="user_id" value="<?= (int) $filters['user_id'] ?>">
            <?php endif; ?>

            <div class="admin-logs-filters__actions">
                <button class="button" type="submit">
                    <span class="icon" aria-hidden="true">filter_list</span>
                    <?= htmlspecialchars(t('admin.logs.filter.apply'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <a class="button button--secondary" href="/admin/logs"><?= htmlspecialchars(t('admin.logs.filter.clear'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php if ($selectedUser !== null): ?>
                    <span class="admin-logs-filters__active"><?= htmlspecialchars(t('admin.logs.active_user', ['username' => $selectedUser]), ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>
        </form>

        <div class="filters admin-logs-levels" role="group" aria-label="<?= htmlspecialchars(t('admin.logs.filter.level'), ENT_QUOTES, 'UTF-8') ?>" data-live-search-results="admin-log-levels">
            <?php foreach ($levelChips as $chip): ?>
                <?php $isActive = ($filters['level'] ?? null) === $chip['value']; ?>
                <a class="pill admin-logs__chip" href="<?= htmlspecialchars($levelUrl($chip['value']), ENT_QUOTES, 'UTF-8') ?>"<?= $isActive ? ' aria-current="true"' : '' ?>>
                    <span><?= htmlspecialchars($chip['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="admin-logs__chip-count"><?= htmlspecialchars(format_number($chip['count']), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div data-live-search-results="admin-log-results">
        <?php if ($logs === []): ?>
            <div class="admin-users-empty">
                <p class="catalog__empty"><?= htmlspecialchars(t('admin.logs.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <a class="button button--secondary" href="/admin/logs"><?= htmlspecialchars(t('admin.logs.filter.clear'), ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        <?php else: ?>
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
                    <tbody data-log-rows>
                        <?php foreach ($logs as $log): ?>
                            <tr data-log-id="<?= (int) $log->getId() ?>">
                                <td>
                                    <time class="admin-table__time" datetime="<?= htmlspecialchars($log->getCreatedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars(format_datetime($log->getCreatedAt(), true), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(format_datetime($log->getCreatedAt()), ENT_QUOTES, 'UTF-8') ?></time>
                                </td>
                                <td><span class="log-badge log-badge--<?= htmlspecialchars($log->getLevel()) ?>"><?= htmlspecialchars($log->getLevel()) ?></span></td>
                                <td>
                                    <?php if ($log->getUserId() !== null && $log->getUsername() !== null): ?>
                                        <a class="admin-table__name admin-table__name--link" href="/admin/logs?user_id=<?= (int) $log->getUserId() ?>" aria-label="<?= htmlspecialchars(t('admin.logs.user_link', ['username' => $log->getUsername()]), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($log->getUsername(), ENT_QUOTES, 'UTF-8') ?></a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><span class="admin-table__message"><?= htmlspecialchars($log->getMessage(), ENT_QUOTES, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="admin-logs-pagination" data-live-search-results="admin-log-pagination">
        <?php if ($page < $pageCount): ?>
            <div class="admin-logs__more">
                <a class="button button--secondary" href="<?= htmlspecialchars($pageUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>" data-log-load-more>
                    <span class="icon" aria-hidden="true">expand_more</span>
                    <?= htmlspecialchars(t('admin.logs.load_more'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        <?php endif; ?>

        <?php if ($pageCount > 1): ?>
            <nav class="pagination admin-users-pagination" aria-label="<?= htmlspecialchars(t('admin.logs.pagination_label'), ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($page > 1): ?>
                    <a class="pagination__link pagination__link--arrow" href="<?= htmlspecialchars($pageUrl($page - 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('admin.logs.prev_page'), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="icon" aria-hidden="true">chevron_left</span>
                    </a>
                <?php else: ?>
                    <span class="pagination__link pagination__link--arrow pagination__link--disabled" aria-disabled="true" aria-label="<?= htmlspecialchars(t('admin.logs.prev_page'), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="icon" aria-hidden="true">chevron_left</span>
                    </span>
                <?php endif; ?>

                <span class="pagination__link" aria-current="page"><?= htmlspecialchars(t('admin.logs.page_of', ['page' => format_number($page), 'pages' => format_number($pageCount)]), ENT_QUOTES, 'UTF-8') ?></span>

                <?php if ($page < $pageCount): ?>
                    <a class="pagination__link pagination__link--arrow" href="<?= htmlspecialchars($pageUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('admin.logs.next_page'), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="icon" aria-hidden="true">chevron_right</span>
                    </a>
                <?php else: ?>
                    <span class="pagination__link pagination__link--arrow pagination__link--disabled" aria-disabled="true" aria-label="<?= htmlspecialchars(t('admin.logs.next_page'), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="icon" aria-hidden="true">chevron_right</span>
                    </span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>

    <p class="admin-logs-status" role="status" aria-live="polite" data-log-status hidden></p>
    <p class="visually-hidden" role="status" aria-live="polite" aria-atomic="true" data-live-search-announcer data-log-announcer></p>
</section>

<template data-template="admin-log-row">
    <tr data-log-id="">
        <td><time class="admin-table__time" data-log-time datetime=""></time></td>
        <td><span class="log-badge" data-log-level></span></td>
        <td data-log-user></td>
        <td><span class="admin-table__message" data-log-message></span></td>
    </tr>
</template>
<?php
$content = (string) ob_get_clean();
$this->partial('admin-layout', ['section' => 'logs', 'content' => $content]);
