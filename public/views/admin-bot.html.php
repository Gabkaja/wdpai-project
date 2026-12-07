    <main class="admin">
        <?php $flash = $flash ?? null; ?>
        <?php if ($flash !== null): ?>
            <div class="auth-alert<?= $flash['type'] === 'error' ? ' auth-alert--error' : '' ?>" role="alert">
                <span class="icon" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
                <p class="auth-alert__text"><?= htmlspecialchars(flash_message($flash), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <section class="admin-hero" aria-labelledby="admin-bot-title">
            <div class="admin-hero__inner">
                <div class="admin-hero__intro">
                    <p class="admin-hero__eyebrow">
                        <span class="dot dot--sync" aria-hidden="true"></span>
                        <?= htmlspecialchars(t('admin.hero.eyebrow'), ENT_QUOTES, 'UTF-8') ?>
                        <span class="admin-hero__brand"><?= htmlspecialchars(t('admin.hero.brand'), ENT_QUOTES, 'UTF-8') ?></span>
                    </p>

                    <h1 class="admin-hero__title" id="admin-bot-title"><?= htmlspecialchars(t('admin.bot.title'), ENT_QUOTES, 'UTF-8') ?></h1>

                    <nav class="admin-tabs" aria-label="<?= htmlspecialchars(t('admin.nav.label'), ENT_QUOTES, 'UTF-8') ?>">
                        <a class="admin-tab" href="/admin#cards">
                            <span class="icon" aria-hidden="true">style</span>
                            <?= htmlspecialchars(t('admin.nav.cards'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <a class="admin-tab" href="/admin#users">
                            <span class="icon" aria-hidden="true">group</span>
                            <?= htmlspecialchars(t('admin.nav.users'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <a class="admin-tab" href="/admin#logs">
                            <span class="icon" aria-hidden="true">receipt_long</span>
                            <?= htmlspecialchars(t('admin.nav.logs'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <a class="admin-tab admin-tab--active" href="/admin/bot" aria-current="page">
                            <span class="icon" aria-hidden="true">smart_toy</span>
                            <?= htmlspecialchars(t('admin.nav.bot'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </nav>
                </div>

                <ul class="admin-status" role="list">
                    <li>
                        <span class="pulse" aria-hidden="true"></span>
                        <div>
                            <span class="admin-status__label"><?= htmlspecialchars(t('admin.bot.status.heading'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="admin-status__value"><?= htmlspecialchars($settings->isEnabled() ? t('admin.bot.status.enabled') : t('admin.bot.status.disabled'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </li>
                    <li>
                        <span class="icon" aria-hidden="true">sensors</span>
                        <div>
                            <span class="admin-status__label"><?= htmlspecialchars(t('admin.bot.status.live'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="admin-status__value"><?= htmlspecialchars($settings->isLive() ? t('admin.bot.status.live') : t('admin.bot.status.offline'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </li>
                    <li>
                        <span class="icon" aria-hidden="true">link</span>
                        <div>
                            <span class="admin-status__label"><?= htmlspecialchars(t('admin.bot.status.connected'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="admin-status__value"><?= htmlspecialchars($credentials->isConnected() ? t('admin.bot.status.connected') : t('admin.bot.status.not_connected'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </li>
                    <li>
                        <span class="icon" aria-hidden="true">key</span>
                        <div>
                            <span class="admin-status__label"><?= htmlspecialchars(t('admin.bot.status.oauth_configured'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="admin-status__value"><?= htmlspecialchars($oauthConfigured ? t('admin.bot.status.oauth_configured') : t('admin.bot.status.oauth_missing'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <?php if ($botMatchesBroadcaster): ?>
            <div class="auth-alert auth-alert--error" role="alert">
                <span class="icon" aria-hidden="true">warning</span>
                <p class="auth-alert__text"><?= htmlspecialchars(t('admin.bot.status.bot_is_broadcaster'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <section class="admin-section" id="status" aria-labelledby="bot-status-heading">
            <div class="admin-section__head">
                <h2 class="admin-section__title" id="bot-status-heading"><?= htmlspecialchars(t('admin.bot.status.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <caption class="visually-hidden"><?= htmlspecialchars(t('admin.bot.status.heading'), ENT_QUOTES, 'UTF-8') ?></caption>
                    <tbody>
                        <tr>
                            <th scope="row"><?= htmlspecialchars(t('admin.bot.status.webhook'), ENT_QUOTES, 'UTF-8') ?></th>
                            <td><span class="admin-table__message"><?= htmlspecialchars($webhookUrl, ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                        <tr>
                            <th scope="row"><?= htmlspecialchars(t('admin.bot.status.last_webhook'), ENT_QUOTES, 'UTF-8') ?></th>
                            <td><?= htmlspecialchars($settings->getLastWebhookAt() !== null ? format_datetime($settings->getLastWebhookAt(), true) : t('admin.bot.status.never'), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <tr>
                            <th scope="row"><?= htmlspecialchars(t('admin.bot.status.encryption_configured'), ENT_QUOTES, 'UTF-8') ?></th>
                            <td><?= htmlspecialchars($encryptionConfigured ? t('admin.bot.status.encryption_configured') : t('admin.bot.status.encryption_missing'), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <tr>
                            <th scope="row"><?= htmlspecialchars(t('admin.bot.status.bot_user'), ENT_QUOTES, 'UTF-8') ?></th>
                            <td>
                                <?php if ($credentials->getBotUsername() !== null): ?>
                                    <span class="admin-table__name"><?= htmlspecialchars($credentials->getBotUsername(), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($credentials->getBotUserId() !== null): ?>
                                        <span class="admin-table__muted">#<?= htmlspecialchars((string) $credentials->getBotUserId(), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="admin-table__muted"><?= htmlspecialchars(t('admin.bot.status.not_connected'), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?= htmlspecialchars(t('admin.bot.status.scope'), ENT_QUOTES, 'UTF-8') ?></th>
                            <td><span class="admin-table__message"><?= htmlspecialchars($credentials->getScopes() ?? '-', ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-section" id="subscriptions" aria-labelledby="bot-subscriptions-heading">
            <div class="admin-section__head">
                <h2 class="admin-section__title" id="bot-subscriptions-heading"><?= htmlspecialchars(t('admin.bot.subscriptions.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>
            <p><?= htmlspecialchars(t('admin.bot.subscriptions.description'), ENT_QUOTES, 'UTF-8') ?></p>

            <?php if ($subscriptions['state'] === 'missing_broadcaster'): ?>
                <p class="admin-table__muted"><?= htmlspecialchars(t('admin.bot.subscriptions.missing_broadcaster'), ENT_QUOTES, 'UTF-8') ?></p>
            <?php elseif ($subscriptions['state'] === 'oauth_missing'): ?>
                <p class="admin-table__muted"><?= htmlspecialchars(t('admin.bot.subscriptions.oauth_missing'), ENT_QUOTES, 'UTF-8') ?></p>
            <?php elseif ($subscriptions['state'] === 'error'): ?>
                <div class="auth-alert auth-alert--error" role="alert">
                    <span class="icon" aria-hidden="true">error</span>
                    <p class="auth-alert__text"><?= htmlspecialchars(t('admin.bot.subscriptions.error') . ' ' . $subscriptions['error'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <caption class="visually-hidden"><?= htmlspecialchars(t('admin.bot.subscriptions.heading'), ENT_QUOTES, 'UTF-8') ?></caption>
                        <thead>
                            <tr>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.subscriptions.event'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.subscriptions.version'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.subscriptions.status'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.subscriptions.id'), ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subscriptions['items'] as $item): ?>
                                <tr>
                                    <td><span class="admin-table__name"><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= htmlspecialchars((string) $item['version'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="log-badge log-badge--ok"><?= htmlspecialchars(t('admin.bot.subscriptions.active'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><span class="admin-table__message"><?= htmlspecialchars($item['id'] !== '' ? $item['id'] : '-', ENT_QUOTES, 'UTF-8') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach ($subscriptions['missing'] as $event): ?>
                                <tr>
                                    <td><span class="admin-table__name"><?= htmlspecialchars($event['name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= htmlspecialchars((string) $event['version'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="log-badge log-badge--error"><?= htmlspecialchars(t('admin.bot.subscriptions.missing'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><span class="admin-table__muted">-</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <form method="post" action="/admin/bot/cron">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="task" value="check-subscriptions">
                <button class="button button--secondary" type="submit"><?= htmlspecialchars(t('admin.bot.subscriptions.check'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        </section>

        <section class="admin-section" id="oauth" aria-labelledby="bot-oauth-heading">
            <div class="admin-section__head">
                <h2 class="admin-section__title" id="bot-oauth-heading"><?= htmlspecialchars(t('admin.bot.oauth.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>
            <p><?= htmlspecialchars(t('admin.bot.oauth.description'), ENT_QUOTES, 'UTF-8') ?></p>

            <?php if (!$oauthConfigured || !$encryptionConfigured): ?>
                <p class="admin-table__muted"><?= htmlspecialchars(t('admin.bot.oauth.not_configured'), ENT_QUOTES, 'UTF-8') ?></p>
            <?php elseif ($credentials->isConnected()): ?>
                <form method="post" action="/admin/bot/disconnect">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="button button--secondary" type="submit">
                        <span class="icon" aria-hidden="true">link_off</span>
                        <?= htmlspecialchars(t('admin.bot.oauth.disconnect'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </form>
            <?php else: ?>
                <a class="button button--primary" href="/admin/bot/connect">
                    <span class="icon" aria-hidden="true">link</span>
                    <?= htmlspecialchars(t('admin.bot.oauth.connect'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endif; ?>
        </section>

        <section class="admin-section" id="settings" aria-labelledby="bot-settings-heading">
            <div class="admin-section__head">
                <h2 class="admin-section__title" id="bot-settings-heading"><?= htmlspecialchars(t('admin.bot.settings.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>

            <form class="admin-form" method="post" action="/admin/bot/settings">
                <fieldset class="admin-form__fieldset">
                    <legend class="admin-form__legend"><?= htmlspecialchars(t('admin.bot.settings.description'), ENT_QUOTES, 'UTF-8') ?></legend>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                    <div class="admin-form__grid">
                        <div>
                            <label for="bot-enabled"><?= htmlspecialchars(t('admin.bot.settings.enabled'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="checkbox" id="bot-enabled" name="enabled" value="1"<?= $settings->isEnabled() ? ' checked' : '' ?>>
                        </div>

                        <div>
                            <label for="bot-prefix"><?= htmlspecialchars(t('admin.bot.settings.prefix'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" id="bot-prefix" name="command_prefix" maxlength="3" required value="<?= htmlspecialchars($settings->getCommandPrefix(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-language"><?= htmlspecialchars(t('admin.bot.settings.language'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select id="bot-language" name="language">
                                <option value="en"<?= $settings->getLanguage() === 'en' ? ' selected' : '' ?>>English</option>
                                <option value="pl"<?= $settings->getLanguage() === 'pl' ? ' selected' : '' ?>>Polski</option>
                            </select>
                        </div>

                        <div>
                            <label for="bot-points"><?= htmlspecialchars(t('admin.bot.settings.points_per_message'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="bot-points" name="points_per_message" min="0" max="1000" step="1" required value="<?= htmlspecialchars((string) $settings->getPointsPerMessage(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-message-cooldown"><?= htmlspecialchars(t('admin.bot.settings.message_cooldown'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="bot-message-cooldown" name="message_cooldown_seconds" min="0" max="86400" step="1" required value="<?= htmlspecialchars((string) $settings->getMessageCooldownSeconds(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-multiplier"><?= htmlspecialchars(t('admin.bot.settings.subscriber_multiplier'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="bot-multiplier" name="subscriber_multiplier" min="1" max="100" step="0.1" required value="<?= htmlspecialchars((string) $settings->getSubscriberMultiplier(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-live-only"><?= htmlspecialchars(t('admin.bot.settings.live_only'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="checkbox" id="bot-live-only" name="live_only" value="1"<?= $settings->isLiveOnly() ? ' checked' : '' ?>>
                        </div>

                        <div>
                            <label for="bot-unlinked"><?= htmlspecialchars(t('admin.bot.settings.unlinked_cooldown'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="bot-unlinked" name="unlinked_notice_cooldown_seconds" min="0" max="86400" step="1" required value="<?= htmlspecialchars((string) $settings->getUnlinkedNoticeCooldownSeconds(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-command-cooldown"><?= htmlspecialchars(t('admin.bot.settings.command_cooldown'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="bot-command-cooldown" name="command_cooldown_seconds" min="0" max="86400" step="1" required value="<?= htmlspecialchars((string) $settings->getCommandCooldownSeconds(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-global-cooldown"><?= htmlspecialchars(t('admin.bot.settings.global_command_cooldown'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="bot-global-cooldown" name="global_command_cooldown_seconds" min="0" max="86400" step="1" required value="<?= htmlspecialchars((string) $settings->getGlobalCommandCooldownSeconds(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-muted-until"><?= htmlspecialchars(t('admin.bot.settings.muted_until'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="datetime-local" id="bot-muted-until" name="muted_until" value="<?= htmlspecialchars($settings->getMutedUntil()?->format('Y-m-d\TH:i') ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-event-retention"><?= htmlspecialchars(t('admin.bot.settings.event_retention'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="bot-event-retention" name="event_retention_days" min="1" max="365" step="1" required value="<?= htmlspecialchars((string) $settings->getEventRetentionDays(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-log-retention"><?= htmlspecialchars(t('admin.bot.settings.log_retention'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="bot-log-retention" name="log_retention_days" min="1" max="3650" step="1" required value="<?= htmlspecialchars((string) $settings->getLogRetentionDays(), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-broadcaster-id"><?= htmlspecialchars(t('admin.bot.settings.broadcaster_id'), ENT_QUOTES, 'UTF-8') ?></label>
                            <?php $broadcasterIdValue = $settings->getBroadcasterUserId() ?? $envBroadcasterId ?? ''; ?>
                            <input type="number" id="bot-broadcaster-id" name="broadcaster_user_id" min="1" step="1" value="<?= htmlspecialchars((string) $broadcasterIdValue, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($envBroadcasterInvalid): ?>
                                <span class="admin-table__muted"><?= htmlspecialchars(t('admin.bot.settings.broadcaster_env_invalid'), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="bot-broadcaster-slug"><?= htmlspecialchars(t('admin.bot.settings.broadcaster_slug'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" id="bot-broadcaster-slug" name="broadcaster_slug" maxlength="50" value="<?= htmlspecialchars($settings->getBroadcasterSlug() ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label for="bot-public-url"><?= htmlspecialchars(t('admin.bot.settings.public_url'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="url" id="bot-public-url" name="public_url" required value="<?= htmlspecialchars($settings->getPublicUrl(), ENT_QUOTES, 'UTF-8') ?>">
                            <p class="admin-table__muted"><?= htmlspecialchars(t('admin.bot.settings.public_url_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <button class="button button--primary" type="submit">
                        <span class="icon" aria-hidden="true">save</span>
                        <?= htmlspecialchars(t('admin.bot.settings.submit'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </fieldset>
            </form>
        </section>

        <section class="admin-section" id="commands" aria-labelledby="bot-commands-heading">
            <div class="admin-section__head">
                <h2 class="admin-section__title" id="bot-commands-heading"><?= htmlspecialchars(t('admin.bot.commands.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>
            <p><?= htmlspecialchars(t('admin.bot.commands.description'), ENT_QUOTES, 'UTF-8') ?></p>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <caption class="visually-hidden"><?= htmlspecialchars(t('admin.bot.commands.heading'), ENT_QUOTES, 'UTF-8') ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('admin.bot.commands.command'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.bot.commands.aliases'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.bot.commands.enabled'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.bot.commands.cooldown'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.bot.commands.response'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commands as $command): ?>
                            <?php $formId = 'command-' . $command->getId(); ?>
                            <tr>
                                <th scope="row">
                                    <form id="<?= htmlspecialchars($formId, ENT_QUOTES, 'UTF-8') ?>" method="post" action="/admin/bot/commands/<?= (int) $command->getId() ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    </form>
                                    <span class="admin-table__name"><?= htmlspecialchars($settings->getCommandPrefix() . $command->getCommand(), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="log-badge log-badge--info"><?= htmlspecialchars($command->isBuiltin() ? t('admin.bot.commands.builtin') : t('admin.bot.commands.custom'), ENT_QUOTES, 'UTF-8') ?></span>
                                </th>
                                <td>
                                    <input form="<?= htmlspecialchars($formId, ENT_QUOTES, 'UTF-8') ?>" type="text" name="aliases" value="<?= htmlspecialchars(implode(' ', $command->getAliases()), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('admin.bot.commands.aliases'), ENT_QUOTES, 'UTF-8') ?>">
                                </td>
                                <td>
                                    <input form="<?= htmlspecialchars($formId, ENT_QUOTES, 'UTF-8') ?>" type="checkbox" name="enabled" value="1"<?= $command->isEnabled() ? ' checked' : '' ?> aria-label="<?= htmlspecialchars(t('admin.bot.commands.enabled'), ENT_QUOTES, 'UTF-8') ?>">
                                </td>
                                <td>
                                    <input form="<?= htmlspecialchars($formId, ENT_QUOTES, 'UTF-8') ?>" type="number" name="cooldown_seconds" min="0" max="86400" step="1" value="<?= htmlspecialchars((string) $command->getCooldownSeconds(), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('admin.bot.commands.cooldown'), ENT_QUOTES, 'UTF-8') ?>">
                                </td>
                                <td>
                                    <textarea form="<?= htmlspecialchars($formId, ENT_QUOTES, 'UTF-8') ?>" name="response_template" rows="2" maxlength="1000" aria-label="<?= htmlspecialchars(t('admin.bot.commands.response'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($command->getResponseTemplate() ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                    <?php if ($command->isBuiltin()): ?>
                                        <span class="admin-table__muted"><?= htmlspecialchars(t('admin.bot.commands.builtin_hint'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="admin-table__actions">
                                        <button form="<?= htmlspecialchars($formId, ENT_QUOTES, 'UTF-8') ?>" class="button button--secondary admin-table__save" type="submit"><?= htmlspecialchars(t('common.save'), ENT_QUOTES, 'UTF-8') ?></button>
                                        <?php if (!$command->isBuiltin()): ?>
                                            <form method="post" action="/admin/bot/commands/<?= (int) $command->getId() ?>/delete">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button class="admin-table__action admin-table__action--delete" type="submit"><?= htmlspecialchars(t('common.delete'), ENT_QUOTES, 'UTF-8') ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <form class="admin-form" method="post" action="/admin/bot/commands">
                <fieldset class="admin-form__fieldset">
                    <legend class="admin-form__legend"><?= htmlspecialchars(t('admin.bot.commands.add_heading'), ENT_QUOTES, 'UTF-8') ?></legend>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                    <div class="admin-form__grid">
                        <div>
                            <label for="bot-command-name"><?= htmlspecialchars(t('admin.bot.commands.command_name'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" id="bot-command-name" name="command" maxlength="32" pattern="[a-z0-9_]+" required>
                        </div>

                        <div>
                            <label for="bot-command-aliases"><?= htmlspecialchars(t('admin.bot.commands.aliases'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" id="bot-command-aliases" name="aliases">
                            <p class="admin-table__muted"><?= htmlspecialchars(t('admin.bot.commands.aliases_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>

                        <div>
                            <label for="bot-command-cooldown"><?= htmlspecialchars(t('admin.bot.commands.cooldown'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="bot-command-cooldown" name="cooldown_seconds" min="0" max="86400" step="1" value="0">
                        </div>

                        <div>
                            <label for="bot-command-enabled"><?= htmlspecialchars(t('admin.bot.commands.enabled'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="checkbox" id="bot-command-enabled" name="enabled" value="1" checked>
                        </div>
                    </div>

                    <div>
                        <label for="bot-command-response"><?= htmlspecialchars(t('admin.bot.commands.response'), ENT_QUOTES, 'UTF-8') ?></label>
                        <textarea id="bot-command-response" name="response_template" rows="3" maxlength="1000" required></textarea>
                    </div>

                    <button class="button button--primary" type="submit">
                        <span class="icon" aria-hidden="true">add_circle</span>
                        <?= htmlspecialchars(t('admin.bot.commands.create'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </fieldset>
            </form>
        </section>

        <section class="admin-section" id="logs" aria-labelledby="bot-logs-heading">
            <div class="admin-section__head">
                <h2 class="admin-section__title" id="bot-logs-heading"><?= htmlspecialchars(t('admin.bot.logs.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>
            <p><?= htmlspecialchars(t('admin.bot.logs.description'), ENT_QUOTES, 'UTF-8') ?></p>

            <?php if ($commandLogs === []): ?>
                <p class="admin-table__muted"><?= htmlspecialchars(t('admin.bot.logs.empty'), ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <caption class="visually-hidden"><?= htmlspecialchars(t('admin.bot.logs.heading'), ENT_QUOTES, 'UTF-8') ?></caption>
                        <thead>
                            <tr>
                                <th scope="col"><?= htmlspecialchars(t('common.time'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.logs.username'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.commands.command'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.logs.status'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.logs.reason'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.logs.delivery'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.logs.response'), ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandLogs as $log): ?>
                                <?php $createdAt = new DateTimeImmutable((string) $log['created_at']); ?>
                                <tr>
                                    <td><time class="admin-table__time" datetime="<?= htmlspecialchars($createdAt->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars(format_datetime($createdAt, true), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(format_datetime($createdAt), ENT_QUOTES, 'UTF-8') ?></time></td>
                                    <td><?= htmlspecialchars((string) ($log['username'] ?? $log['user_id'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="admin-table__name"><?= htmlspecialchars($settings->getCommandPrefix() . (string) $log['command'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if (!empty($log['arguments'])): ?>
                                            <span class="admin-table__muted"><?= htmlspecialchars((string) $log['arguments'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="log-badge log-badge--<?= htmlspecialchars((string) $log['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $log['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= htmlspecialchars((string) ($log['reason'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?php if ($log['delivery_type'] !== null): ?>
                                            <span class="admin-table__message"><?= htmlspecialchars((string) $log['delivery_type'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) ($log['http_status'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>)</span>
                                        <?php else: ?>
                                            <span class="admin-table__muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="admin-table__message"><?= htmlspecialchars((string) ($log['response'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="admin-section" id="cron" aria-labelledby="bot-cron-heading">
            <div class="admin-section__head">
                <h2 class="admin-section__title" id="bot-cron-heading"><?= htmlspecialchars(t('admin.bot.cron.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            </div>
            <p><?= htmlspecialchars(t('admin.bot.cron.description'), ENT_QUOTES, 'UTF-8') ?></p>

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <caption class="visually-hidden"><?= htmlspecialchars(t('admin.bot.cron.heading'), ENT_QUOTES, 'UTF-8') ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('admin.bot.cron.task'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.bot.cron.last_status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.bot.cron.error'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.bot.cron.started'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('admin.bot.cron.finished'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $taskLabels = [
                            'all' => t('admin.bot.cron.all'),
                            'purge-events' => t('admin.bot.cron.purge_events'),
                            'refresh-token' => t('admin.bot.cron.refresh_token'),
                            'check-subscriptions' => t('admin.bot.cron.check_subscriptions'),
                            'purge-logs' => t('admin.bot.cron.purge_logs'),
                        ];
                        ?>
                        <?php foreach ($taskLabels as $task => $taskLabel): ?>
                            <?php $run = $lastRuns[$task] ?? null; ?>
                            <tr>
                                <th scope="row"><span class="admin-table__name"><?= htmlspecialchars($taskLabel, ENT_QUOTES, 'UTF-8') ?></span></th>
                                <td>
                                    <?php if ($run !== null): ?>
                                        <span class="log-badge log-badge--<?= htmlspecialchars((string) $run['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $run['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <span class="admin-table__muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="admin-table__message"><?= htmlspecialchars($run !== null && (string) ($run['error'] ?? '') !== '' ? (string) $run['error'] : '-', ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= htmlspecialchars($run !== null ? format_datetime(new DateTimeImmutable((string) $run['started_at']), true) : '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($run !== null && $run['finished_at'] !== null ? format_datetime(new DateTimeImmutable((string) $run['finished_at']), true) : '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <form method="post" action="/admin/bot/cron">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="task" value="<?= htmlspecialchars($task, ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="button button--secondary admin-table__save" type="submit"><?= htmlspecialchars(t('admin.bot.cron.run'), ENT_QUOTES, 'UTF-8') ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($cronRuns !== []): ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <caption class="visually-hidden"><?= htmlspecialchars(t('admin.bot.cron.heading'), ENT_QUOTES, 'UTF-8') ?></caption>
                        <thead>
                            <tr>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.cron.task'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.cron.last_status'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.cron.error'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.cron.started'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars(t('admin.bot.cron.finished'), ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cronRuns as $run): ?>
                                <tr>
                                    <td><span class="admin-table__name"><?= htmlspecialchars((string) $run['task'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><span class="log-badge log-badge--<?= htmlspecialchars((string) $run['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $run['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><span class="admin-table__message"><?= htmlspecialchars((string) ($run['error'] ?? '') !== '' ? (string) $run['error'] : '-', ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= htmlspecialchars(format_datetime(new DateTimeImmutable((string) $run['started_at']), true), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($run['finished_at'] !== null ? format_datetime(new DateTimeImmutable((string) $run['finished_at']), true) : '-', ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
