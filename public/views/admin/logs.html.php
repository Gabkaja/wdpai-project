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
<section class="admin-section" aria-labelledby="logs-heading">
    <div class="admin-section__head">
        <h1 class="admin-section__title" id="logs-heading"><?= htmlspecialchars(t('admin.logs.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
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
<?php
$content = (string) ob_get_clean();
$this->partial('admin-layout', ['section' => 'logs', 'content' => $content]);
