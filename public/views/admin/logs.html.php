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
$focusLogId = $focusLogId ?? null;

$baseParams = [];
$hasActiveFilter = false;

foreach (['user', 'user_id', 'level', 'q', 'from', 'to'] as $key) {
    if (isset($filters[$key]) && $filters[$key] !== null && $filters[$key] !== '') {
        $baseParams[$key] = $filters[$key];
        $hasActiveFilter = true;
    }
}

$query = $filters['q'] ?? null;
$today = (new DateTimeImmutable('now'))->format('Y-m-d');

$highlight = static function (string $text) use ($query): string {
    $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

    if ($query === null || $query === '') {
        return $escape($text);
    }

    $needle = mb_strtolower($query, 'UTF-8');
    $needleLength = mb_strlen($needle, 'UTF-8');

    if ($needleLength === 0) {
        return $escape($text);
    }

    $haystack = mb_strtolower($text, 'UTF-8');
    $offset = 0;
    $result = '';

    while (($position = mb_strpos($haystack, $needle, $offset, 'UTF-8')) !== false) {
        $result .= $escape(mb_substr($text, $offset, $position - $offset, 'UTF-8'));
        $result .= '<mark>' . $escape(mb_substr($text, $position, $needleLength, 'UTF-8')) . '</mark>';
        $offset = $position + $needleLength;
    }

    return $result . $escape(mb_substr($text, $offset, null, 'UTF-8'));
};

$formatContext = static function (?array $context): string {
    $encoded = json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return $encoded === false ? 'null' : $encoded;
};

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

$logUrl = static function (int $id) use ($baseParams, $page, $logsUrl): string {
    $params = $baseParams;

    if ($page > 1) {
        $params['page'] = $page;
    }

    $params['log'] = $id;

    return $logsUrl($params) . '#log-' . $id;
};

$levelChips = [
    ['value' => null, 'label' => t('admin.logs.level.all'), 'count' => $allCount],
    ['value' => 'info', 'label' => t('admin.logs.level.info'), 'count' => $levelCounts['info'] ?? 0],
    ['value' => 'warning', 'label' => t('admin.logs.level.warning'), 'count' => $levelCounts['warning'] ?? 0],
    ['value' => 'error', 'label' => t('admin.logs.level.error'), 'count' => $levelCounts['error'] ?? 0],
];

$groups = [];

