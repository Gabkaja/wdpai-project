<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Repository\CardRepository;
use App\Repository\RarityRepository;
use App\Service\KickClient;

final class DefaultController extends AppController
{
    public function index(): void
    {
        $pdo = (new Database())->connect();
        $cardRepository = new CardRepository($pdo);
        $rarityRepository = new RarityRepository($pdo);

        $query = $_GET['q'] ?? null;
        $query = is_string($query) ? trim($query) : null;

        if ($query === null || $query === '') {
            $query = null;
        } elseif (mb_strlen($query, 'UTF-8') > 100) {
            $query = mb_substr($query, 0, 100, 'UTF-8');
        }

        $selectedRarity = $_GET['rarity'] ?? null;
        $selectedRarity = is_string($selectedRarity) && $selectedRarity !== '' ? $selectedRarity : null;

        $rarities = $rarityRepository->all();
        $rarityCodes = array_map(static fn ($rarity): string => $rarity->getCode(), $rarities);

        if ($selectedRarity !== null && !in_array($selectedRarity, $rarityCodes, true)) {
            $selectedRarity = null;
        }

        $allCards = $cardRepository->all();
        $cards = $cardRepository->filter($selectedRarity, $query);
        $rarityCounts = [];

        foreach ($allCards as $card) {
            $code = $card->getRarityCode();
            $rarityCounts[$code] = ($rarityCounts[$code] ?? 0) + 1;
        }

        $kickClient = new KickClient();
        $isLive = $kickClient->isChannelLive('streamripofficial');

        $this->render('home', [
            'pageTitle' => t('page.home.title'),
            'stream' => [
                'isLive' => $isLive,
                'title' => $isLive ? t('home.stream.title_live') : t('home.stream.title_offline'),
                'channel' => 'kick.com/StreamRipOfficial',
                'channelUrl' => 'https://kick.com/StreamRipOfficial',
                'category' => t('home.stream.category'),
                'chatStatus' => $isLive ? t('home.stream.chat_status_live') : t('home.stream.chat_status_offline'),
                'viewers' => $isLive ? 1420 : 0,
                'server' => $isLive ? t('home.stream.server_live') : '—',
            ],
            'cards' => $cards,
            'rarities' => $rarities,
            'rarityCounts' => $rarityCounts,
            'query' => $query,
            'selectedRarity' => $selectedRarity,
            'totalCards' => count($allCards),
        ]);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => t('page.error.404.title'),
        ]);
    }

    public function serverError(): void
    {
        $this->render('500', [
            'pageTitle' => t('page.error.500.title'),
        ]);
    }

    public function forbidden(): void
    {
        $this->render('403', [
            'pageTitle' => t('page.error.403.title'),
        ]);
    }
}
