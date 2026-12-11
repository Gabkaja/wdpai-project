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
        </div>
    </div>
</section>

<section class="admin-overview" aria-labelledby="admin-overview-stats-heading">
    <h2 class="admin-overview__title" id="admin-overview-stats-heading"><?= htmlspecialchars(t('admin.overview.stats_heading'), ENT_QUOTES, 'UTF-8') ?></h2>

    <ul class="admin-overview__stats" role="list">
        <li class="admin-overview__item">
            <div class="admin-overview__stat">
                <span class="icon" aria-hidden="true">group</span>
                <span class="admin-overview__value"><?= htmlspecialchars(format_number($userCount), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-overview__label"><?= htmlspecialchars(t('admin.overview.users'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </li>
        <li class="admin-overview__item">
            <div class="admin-overview__stat">
                <span class="icon" aria-hidden="true">admin_panel_settings</span>
                <span class="admin-overview__value"><?= htmlspecialchars(format_number($adminCount), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-overview__label"><?= htmlspecialchars(t('admin.overview.admins'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </li>
        <li class="admin-overview__item">
            <div class="admin-overview__stat">
                <span class="icon" aria-hidden="true">style</span>
                <span class="admin-overview__value"><?= htmlspecialchars(format_number($cardCount), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-overview__label"><?= htmlspecialchars(t('admin.overview.cards'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </li>
        <li class="admin-overview__item">
            <div class="admin-overview__stat">
                <span class="icon" aria-hidden="true">inventory_2</span>
                <span class="admin-overview__value"><?= htmlspecialchars(format_number($openedPackCount), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-overview__label"><?= htmlspecialchars(t('admin.overview.packs_opened'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </li>
        <li class="admin-overview__item">
            <a class="admin-overview__stat admin-overview__stat--link" href="/admin/logs?level=error">
                <span class="icon" aria-hidden="true">error</span>
                <span class="admin-overview__value"><?= htmlspecialchars(format_number($errorCount), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-overview__label"><?= htmlspecialchars(t('admin.overview.errors_24h'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </li>
    </ul>
</section>

<div class="admin-overview__panels">
    <section class="admin-overview__panel" aria-labelledby="admin-overview-bot-heading">
        <h2 class="admin-overview__panel-title" id="admin-overview-bot-heading"><?= htmlspecialchars(t('admin.bot.status.heading'), ENT_QUOTES, 'UTF-8') ?></h2>

        <a class="admin-overview__bot admin-overview__bot--<?= $botConnected ? 'online' : 'offline' ?>" href="/admin/bot">
            <span class="admin-overview__status-dot" aria-hidden="true"></span>
            <span class="admin-overview__bot-text">
                <span class="admin-overview__bot-label"><?= htmlspecialchars(t('admin.overview.bot'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-overview__bot-value"><?= htmlspecialchars($botConnected ? t('admin.bot.status.connected') : t('admin.bot.status.not_connected'), ENT_QUOTES, 'UTF-8') ?></span>
            </span>
        </a>
    </section>

    <section class="admin-overview__panel" aria-labelledby="admin-overview-links-heading">
        <h2 class="admin-overview__panel-title" id="admin-overview-links-heading"><?= htmlspecialchars(t('admin.overview.quick_links'), ENT_QUOTES, 'UTF-8') ?></h2>

        <ul class="admin-overview__links" role="list">
            <li>
                <a class="admin-overview__link" href="/admin/cards#add-card">
                    <span class="icon" aria-hidden="true">add_circle</span>
                    <?= htmlspecialchars(t('admin.cards.add'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
            <li>
                <a class="admin-overview__link" href="/admin/users">
                    <span class="icon" aria-hidden="true">person_search</span>
                    <?= htmlspecialchars(t('admin.overview.search_user'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
            <li>
                <a class="admin-overview__link" href="/admin/logs">
                    <span class="icon" aria-hidden="true">receipt_long</span>
                    <?= htmlspecialchars(t('admin.overview.logs'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
        </ul>
    </section>
</div>

<section class="admin-overview__panel" aria-labelledby="admin-overview-cleanup-heading">
    <h2 class="admin-overview__panel-title" id="admin-overview-cleanup-heading"><?= htmlspecialchars(t('admin.cleanup.heading'), ENT_QUOTES, 'UTF-8') ?></h2>

    <dl class="admin-overview__facts">
        <?php if ($cleanupRun === null): ?>
            <div class="admin-overview__fact">
                <dt class="admin-overview__label"><?= htmlspecialchars(t('admin.cleanup.last_run'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="admin-overview__fact-value"><?= htmlspecialchars(t('admin.cleanup.never'), ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
        <?php else: ?>
            <div class="admin-overview__fact">
                <dt class="admin-overview__label"><?= htmlspecialchars(t('admin.cleanup.last_run'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="admin-overview__fact-value">
                    <time datetime="<?= htmlspecialchars($cleanupRun->getStartedAt()->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(format_datetime($cleanupRun->getStartedAt()), ENT_QUOTES, 'UTF-8') ?></time>
                </dd>
            </div>
            <div class="admin-overview__fact">
                <dt class="admin-overview__label"><?= htmlspecialchars(t('admin.cleanup.status'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="admin-overview__fact-value">
                    <span class="log-badge log-badge--<?= htmlspecialchars($cleanupRun->getStatus(), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cleanupRun->getStatus(), ENT_QUOTES, 'UTF-8') ?></span>
                </dd>
            </div>
            <div class="admin-overview__fact">
                <dt class="admin-overview__label"><?= htmlspecialchars(t('admin.cleanup.removed'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="admin-overview__fact-value">
                    <?= htmlspecialchars(format_number($cleanupRemoved), ENT_QUOTES, 'UTF-8') ?>
                    <span class="admin-overview__hint">
                        <?= htmlspecialchars(t('admin.cleanup.command_logs'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars(format_number($cleanupCommandLogs), ENT_QUOTES, 'UTF-8') ?>
                        &middot;
                        <?= htmlspecialchars(t('admin.cleanup.cron_runs'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars(format_number($cleanupCronRuns), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </dd>
            </div>
        <?php endif; ?>
        <div class="admin-overview__fact">
            <dt class="admin-overview__label"><?= htmlspecialchars(t('admin.cleanup.next_run'), ENT_QUOTES, 'UTF-8') ?></dt>
            <dd class="admin-overview__fact-value">
                <time datetime="<?= htmlspecialchars($cleanupNextRun->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(format_datetime($cleanupNextRun), ENT_QUOTES, 'UTF-8') ?></time>
            </dd>
        </div>
    </dl>

    <?php if ($cleanupRun !== null && $cleanupRun->getStatus() === 'error'): ?>
        <div class="admin-overview__error" role="alert">
            <p class="admin-overview__error-text">
                <?= htmlspecialchars(t('admin.cleanup.error'), ENT_QUOTES, 'UTF-8') ?><?php if ($cleanupRun->getError() !== null): ?>: <?= htmlspecialchars($cleanupRun->getError(), ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            </p>
            <a class="admin-overview__error-link" href="/admin/bot#cron"><?= htmlspecialchars(t('admin.cleanup.view_cron'), ENT_QUOTES, 'UTF-8') ?></a>
        </div>
    <?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
$this->partial('admin-layout', ['section' => 'overview', 'content' => $content]);