foreach ($logs as $log) {
    $day = $log->getCreatedAt()->format('Y-m-d');

    if (!isset($groups[$day])) {
        $groups[$day] = ['logs' => [], 'errors' => 0];
    }

    $groups[$day]['logs'][] = $log;

    if ($log->getLevel() === 'error') {
        $groups[$day]['errors']++;
    }
}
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
            <div class="admin-logs-list" role="group" aria-label="<?= htmlspecialchars(t('admin.logs.caption'), ENT_QUOTES, 'UTF-8') ?>" data-log-results-list data-log-today="<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>" data-log-query="<?= htmlspecialchars((string) ($query ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-log-filters-active="<?= $hasActiveFilter ? 'true' : 'false' ?>">
                <div class="admin-logs-toolbar">
                    <button class="button button--secondary admin-logs-toolbar__button" type="button" data-log-expand-all>
                        <span class="icon" aria-hidden="true">unfold_more</span>
                        <?= htmlspecialchars(t('admin.logs.expand_all'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button class="button button--secondary admin-logs-toolbar__button" type="button" data-log-collapse-all>
                        <span class="icon" aria-hidden="true">unfold_less</span>
                        <?= htmlspecialchars(t('admin.logs.collapse_all'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>

                <?php foreach ($groups as $day => $group): ?>
                    <?php
                    $dayDate = new DateTimeImmutable($day);
                    $groupCount = count($group['logs']);
                    $groupErrors = $group['errors'];
                    $containsFocus = false;

                    if ($focusLogId !== null) {
                        foreach ($group['logs'] as $groupLog) {
                            if ($groupLog->getId() === $focusLogId) {
                                $containsFocus = true;
                                break;
                            }
                        }
                    }

                    $groupOpen = $hasActiveFilter || $day === $today || $containsFocus;
                    $groupLabel = format_date($dayDate);
                    ?>
                    <details class="pack-sidebar__section admin-logs-group" data-log-group data-log-group-date="<?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?>" data-log-group-label="<?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?>" data-log-group-count="<?= $groupCount ?>" data-log-group-errors="<?= $groupErrors ?>"<?= $groupOpen ? ' open' : '' ?>>
                        <summary class="pack-sidebar__title admin-logs-group__summary">
                            <span class="admin-logs-group__summary-text" data-log-group-summary><?= htmlspecialchars(t('admin.logs.day.summary', [
                                'date' => $groupLabel,
                                'entries' => tn('admin.logs.day.entries', $groupCount),
                                'errors' => tn('admin.logs.day.errors', $groupErrors),
                            ]), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="icon admin-logs-group__chevron" aria-hidden="true">expand_more</span>
                        </summary>
                        <div class="admin-logs-group__entries">
                            <?php foreach ($group['logs'] as $log): ?>
                                <?php
                                $level = $log->getLevel();
                                $levelClass = in_array($level, ['info', 'warning', 'error'], true) ? $level : 'info';
                                $isFocus = $focusLogId !== null && $log->getId() === $focusLogId;
                                $createdAt = $log->getCreatedAt();
                                $contextJson = $formatContext($log->getContext());
                                ?>
                                <details class="admin-log admin-log--<?= htmlspecialchars($levelClass, ENT_QUOTES, 'UTF-8') ?>" id="log-<?= (int) $log->getId() ?>" data-log-id="<?= (int) $log->getId() ?>" data-log-date="<?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?>"<?= $isFocus ? ' data-log-focus open' : '' ?>>
                                    <summary class="admin-log__summary">
                                        <time class="admin-log__time" datetime="<?= htmlspecialchars($createdAt->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars(format_datetime($createdAt, true), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($createdAt->format('H:i'), ENT_QUOTES, 'UTF-8') ?></time>
                                        <span class="log-badge log-badge--<?= htmlspecialchars($levelClass, ENT_QUOTES, 'UTF-8') ?> admin-log__level"><?= htmlspecialchars($level, ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="admin-log__user">
                                            <?php if ($log->getUserId() !== null && $log->getUsername() !== null): ?>
                                                <a class="admin-log__user-link" href="/admin/logs?user_id=<?= (int) $log->getUserId() ?>" aria-label="<?= htmlspecialchars(t('admin.logs.user_link', ['username' => $log->getUsername()]), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($log->getUsername(), ENT_QUOTES, 'UTF-8') ?></a>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </span>
                                        <span class="admin-log__preview" data-log-preview><?= $highlight($log->getMessage()) ?></span>
                                        <span class="icon admin-log__chevron" aria-hidden="true">expand_more</span>
                                    </summary>
                                    <div class="admin-log__body">
                                        <p class="admin-log__message" data-log-full><?= $highlight($log->getMessage()) ?></p>
                                        <dl class="admin-log__meta">
                                            <div class="admin-log__meta-item">
                                                <dt><?= htmlspecialchars(t('admin.logs.entry.id'), ENT_QUOTES, 'UTF-8') ?></dt>
                                                <dd>#<?= (int) $log->getId() ?></dd>
                                            </div>
                                            <div class="admin-log__meta-item">
                                                <dt><?= htmlspecialchars(t('admin.logs.entry.date'), ENT_QUOTES, 'UTF-8') ?></dt>
                                                <dd><time datetime="<?= htmlspecialchars($createdAt->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars(format_datetime($createdAt, true), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(format_datetime($createdAt, true), ENT_QUOTES, 'UTF-8') ?></time></dd>
                                            </div>
                                        </dl>
                                        <div class="admin-log__actions">
                                            <a class="admin-log__link" href="<?= htmlspecialchars($logUrl($log->getId()), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(t('admin.logs.entry.link'), ENT_QUOTES, 'UTF-8') ?></a>
                                            <button class="button button--secondary admin-log__copy" type="button" data-log-copy><?= htmlspecialchars(t('admin.logs.copy_json'), ENT_QUOTES, 'UTF-8') ?></button>
                                        </div>
                                        <pre class="admin-log__context" data-log-context aria-label="<?= htmlspecialchars(t('admin.logs.entry.context'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($contextJson, ENT_QUOTES, 'UTF-8') ?></pre>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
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

<template data-template="admin-log-group">
    <details class="pack-sidebar__section admin-logs-group" data-log-group data-log-group-date="" data-log-group-label="" data-log-group-count="0" data-log-group-errors="0">
        <summary class="pack-sidebar__title admin-logs-group__summary">
            <span class="admin-logs-group__summary-text" data-log-group-summary></span>
            <span class="icon admin-logs-group__chevron" aria-hidden="true">expand_more</span>
        </summary>
        <div class="admin-logs-group__entries" data-log-group-entries></div>
    </details>
</template>

<template data-template="admin-log-entry">
    <details class="admin-log" data-log-id="" data-log-date="">
        <summary class="admin-log__summary">
            <time class="admin-log__time" data-log-time datetime=""></time>
            <span class="log-badge admin-log__level" data-log-level></span>
            <span class="admin-log__user" data-log-user></span>
            <span class="admin-log__preview" data-log-preview></span>
            <span class="icon admin-log__chevron" aria-hidden="true">expand_more</span>
        </summary>
        <div class="admin-log__body">
            <p class="admin-log__message" data-log-full></p>
            <dl class="admin-log__meta">
                <div class="admin-log__meta-item">
                    <dt><?= htmlspecialchars(t('admin.logs.entry.id'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd data-log-id-value></dd>
                </div>
                <div class="admin-log__meta-item">
                    <dt><?= htmlspecialchars(t('admin.logs.entry.date'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd><time data-log-full-time datetime=""></time></dd>
                </div>
            </dl>
            <div class="admin-log__actions">
                <a class="admin-log__link" data-log-link href=""></a>
                <button class="button button--secondary admin-log__copy" type="button" data-log-copy><?= htmlspecialchars(t('admin.logs.copy_json'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
            <pre class="admin-log__context" data-log-context aria-label="<?= htmlspecialchars(t('admin.logs.entry.context'), ENT_QUOTES, 'UTF-8') ?>"></pre>
        </div>
    </details>
</template>
<?php
$content = (string) ob_get_clean();
$this->partial('admin-layout', ['section' => 'logs', 'content' => $content]);
