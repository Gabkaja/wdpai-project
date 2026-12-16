<ul class="card-grid" role="list">
    <?php foreach ($cards as $card): ?>
        <?php $this->partial('card-tile', [
            'card' => $card,
            'showDescription' => true,
            'showDropChance' => true,
        ]); ?>
    <?php endforeach; ?>
</ul>
