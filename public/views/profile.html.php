    <main class="profile">
        <?php $flash = $flash ?? null; ?>
        <?php $avatarPath = $avatarPath ?? null; ?>
        <?php $avatarUrl = $avatarUrl ?? null; ?>
        <?php $roleLabel = $role === 'admin' ? t('role.admin') : t('role.viewer'); ?>
        <?php if ($flash !== null): ?>
            <div class="auth-alert<?= $flash['type'] === 'error' ? ' auth-alert--error' : '' ?>" role="alert">
                <span class="icon" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
                <p class="auth-alert__text"><?= htmlspecialchars(flash_message($flash), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <section class="player-card" aria-labelledby="player-title">
            <header class="player-card__header">
                <?php $this->partial('avatar', [
                    'username' => $username,
                    'avatarPath' => $avatarPath,
                    'avatarUrl' => $avatarUrl,
                    'size' => 'md',
                ]); ?>
                <div class="player-card__identity">
                    <h1 class="player-card__name" id="player-title"><?= htmlspecialchars($username) ?></h1>
                    <span class="player-card__role"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    <p class="player-card__joined"><?= htmlspecialchars(t('profile.joined', ['date' => format_date($joinedAt)]), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </header>

            <dl class="player-card__stats">
                <div class="player-card__stat player-card__stat--rank">
                    <dt><?= htmlspecialchars(t('profile.stats.rank'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd>#<?= htmlspecialchars(format_number($rank), ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="player-card__stat">
                    <dt><?= htmlspecialchars(t('common.points'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd><?= htmlspecialchars(format_number($points), ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="player-card__stat">
                    <dt><?= htmlspecialchars(t('common.kick_points'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd><?= htmlspecialchars(format_number($kickPoints), ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="player-card__stat">
                    <dt><?= htmlspecialchars(t('packs.stat.unopened'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd><?= htmlspecialchars(format_number($unopenedPacks), ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="player-card__stat">
                    <dt><?= htmlspecialchars(t('profile.stats.total_cards'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd><?= htmlspecialchars(format_number($totalCards), ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="player-card__stat">
                    <dt><?= htmlspecialchars(t('profile.stats.unique_cards'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd><?= htmlspecialchars(format_number($uniqueCards), ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="player-card__stat">
                    <dt><?= htmlspecialchars(t('profile.stats.packs_opened'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd><?= htmlspecialchars(format_number($packsOpened), ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div class="player-card__stat player-card__stat--rarest">
                    <dt><?= htmlspecialchars(t('profile.stats.rarest_card'), ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd><?= $rarestCard !== null && $rarestCard !== '' ? htmlspecialchars($rarestCard, ENT_QUOTES, 'UTF-8') : '&mdash;' ?></dd>
                </div>
            </dl>

            <div class="player-card__actions">
                <a class="button button--primary" href="/packs">
                    <span class="icon" aria-hidden="true">playing_cards</span>
                    <?= htmlspecialchars(t('packs.open.heading'), ENT_QUOTES, 'UTF-8') ?>
                </a>
                <a class="button button--secondary" href="/settings/account">
                    <span class="icon" aria-hidden="true">settings</span>
                    <?= htmlspecialchars(t('user_menu.settings'), ENT_QUOTES, 'UTF-8') ?>
                </a>
                <a class="button button--secondary" href="/users/<?= (int) $userId ?>">
                    <span class="icon" aria-hidden="true">person</span>
                    <?= htmlspecialchars(t('profile.actions.public'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </section>

        <div class="profile-layout">
            <div class="profile-sidebar">
                <section class="profile-panel" aria-labelledby="redeem-heading">
                    <div class="profile-panel__head">
                        <h2 class="profile-panel__title" id="redeem-heading">
                            <span class="icon" aria-hidden="true">redeem</span>
                            <?= htmlspecialchars(t('profile.promo.heading'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                    </div>

                    <form class="profile-panel__form" method="post" action="/profile/redeem">
                        <label for="promo-code"><?= htmlspecialchars(t('profile.promo.code'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" id="promo-code" name="code" placeholder="<?= htmlspecialchars(t('profile.promo.placeholder'), ENT_QUOTES, 'UTF-8') ?>" required autocomplete="off">
                        <button class="button button--primary" type="submit">
                            <span class="icon" aria-hidden="true">redeem</span>
                            <?= htmlspecialchars(t('profile.promo.submit'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </form>

                    <?php
                    $lastRedeemedParts = array_pad(explode('{code}', t('profile.promo.last_redeemed'), 2), 2, '');
                    ?>
                    <p class="profile-panel__text profile-panel__status" role="status" aria-live="polite">
                        <?= htmlspecialchars($lastRedeemedParts[0], ENT_QUOTES, 'UTF-8') ?><strong>STREAM-HYPER-24</strong><?= htmlspecialchars($lastRedeemedParts[1], ENT_QUOTES, 'UTF-8') ?>
                        <span class="profile-panel__success"><?= htmlspecialchars(t('profile.promo.success'), ENT_QUOTES, 'UTF-8') ?></span>
                    </p>
                </section>
            </div>

            <section class="profile-panel profile-collection" aria-labelledby="collection-heading">
                <div class="profile-panel__head">
                    <div>
                        <h2 class="profile-panel__title" id="collection-heading">
                            <span class="icon" aria-hidden="true">style</span>
                            <?= htmlspecialchars(t('profile.collection.heading'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <p class="profile-panel__text"><?= htmlspecialchars(t('profile.collection.description'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <form class="collection-sort-label" method="get" action="/profile" data-profile-collection-form data-live-search>
                        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">
                        <label for="collection-sort"><?= htmlspecialchars(t('profile.collection.sort_label'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select class="collection-sort" id="collection-sort" name="sort" data-profile-collection-sort>
                            <option value="rarity"<?= $sort === 'rarity' ? ' selected' : '' ?>><?= htmlspecialchars(t('profile.collection.sort_rarity'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="name"<?= $sort === 'name' ? ' selected' : '' ?>><?= htmlspecialchars(t('profile.collection.sort_name'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>><?= htmlspecialchars(t('profile.collection.sort_newest'), ENT_QUOTES, 'UTF-8') ?></option>
                        </select>
                        <noscript>
                            <button class="button button--secondary" type="submit"><?= htmlspecialchars(t('common.apply'), ENT_QUOTES, 'UTF-8') ?></button>
                        </noscript>
                    </form>
                </div>

                <?php
                $filterUrl = static function (string $value) use ($sort): string {
                    return '/profile?' . http_build_query(['filter' => $value, 'sort' => $sort]);
                };
                ?>

                <div class="collection-filters" role="group" aria-label="<?= htmlspecialchars(t('profile.collection.filters_label'), ENT_QUOTES, 'UTF-8') ?>" data-live-search-results="profile-filters">
                    <a class="pill" href="<?= htmlspecialchars($filterUrl('all'), ENT_QUOTES, 'UTF-8') ?>"<?= $filter === 'all' ? ' aria-current="true"' : '' ?>><?= htmlspecialchars(t('profile.collection.filter_all', ['count' => format_number($catalogCardCount)]), ENT_QUOTES, 'UTF-8') ?></a>
                    <a class="pill" href="<?= htmlspecialchars($filterUrl('owned'), ENT_QUOTES, 'UTF-8') ?>"<?= $filter === 'owned' ? ' aria-current="true"' : '' ?>><?= htmlspecialchars(t('profile.collection.filter_owned', ['count' => format_number($ownedCardCount)]), ENT_QUOTES, 'UTF-8') ?></a>
                </div>

                <div class="profile-collection__results" data-live-search-results="profile-results">
                <ul class="collection-grid" role="list">
                    <?php foreach ($collection as $item): ?>
                        <?php
                        $card = $item->getCard();
                        $owned = $item->getQuantity() > 0;
                        $acquiredAt = $item->getAcquiredAt();
                        $imageUrl = $this->cardImageUrl($card->getImagePath());
                        ?>
                        <li>
                            <article class="collection-card rarity-<?= htmlspecialchars($card->getRarityCode()) ?><?= $owned ? '' : ' collection-card--locked' ?>">
                                <div class="collection-card__media">
                                    <span class="collection-card__code">#<?= htmlspecialchars($card->getCode()) ?></span>
                                    <?php if ($owned): ?>
                                        <span class="collection-card__owned"><?= htmlspecialchars(t('profile.collection.quantity', ['count' => format_number($item->getQuantity())]), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($imageUrl !== null): ?>
                                            <img class="collection-card__image" src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($card->getName(), ENT_QUOTES, 'UTF-8') ?>" width="600" height="840" loading="lazy" decoding="async">
                                        <?php else: ?>
                                            <span class="collection-card__icon">
                                                <span class="icon" aria-hidden="true"><?= htmlspecialchars($card->getIcon()) ?></span>
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="icon" aria-hidden="true">lock</span>
                                    <?php endif; ?>
                                </div>
                                <div class="collection-card__body">
                                    <span class="collection-card__rarity"><?= htmlspecialchars(ucfirst($card->getRarityCode())) ?></span>
                                    <h3 class="collection-card__name">
                                        <a href="/cards/<?= (int) $card->getId() ?>"><?= htmlspecialchars($card->getName()) ?></a>
                                    </h3>
                                    <div class="collection-card__footer">
                                        <span><?= htmlspecialchars(t('profile.collection.rarity_value', ['name' => ucfirst($card->getRarityCode())]), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($owned && $acquiredAt !== null): ?>
                                            <span><?= htmlspecialchars(t('profile.collection.acquired', ['date' => format_date($acquiredAt, 'short')]), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php else: ?>
                                            <span class="collection-card__locked"><?= htmlspecialchars(t('profile.collection.not_owned'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($collection === []): ?>
                    <p class="collection-grid__empty"><?= htmlspecialchars(t('profile.collection.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <div class="collection-footer">
                    <p><?= htmlspecialchars(tn('profile.collection.showing', count($collection), ['total' => format_number($totalCards)]), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                </div>
                <p class="visually-hidden" role="status" aria-live="polite" aria-atomic="true" data-live-search-announcer></p>
            </section>

        </div>
    </main>
