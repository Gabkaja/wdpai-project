<?php
$maxUniqueCards = max(array_column($players, 'uniqueCards'));

$formatAgo = static function (int $seconds): string {
    if ($seconds < 60) {
        return tn('overlay.ago.seconds', $seconds);
    }

    return tn('overlay.ago.minutes', intdiv($seconds, 60));
};
?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_lang(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Outfit:wght@600;700;800&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&amp;display=block" rel="stylesheet">
    <link rel="stylesheet" href="/css/overlay.css">
</head>
<body class="overlay-page">
    <main class="overlay">
        <h1 class="visually-hidden"><?= htmlspecialchars(t('overlay.heading'), ENT_QUOTES, 'UTF-8') ?></h1>

        <header class="overlay__header">
            <div class="overlay__brand">
                <span class="overlay__logo">StreamRip</span>
                <span class="overlay__tagline"><?= htmlspecialchars(t('overlay.tagline'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="overlay__status">
                <span class="overlay__badge overlay__badge--live">
                    <span class="overlay__pulse" aria-hidden="true"></span>
                    <?= htmlspecialchars(t('overlay.live'), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span class="overlay__badge">
                    <span class="icon" aria-hidden="true">visibility</span>
                    <?= htmlspecialchars(tn('overlay.viewers', $stats['viewers'], ['count' => format_number($stats['viewers'])]), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span class="overlay__badge overlay__badge--channel">
                    <span class="icon" aria-hidden="true">sensors</span>
                    <?= htmlspecialchars($channel) ?>
                </span>
            </div>
        </header>

        <div class="overlay__content">
            <section class="panel drops" aria-labelledby="drops-title">
                <div class="drops__header">
                    <div>
                        <h2 class="drops__title" id="drops-title"><?= htmlspecialchars(t('overlay.drops.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="drops__subtitle"><?= htmlspecialchars(t('overlay.drops.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <span class="drops__pool">
                        <span class="icon" aria-hidden="true">inventory_2</span>
                        <?= htmlspecialchars(tn('overlay.drops.pool', $stats['activeCards'], ['count' => format_number($stats['activeCards'])]), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <ol class="drops__list" role="list">
                    <?php foreach ($recentDrops as $index => $drop): ?>
                        <?php $imageUrl = $this->cardImageUrl($drop['card']->getImagePath()); ?>
                        <li class="drop rarity-<?= htmlspecialchars($drop['card']->getRarityCode()) ?>">
                            <span class="drop__rank" aria-hidden="true"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>

                            <?php if ($imageUrl !== null): ?>
                                <img class="drop__image" src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($drop['card']->getName(), ENT_QUOTES, 'UTF-8') ?>" width="600" height="840" loading="lazy" decoding="async">
                            <?php else: ?>
                                <span class="drop__icon" aria-hidden="true">
                                    <span class="icon"><?= htmlspecialchars($drop['card']->getIcon()) ?></span>
                                </span>
                            <?php endif; ?>

                            <div class="drop__body">
                                <div class="drop__title-row">
                                    <h3 class="drop__name"><?= htmlspecialchars($drop['card']->getName()) ?></h3>
                                    <span class="rarity-badge"><?= htmlspecialchars($drop['card']->getRarityName()) ?></span>
                                </div>
                                <p class="drop__meta">
                                    <span class="drop__code">#<?= htmlspecialchars($drop['card']->getCode()) ?></span>
                                    <span class="drop__divider" aria-hidden="true">/</span>
                                    <?= htmlspecialchars(t('overlay.drops.dropped_by'), ENT_QUOTES, 'UTF-8') ?> <strong>@<?= htmlspecialchars($drop['username'], ENT_QUOTES, 'UTF-8') ?></strong>
                                </p>
                            </div>

                            <time class="drop__time"><?= htmlspecialchars($formatAgo($drop['secondsAgo'])) ?></time>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>

            <aside class="overlay__side" aria-label="<?= htmlspecialchars(t('overlay.stats.label'), ENT_QUOTES, 'UTF-8') ?>">
                <section class="panel board" aria-labelledby="board-title">
                    <div class="board__header">
                        <h2 class="board__title" id="board-title"><?= htmlspecialchars(t('overlay.collectors.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <span class="board__hint"><?= htmlspecialchars(t('overlay.collectors.unique'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <ol class="board__list" role="list">
                        <?php foreach ($players as $player): ?>
                            <?php $value = (int) round(($player['uniqueCards'] / $maxUniqueCards) * 100); ?>
                            <li class="board__row">
                                <span class="board__rank board__rank--<?= (int) $player['rank'] ?>"><?= htmlspecialchars(format_number($player['rank']), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="board__name"><?= htmlspecialchars($player['username']) ?></span>
                                <span class="board__score"><?= htmlspecialchars(format_number($player['uniqueCards']), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="board__bar" aria-hidden="true">
                                    <span class="board__bar-fill" style="--value: <?= $value ?>%"></span>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>

                <section class="panel stats" aria-labelledby="stats-title">
                    <h2 class="stats__title" id="stats-title"><?= htmlspecialchars(t('overlay.stats.heading'), ENT_QUOTES, 'UTF-8') ?></h2>

                    <dl class="stats__grid">
                        <div class="stat">
                            <dt class="stat__label"><?= htmlspecialchars(t('overlay.stats.packs_opened'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd class="stat__value"><?= htmlspecialchars(format_number($stats['packsOpened']), ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="stat">
                            <dt class="stat__label"><?= htmlspecialchars(t('overlay.stats.legendaries'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd class="stat__value stat__value--gold"><?= htmlspecialchars(format_number($stats['legendaries']), ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="stat">
                            <dt class="stat__label"><?= htmlspecialchars(t('overlay.stats.active_cards'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd class="stat__value"><?= htmlspecialchars(format_number($stats['activeCards']), ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="stat">
                            <dt class="stat__label"><?= htmlspecialchars(t('overlay.stats.viewers'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd class="stat__value"><?= htmlspecialchars(format_number($stats['viewers']), ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    </dl>
                </section>
            </aside>
        </div>

        <footer class="overlay__footer">
            <p class="overlay__ticker">
                <span class="icon" aria-hidden="true">bolt</span>
                <?= htmlspecialchars(t('overlay.footer.ticker'), ENT_QUOTES, 'UTF-8') ?>
            </p>
            <p class="overlay__channel"><?= htmlspecialchars($channel) ?></p>
        </footer>
    </main>
</body>
</html>
