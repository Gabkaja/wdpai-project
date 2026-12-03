    <main>
        <h1><?= htmlspecialchars(t('cards.heading'), ENT_QUOTES, 'UTF-8') ?></h1>

        <section aria-labelledby="cards-heading">
            <h2 id="cards-heading"><?= htmlspecialchars(t('cards.overview'), ENT_QUOTES, 'UTF-8') ?></h2>
            <?php $this->partial('card-list', ['cards' => $cards]); ?>
        </section>
    </main>