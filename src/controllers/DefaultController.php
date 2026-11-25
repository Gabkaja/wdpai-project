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

        $cards = $cardRepository->all();
        $rarities = $rarityRepository->all();

        $rarityCounts = [];

        foreach ($cards as $card) {
            $code = $card->getRarityCode();
            $rarityCounts[$code] = ($rarityCounts[$code] ?? 0) + 1;
        }

        $kickClient = new KickClient();
        $isLive = $kickClient->isChannelLive('streamripofficial');

        $this->render('home', [
            'pageTitle' => 'StreamRip – Card Catalog',
            'stream' => [
                'isLive' => $isLive,
                'title' => $isLive ? 'HUGE TCG CARD OPENING EDITION 1! 🔥 DROPPING LEGENDARIES FOR VIEWERS' : 'Stream is offline',
                'channel' => 'kick.com/StreamRipOfficial',
                'channelUrl' => 'https://kick.com/StreamRipOfficial',
                'category' => 'TCG / Card Opening • Season 1',
                'chatStatus' => $isLive ? 'Active' : 'Offline',
                'viewers' => $isLive ? 1420 : 0,
                'server' => $isLive ? 'EU-Warsaw • Sync Pool #184' : '—',
            ],
            'cards' => $cards,
            'rarities' => $rarities,
            'rarityCounts' => $rarityCounts,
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
