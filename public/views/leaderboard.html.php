    <main class="leaderboard">
        <section class="stream-banner leaderboard-hero" aria-labelledby="leaderboard-title">
            <div class="stream-banner__inner">
                <div class="stream-banner__info">
                    <div class="stream-banner__tags">
                        <span class="badge badge--live">
                            <span class="pulse" aria-hidden="true"></span>
                            <?= htmlspecialchars(t('season.genesis'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="badge badge--category">Stream Rip Kick Drops</span>
                    </div>

                    <h1 class="stream-banner__title" id="leaderboard-title"><?= htmlspecialchars(t('leaderboard.title'), ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="leaderboard-hero__lead"><?= htmlspecialchars(t('leaderboard.lead'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <div class="countdown">
                    <span class="countdown__label">
                        <span class="icon" aria-hidden="true">schedule</span>
                        <?= htmlspecialchars(t('leaderboard.countdown_label'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <div class="countdown__timer" aria-label="<?= htmlspecialchars(t('leaderboard.countdown_aria'), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="countdown__unit"><strong>14</strong><span><?= htmlspecialchars(t('leaderboard.unit.day'), ENT_QUOTES, 'UTF-8') ?></span></span>
                        <span class="countdown__sep" aria-hidden="true">:</span>
                        <span class="countdown__unit"><strong>06</strong><span><?= htmlspecialchars(t('leaderboard.unit.hour'), ENT_QUOTES, 'UTF-8') ?></span></span>
                        <span class="countdown__sep" aria-hidden="true">:</span>
                        <span class="countdown__unit"><strong>42</strong><span><?= htmlspecialchars(t('leaderboard.unit.minute'), ENT_QUOTES, 'UTF-8') ?></span></span>
                        <span class="countdown__sep" aria-hidden="true">:</span>
                        <span class="countdown__unit"><strong>05</strong><span><?= htmlspecialchars(t('leaderboard.unit.second'), ENT_QUOTES, 'UTF-8') ?></span></span>
                    </div>
                </div>
            </div>
        </section>

        <?php
        $displayedEntries = array_merge($podium, $players);
        $maxUniqueCards = $displayedEntries === [] ? 1 : max(1, max(array_map(fn ($entry) => $entry->getUniqueCards(), $displayedEntries)));
        $podiumClasses = ['gold', 'silver', 'bronze'];
        ?>

        <section aria-labelledby="podium-heading">
            <h2 class="visually-hidden" id="podium-heading"><?= htmlspecialchars(t('leaderboard.top3'), ENT_QUOTES, 'UTF-8') ?></h2>

            <ol class="podium" role="list">
                <?php foreach ($podium as $index => $player): ?>
                    <?php
                    $completion = (int) round($player->getUniqueCards() / $maxUniqueCards * 100);
                    $medalLabel = match ($index) {
                        0 => t('leaderboard.medal.gold', ['user' => $player->getUsername()]),
                        1 => t('leaderboard.medal.silver', ['user' => $player->getUsername()]),
                        default => t('leaderboard.medal.bronze', ['user' => $player->getUsername()]),
                    };
                    ?>
                    <li class="podium__item podium__item--<?= $index + 1 ?>">
                        <article class="podium__card podium__card--<?= $podiumClasses[$index] ?>">
                            <span class="podium__badge">
                                <span class="icon" aria-hidden="true">emoji_events</span>
                                <?= htmlspecialchars($medalLabel) ?>
                            </span>

                            <div class="podium__header">
                                <?php $this->partial('avatar', [
                                    'username' => $player->getUsername(),
                                    'avatarPath' => $player->getAvatarPath(),
                                    'avatarUrl' => $this->avatarUrl($player->getAvatarPath()),
                                    'size' => 'md',
                                ]); ?>
                                <div>
                                    <h3 class="podium__name">
                                        <?= htmlspecialchars($player->getUsername()) ?>
                                        <span class="icon" aria-hidden="true">verified</span>
                                    </h3>
                                    <p class="podium__meta"><?= htmlspecialchars(tn('leaderboard.unique_cards', $player->getUniqueCards()), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </div>

                            <div class="progress">
                                <div class="progress__label-row">
                                    <span><?= htmlspecialchars(t('leaderboard.deck_completion'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="progress__value"><?= htmlspecialchars(format_percent($completion, 0), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <span class="progress__track">
                                    <span class="progress__bar" style="width: <?= $completion ?>%"></span>
                                </span>
                            </div>

                            <p class="podium__rarest">
                                <span class="icon" aria-hidden="true">target</span>
                                <?= htmlspecialchars(t('leaderboard.rarest_card', ['name' => $player->getRarestCardName() ?? '--']), ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <p class="podium__packs">
                                <span><?= htmlspecialchars(tn('leaderboard.packs_opened', $player->getPacksOpened()), ENT_QUOTES, 'UTF-8') ?></span>
                                <strong><?= format_number((int) $player->getPacksOpened()) ?></strong>
                            </p>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section class="leaderboard-table" aria-labelledby="table-heading">
            <h2 class="visually-hidden" id="table-heading"><?= htmlspecialchars(t('leaderboard.full_ranking'), ENT_QUOTES, 'UTF-8') ?></h2>

            <?php
            $filterUrl = static function (string $value) use ($query): string {
                $params = ['filter' => $value];

                if ($query !== null) {
                    $params['q'] = $query;
                }

                return '/leaderboard?' . http_build_query($params);
            };
            ?>

            <div class="leaderboard-controls">
                <form class="search" role="search" action="/leaderboard" method="get" data-live-search>
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="icon search__icon" aria-hidden="true"></span>
                    <label class="visually-hidden" for="leaderboard-search"><?= htmlspecialchars(t('leaderboard.search_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input class="search__input" type="search" id="leaderboard-search" name="q" value="<?= htmlspecialchars($query ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(t('leaderboard.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
                </form>

                <div class="filters" role="group" aria-label="<?= htmlspecialchars(t('leaderboard.filters_label'), ENT_QUOTES, 'UTF-8') ?>" data-live-search-results="leaderboard-filters">
                    <a class="pill" href="<?= htmlspecialchars($filterUrl('top50'), ENT_QUOTES, 'UTF-8') ?>"<?= $filter === 'top50' ? ' aria-current="true"' : '' ?>><?= htmlspecialchars(t('leaderboard.filter.top50'), ENT_QUOTES, 'UTF-8') ?></a>
                    <a class="pill" href="<?= htmlspecialchars($filterUrl('legendary'), ENT_QUOTES, 'UTF-8') ?>"<?= $filter === 'legendary' ? ' aria-current="true"' : '' ?>><?= htmlspecialchars(t('leaderboard.filter.legendary'), ENT_QUOTES, 'UTF-8') ?></a>
                    <a class="pill" href="<?= htmlspecialchars($filterUrl('partners'), ENT_QUOTES, 'UTF-8') ?>"<?= $filter === 'partners' ? ' aria-current="true"' : '' ?>><?= htmlspecialchars(t('leaderboard.filter.partners'), ENT_QUOTES, 'UTF-8') ?></a>
                </div>
            </div>

            <div data-live-search-results="leaderboard-table">
                <div class="leaderboard-table__scroll">
                    <table class="ranking">
                    <caption class="visually-hidden"><?= htmlspecialchars(t('leaderboard.caption'), ENT_QUOTES, 'UTF-8') ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('leaderboard.table.rank'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('leaderboard.table.username'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('leaderboard.table.unique_cards'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('leaderboard.packs_opened'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('leaderboard.table.joined'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($players as $player): ?>
                            <?php $completion = (int) round($player->getUniqueCards() / $maxUniqueCards * 100); ?>
                            <tr>
                                <th scope="row">
                                    <span class="ranking__rank ranking__rank--<?= (int) $player->getRankPosition() ?>"><?= (int) $player->getRankPosition() ?></span>
                                </th>
                                <td>
                                    <div class="ranking__player">
                                        <?php $this->partial('avatar', [
                                            'username' => $player->getUsername(),
                                            'avatarPath' => $player->getAvatarPath(),
                                            'avatarUrl' => $this->avatarUrl($player->getAvatarPath()),
                                            'size' => 'sm',
                                        ]); ?>
                                        <div>
                                            <a class="ranking__name" href="/users/<?= (int) $player->getUserId() ?>">
                                                <?= htmlspecialchars($player->getUsername()) ?>
                                                <span class="icon" aria-hidden="true">verified</span>
                                            </a>
                                            <span class="ranking__sub"><?= htmlspecialchars(t('leaderboard.rarest_card', ['name' => $player->getRarestCardName() ?? '--']), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="ranking__cards">
                                        <span class="ranking__value"><?= format_number((int) $player->getUniqueCards()) ?></span>
                                        <span class="progress__track">
                                            <span class="progress__bar" style="width: <?= $completion ?>%"></span>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span class="ranking__packs">
                                        <span class="ranking__value"><?= format_number((int) $player->getPacksOpened()) ?></span>
                                        <?php if ($player->getRankPosition() === 1): ?>
                                            <span class="ranking__tag"><?= htmlspecialchars(t('leaderboard.top_tag'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td>
                                    <time class="ranking__joined" datetime="<?= htmlspecialchars($player->getJoinedAt()->format(DATE_ATOM)) ?>"><?= htmlspecialchars(format_date($player->getJoinedAt(), 'short')) ?></time>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($players === []): ?>
                            <tr>
                                <td class="ranking__empty" colspan="5"><?= htmlspecialchars($query !== null ? t('leaderboard.search_empty') : t('leaderboard.empty'), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="leaderboard-footer">
                <p><?= htmlspecialchars(tn('leaderboard.showing', count($players), ['from' => 1, 'to' => count($players), 'total' => count($players)]), ENT_QUOTES, 'UTF-8') ?></p>
                <nav class="pagination" aria-label="<?= htmlspecialchars(t('leaderboard.pagination_label'), ENT_QUOTES, 'UTF-8') ?>">
                    <a class="pagination__link pagination__link--arrow" href="<?= htmlspecialchars($filterUrl($filter), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('leaderboard.prev_page'), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="icon" aria-hidden="true">chevron_left</span>
                    </a>
                    <a class="pagination__link" href="<?= htmlspecialchars($filterUrl($filter), ENT_QUOTES, 'UTF-8') ?>" aria-current="page">
                        <?= htmlspecialchars(t('leaderboard.page', ['page' => format_number(1)]), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <a class="pagination__link pagination__link--arrow" href="<?= htmlspecialchars($filterUrl($filter), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(t('leaderboard.next_page'), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="icon" aria-hidden="true">chevron_right</span>
                    </a>
                </nav>
            </div>
            </div>
        </section>
        <p class="visually-hidden" role="status" aria-live="polite" aria-atomic="true" data-live-search-announcer></p>
    </main>
