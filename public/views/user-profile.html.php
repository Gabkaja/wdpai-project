    <main class="profile">
        <?php $roleLabel = $role === 'admin' ? t('role.admin') : t('role.viewer'); ?>
        <section class="player-card" aria-labelledby="player-title">
            <header class="player-card__header">
                <?php $this->partial('avatar', [
                    'username' => $username,
                    'avatarPath' => $avatarPath,
                    'avatarUrl' => $avatarUrl,
                    'size' => 'md',
                ]); ?>
                <div class="player-card__identity">
                    <h1 class="player-card__name" id="player-title"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></h1>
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

            <?php if ($isOwner): ?>
                <div class="player-card__actions">
                    <a class="button button--secondary" href="/settings/account">
                        <span class="icon" aria-hidden="true">settings</span>
                        <?= htmlspecialchars(t('user_profile.actions.edit'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($canViewCollection): ?>
            <section class="profile-panel user-collection" aria-labelledby="user-collection-heading" data-user-collection data-user-id="<?= (int) $userId ?>">
                <?php
                $rarityJson = [];

                foreach ($rarities as $rarity) {
                    $rarityJson[] = [
                        'code' => $rarity->getCode(),
                        'name' => $rarity->getName(),
                        'level' => $rarity->getLevel(),
                    ];
                }
                ?>
                <script type="application/json" data-rarities><?= json_encode($rarityJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>

                <div class="profile-panel__head">
                    <div>
                        <h2 class="profile-panel__title" id="user-collection-heading">
                            <span class="icon" aria-hidden="true">inventory</span>
                            <?= htmlspecialchars(t('user_profile.collection.heading'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <?php if ($collectionNotice !== null): ?>
                            <p class="user-collection__notice"><?= htmlspecialchars($collectionNotice, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="collection__toolbar">
                    <label class="collection__label" for="user-collection-rarity"><?= htmlspecialchars(t('user_profile.collection.rarity'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select class="collection__select" id="user-collection-rarity" name="rarity">
                        <option value=""><?= htmlspecialchars(t('user_profile.collection.all_rarities'), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php foreach ($rarities as $rarity): ?>
                            <option value="<?= htmlspecialchars($rarity->getCode(), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($rarity->getName(), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="collection__label" for="user-collection-sort"><?= htmlspecialchars(t('user_profile.collection.sort'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select class="collection__select" id="user-collection-sort" name="sort">
                        <option value="rarity"><?= htmlspecialchars(t('user_profile.collection.sort_rarity'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="name"><?= htmlspecialchars(t('user_profile.collection.sort_name'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="quantity"><?= htmlspecialchars(t('user_profile.collection.sort_quantity'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="recent"><?= htmlspecialchars(t('user_profile.collection.sort_recent'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>

                    <label class="collection__label" for="user-collection-search"><?= htmlspecialchars(t('user_profile.collection.search'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input class="collection__input" id="user-collection-search" name="q" type="search" placeholder="<?= htmlspecialchars(t('user_profile.collection.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <p class="collection__loading" hidden><?= htmlspecialchars(t('user_profile.collection.loading'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="visually-hidden" data-user-collection-live role="status" aria-live="polite"></p>

                <ol class="collection__grid" role="list" data-collection-list></ol>

                <div class="collection__empty" hidden>
                    <p class="collection__empty-text"><?= htmlspecialchars(t('user_profile.collection.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <button class="button button--secondary collection__load-more" type="button" data-action="load-more" hidden><?= htmlspecialchars(t('user_profile.collection.load_more'), ENT_QUOTES, 'UTF-8') ?></button>

                <div class="collection__error" hidden role="alert">
                    <p class="collection__error-message"></p>
                    <button class="button button--primary collection__retry" type="button"><?= htmlspecialchars(t('user_profile.collection.retry'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>

                <template data-template="collection-item">
                    <li class="collection__card">
                        <img class="collection__image" alt="" width="600" height="840" loading="lazy" decoding="async" hidden>
                        <span class="collection__chip rarity-chip" aria-hidden="true"></span>
                        <span class="collection__name"></span>
                        <span class="collection__quantity">&times;1</span>
                    </li>
                </template>
            </section>

            <script type="module" src="/js/users/collection.js"></script>
        <?php else: ?>
            <section class="profile-panel user-collection" aria-labelledby="user-collection-heading">
                <div class="profile-panel__head">
                    <h2 class="profile-panel__title" id="user-collection-heading">
                        <span class="icon" aria-hidden="true">inventory</span>
                        <?= htmlspecialchars(t('user_profile.collection.heading'), ENT_QUOTES, 'UTF-8') ?>
                    </h2>
                </div>
                <p class="user-collection__private"><?= htmlspecialchars(t('user_profile.collection.private'), ENT_QUOTES, 'UTF-8') ?></p>
            </section>
        <?php endif; ?>
    </main>
