<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Repository\CardRepository;
use App\Repository\RarityRepository;

final class CardController extends AppController
{
    private CardRepository $cardRepository;

    private RarityRepository $rarityRepository;

    public function __construct()
    {
        $pdo = (new Database())->connect();
        $this->cardRepository = new CardRepository($pdo);
        $this->rarityRepository = new RarityRepository($pdo);
    }

    public function index(): void
    {
        $query = $_GET['q'] ?? null;
        $query = is_string($query) ? trim($query) : null;

        if ($query === null || $query === '') {
            $query = null;
        } elseif (mb_strlen($query, 'UTF-8') > 100) {
            $query = mb_substr($query, 0, 100, 'UTF-8');
        }

        $selectedRarity = $_GET['rarity'] ?? null;
        $selectedRarity = is_string($selectedRarity) && $selectedRarity !== '' ? $selectedRarity : null;

        $rarities = $this->rarityRepository->all();
        $rarityCodes = array_map(static fn ($rarity): string => $rarity->getCode(), $rarities);

        if ($selectedRarity !== null && !in_array($selectedRarity, $rarityCodes, true)) {
            $selectedRarity = null;
        }

        $allCards = $this->cardRepository->all();
        $rarityCounts = [];

        foreach ($allCards as $card) {
            $code = $card->getRarityCode();
            $rarityCounts[$code] = ($rarityCounts[$code] ?? 0) + 1;
        }

        $this->render('cards', [
            'pageTitle' => t('page.cards.title'),
            'cards' => $this->cardRepository->filter($selectedRarity, $query),
            'rarities' => $rarities,
            'rarityCounts' => $rarityCounts,
            'query' => $query,
            'selectedRarity' => $selectedRarity,
            'totalCards' => count($allCards),
        ]);
    }

    public function show(int $id): void
    {
        $card = $this->cardRepository->find($id);

        if ($card === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => t('page.card.not_found_title'),
            ]);

            return;
        }

        $this->render('card', [
            'pageTitle' => t('page.card.title', ['name' => $card->getName()]),
            'card' => $card,
        ]);
    }
}
