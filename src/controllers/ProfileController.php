<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Repository\CollectionRepository;
use App\Repository\LeaderboardRepository;

final class ProfileController extends AppController
{
    public function index(): void
    {
        $user = $this->requireLogin();
        $this->noCache();

        $sort = $_GET['sort'] ?? 'rarity';
        $sort = is_string($sort) && in_array($sort, ['rarity', 'name', 'newest'], true) ? $sort : 'rarity';

        $filter = $_GET['filter'] ?? 'all';
        $filter = is_string($filter) && in_array($filter, ['all', 'owned'], true) ? $filter : 'all';

        $pdo = (new Database())->connect();
        $collectionRepository = new CollectionRepository($pdo);
        $summary = $collectionRepository->collectionSummary($user->getId());
        $collection = $collectionRepository->forUser($user->getId(), $sort, $filter === 'owned');
        $entry = (new LeaderboardRepository($pdo))->findByUserId($user->getId());

        $this->render('profile', [
            'pageTitle' => t('page.profile.title'),
            'username' => $user->getUsername(),
            'role' => $user->getRole(),
            'points' => $user->getPoints(),
            'kickPoints' => $user->getKickPoints(),
            'unopenedPacks' => $user->getUnopenedPacks(),
            'joinedAt' => $entry?->getJoinedAt() ?? $user->getCreatedAt(),
            'rank' => $entry?->getRankPosition() ?? 0,
            'totalCards' => $entry?->getTotalCards() ?? $summary['total_quantity'],
            'uniqueCards' => $entry?->getUniqueCards() ?? $summary['unique_owned'],
            'packsOpened' => $entry?->getPacksOpened() ?? 0,
            'rarestCard' => $entry?->getRarestCardName(),
            'collection' => $collection,
            'avatarPath' => $user->getAvatarPath(),
            'avatarUrl' => $this->avatarUrl($user->getAvatarPath()),
            'userId' => $user->getId(),
            'sort' => $sort,
            'filter' => $filter,
            'catalogCardCount' => $summary['unique_total'],
            'ownedCardCount' => $summary['unique_owned'],
        ]);
    }
}
