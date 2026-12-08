<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LeaderboardEntry;
use DateTimeImmutable;
use PDO;

final class LeaderboardRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        return $this->filtered(null, 'all');
    }

    public function filtered(?string $query, string $filter): array
    {
        $conditions = [];
        $params = [];

        if ($query !== null) {
            $conditions[] = 'lv.username ILIKE :query ' . "ESCAPE '" . '\\' . "'";
            $params[':query'] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
        }

        if ($filter === 'legendary') {
            $conditions[] = "EXISTS (SELECT 1 FROM user_cards uc JOIN cards c ON c.id = uc.card_id JOIN rarities r ON r.id = c.rarity_id WHERE uc.user_id = lv.user_id AND r.code = 'legendary')";
        }

        if ($filter === 'partners') {
            $conditions[] = 'EXISTS (SELECT 1 FROM kick_accounts ka WHERE ka.user_id = lv.user_id)';
        }

        $sql = $this->baseQuery();

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY lv.rank_position, lv.username';

        if ($filter === 'top50') {
            $sql .= ' LIMIT 50';
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $this->mapRows($statement->fetchAll());
    }

    public function top(int $limit): array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' ORDER BY lv.rank_position, lv.username LIMIT :limit');
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $this->mapRows($statement->fetchAll());
    }

    public function findByUserId(int $userId): ?LeaderboardEntry
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE lv.user_id = :user_id');
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return $this->mapRowToLeaderboardEntry($row);
    }

    private function mapRows(array $rows): array
    {
        $entries = [];

        foreach ($rows as $row) {
            $entries[] = $this->mapRowToLeaderboardEntry($row);
        }

        return $entries;
    }

    private function baseQuery(): string
    {
        return 'SELECT lv.user_id, lv.username, lv.total_cards, lv.unique_cards, lv.rank_position, lv.joined_at, lv.rarest_card_name, lv.packs_opened, u.avatar_path FROM leaderboard_view lv JOIN users u ON u.id = lv.user_id';
    }

    private function mapRowToLeaderboardEntry(array $row): LeaderboardEntry
    {
        return new LeaderboardEntry(
            (int) $row['user_id'],
            $row['username'],
            (int) $row['total_cards'],
            (int) $row['unique_cards'],
            (int) $row['rank_position'],
            new DateTimeImmutable($row['joined_at']),
            $row['rarest_card_name'],
            (int) $row['packs_opened'],
            $row['avatar_path']
        );
    }
}
