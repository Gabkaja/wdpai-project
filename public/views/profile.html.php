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

                    <div class="collection-sort-label">
                        <label for="collection-sort"><?= htmlspecialchars(t('profile.collection.sort_label'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select class="collection-sort" id="collection-sort" name="sort">
                            <option value="rarity"><?= htmlspecialchars(t('profile.collection.sort_rarity'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="name"><?= htmlspecialchars(t('profile.collection.sort_name'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="newest"><?= htmlspecialchars(t('profile.collection.sort_newest'), ENT_QUOTES, 'UTF-8') ?></option>
                        </select>
                    </div>
                </div>

                <div class="collection-filters" role="group" aria-label="<?= htmlspecialchars(t('profile.collection.filters_label'), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="pill" type="button" aria-pressed="true"><?= htmlspecialchars(t('profile.collection.filter_all', ['count' => format_number($uniqueCards)]), ENT_QUOTES, 'UTF-8') ?></button>
                    <button class="pill" type="button" aria-pressed="false"><?= htmlspecialchars(t('profile.collection.filter_owned', ['count' => format_number($uniqueCards)]), ENT_QUOTES, 'UTF-8') ?></button>
                </div>

                <ul class="collection-grid" role="list">
                    <?php foreach ($collection as $item): ?>
                        <?php $card = $item->getCard(); ?>
                        <li>
                            <article class="collection-card rarity-<?= htmlspecialchars($card->getRarityCode()) ?>">
                                <div class="collection-card__media">
                                    <span class="collection-card__code">#<?= htmlspecialchars($card->getCode()) ?></span>
                                    <span class="collection-card__owned"><?= htmlspecialchars(t('profile.collection.quantity', ['count' => format_number($item->getQuantity())]), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="collection-card__icon">
                                        <span class="icon" aria-hidden="true"><?= htmlspecialchars($card->getIcon()) ?></span>
                                    </span>
                                </div>
                                <div class="collection-card__body">
                                    <span class="collection-card__rarity"><?= htmlspecialchars(ucfirst($card->getRarityCode())) ?></span>
                                    <h3 class="collection-card__name">
                                        <a href="/cards/<?= (int) $card->getId() ?>"><?= htmlspecialchars($card->getName()) ?></a>
                                    </h3>
                                    <div class="collection-card__footer">
                                        <span><?= htmlspecialchars(t('profile.collection.rarity_value', ['name' => ucfirst($card->getRarityCode())]), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span><?= htmlspecialchars(t('profile.collection.acquired', ['date' => format_date($item->getAcquiredAt(), 'short')]), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </div>
                            </article>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($uniqueCards === 0): ?>
                    <p class="collection-grid__empty"><?= htmlspecialchars(t('profile.collection.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <div class="collection-footer">
                    <p><?= htmlspecialchars(tn('profile.collection.showing', $uniqueCards, ['total' => format_number($totalCards)]), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </section>

        </div>
    </main>
