    <main class="error-page">
        <section class="error-page__panel" aria-labelledby="error-title">
            <span class="error-page__icon icon" aria-hidden="true">error</span>
            <p class="error-page__code" aria-hidden="true">500</p>

            <h1 class="error-page__title" id="error-title"><?= htmlspecialchars(t('error.500.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="error-page__text">
                <?= htmlspecialchars(t('error.500.text'), ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="error-page__actions">
                <a class="button button--primary" href="/"><?= htmlspecialchars(t('common.back_to_catalog'), ENT_QUOTES, 'UTF-8') ?></a>
                <a class="button button--secondary" href="/cards"><?= htmlspecialchars(t('common.browse_cards'), ENT_QUOTES, 'UTF-8') ?></a>
            </div>

            <p class="error-page__hint"><?= htmlspecialchars(t('common.error_code'), ENT_QUOTES, 'UTF-8') ?> <strong>500 &ndash; <?= htmlspecialchars(t('error.500.reason'), ENT_QUOTES, 'UTF-8') ?></strong></p>
        </section>
    </main>
