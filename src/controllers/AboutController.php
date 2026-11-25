<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Repository\CardRepository;

final class AboutController extends AppController
{
    public function index(): void
    {
        $pdo = (new Database())->connect();
        $this->render('about', [
            'pageTitle' => t('page.about.title'),
            'edition' => t('about.edition'),
            'cardCount' => count((new CardRepository($pdo))->all()),
            'features' => [
                [
                    'icon' => 'sensors',
                    'rarity' => 'common',
                    'title' => t('about.feature.watch.title'),
                    'description' => t('about.feature.watch.text'),
                ],
                [
                    'icon' => 'inventory_2',
                    'rarity' => 'rare',
                    'title' => t('about.feature.collect.title'),
                    'description' => t('about.feature.collect.text'),
                ],
                [
                    'icon' => 'military_tech',
                    'rarity' => 'epic',
                    'title' => t('about.feature.build.title'),
                    'description' => t('about.feature.build.text'),
                ],
            ],
        ]);
    }
}
