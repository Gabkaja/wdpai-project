<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Repository\LeaderboardRepository;

final class LeaderboardController extends AppController
{
    private LeaderboardRepository $leaderboardRepository;

    public function __construct()
    {
        $this->leaderboardRepository = new LeaderboardRepository((new Database())->connect());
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

        $filter = $_GET['filter'] ?? 'top50';
        $filter = is_string($filter) && in_array($filter, ['top50', 'legendary', 'partners'], true) ? $filter : 'top50';

        $podium = $this->leaderboardRepository->top(3);
        $entries = $this->leaderboardRepository->filtered($query, $filter);

        $this->render('leaderboard', [
            'pageTitle' => t('page.leaderboard.title'),
            'podium' => $podium,
            'players' => $entries,
            'query' => $query,
            'filter' => $filter,
        ]);
    }
}
