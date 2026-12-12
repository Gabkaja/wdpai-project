<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Card;
use PDO;

final class CardRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        return $this->filter(null, null);
    }

    public function count(): int
    {
        $statement = $this->pdo->query('SELECT COUNT(*) FROM cards');

        return (int) $statement->fetchColumn();
    }

    public function filter(?string $rarityCode, ?string $query): array
    {
        $conditions = [];
        $params = [];

        if ($rarityCode !== null) {
            $conditions[] = 'r.code = :rarity_code';
            $params[':rarity_code'] = $rarityCode;
        }

        if ($query !== null) {
            $pattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
            $conditions[] = "(c.name ILIKE :query_name ESCAPE E'\\\\' OR c.code ILIKE :query_code ESCAPE E'\\\\')";
            $params[':query_name'] = $pattern;
            $params[':query_code'] = $pattern;
        }

        $sql = 'SELECT c.id, c.name, c.code, c.drop_chance, c.icon, c.description, c.image_path, c.created_at, r.code AS rarity_code, r.name AS rarity_name FROM cards c JOIN rarities r ON r.id = c.rarity_id';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY c.id';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        $cards = [];

        foreach ($statement->fetchAll() as $row) {
            $cards[] = $this->mapRowToCard($row);
        }

        return $cards;
    }

    public function usageByCard(): array
    {
        $statement = $this->pdo->query('SELECT c.id, (SELECT COUNT(*) FROM user_cards uc WHERE uc.card_id = c.id) AS holder_count, EXISTS (SELECT 1 FROM pack_opening_cards poc WHERE poc.card_id = c.id) AS in_history FROM cards c');
        $usage = [];

        foreach ($statement->fetchAll() as $row) {
            $usage[(int) $row['id']] = [
                'holders' => (int) $row['holder_count'],
                'in_history' => (bool) $row['in_history'],
            ];
        }

        return $usage;
    }

    public function create(string $name, string $rarityCode, string $code, float $dropChance, string $icon, string $description): int
    {
        $statement = $this->pdo->prepare('INSERT INTO cards (name, rarity_id, code, drop_chance, icon, description) SELECT :name, id, :code, :drop_chance, :icon, :description FROM rarities WHERE code = :rarity_code RETURNING id');

        try {
            $statement->execute([
                ':name' => $name,
                ':code' => $code,
                ':drop_chance' => $dropChance,
                ':icon' => $icon,
                ':description' => $description,
                ':rarity_code' => $rarityCode,
            ]);
        } catch (\PDOException $exception) {
            if ($exception->getCode() === '23505') {
                throw new \DomainException('card_code_taken');
            }

            throw $exception;
        }

        $id = $statement->fetchColumn();

        if ($id === false) {
            throw new \DomainException('rarity_not_found');
        }

        return (int) $id;
    }

    public function update(int $id, string $name, string $rarityCode, string $code, float $dropChance, string $icon, string $description): void
    {
        $statement = $this->pdo->prepare('UPDATE cards SET name = :name, rarity_id = r.id, code = :code, drop_chance = :drop_chance, icon = :icon, description = :description FROM rarities r WHERE cards.id = :id AND r.code = :rarity_code');

        try {
            $statement->execute([
                ':id' => $id,
                ':name' => $name,
                ':code' => $code,
                ':drop_chance' => $dropChance,
                ':icon' => $icon,
                ':description' => $description,
                ':rarity_code' => $rarityCode,
            ]);
        } catch (\PDOException $exception) {
            if ($exception->getCode() === '23505') {
                throw new \DomainException('card_code_taken');
            }

            throw $exception;
        }

        if ($statement->rowCount() === 0) {
            throw new \DomainException('card_not_found');
        }
    }

    public function updateImagePath(int $id, ?string $imagePath): void
    {
        $statement = $this->pdo->prepare('UPDATE cards SET image_path = :image_path WHERE id = :id');
        $statement->bindValue(':image_path', $imagePath, $imagePath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public function delete(int $id): void
    {
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare('SELECT EXISTS (SELECT 1 FROM user_cards WHERE card_id = :user_card_id) OR EXISTS (SELECT 1 FROM pack_opening_cards WHERE card_id = :opening_card_id)');
            $statement->execute([
                ':user_card_id' => $id,
                ':opening_card_id' => $id,
            ]);

            if ((bool) $statement->fetchColumn()) {
                throw new \DomainException('card_in_use');
            }

            $delete = $this->pdo->prepare('DELETE FROM cards WHERE id = :id');
            $delete->execute([':id' => $id]);

            if ($delete->rowCount() === 0) {
                throw new \DomainException('card_not_found');
            }

            $this->pdo->commit();
        } catch (\Throwable $throwable) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($throwable instanceof \PDOException && $throwable->getCode() === '23503') {
                throw new \DomainException('card_in_use');
            }

            throw $throwable;
        }
    }

    public function find(int $id): ?Card
    {
        $statement = $this->pdo->prepare('SELECT c.id, c.name, c.code, c.drop_chance, c.icon, c.description, c.image_path, c.created_at, r.code AS rarity_code, r.name AS rarity_name FROM cards c JOIN rarities r ON r.id = c.rarity_id WHERE c.id = :id');

        $statement->execute([':id' => $id]);

        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return $this->mapRowToCard($row);
    }

    private function mapRowToCard(array $row): Card
    {
        return new Card(
            (int) $row['id'],
            $row['name'],
            $row['rarity_code'],
            $row['rarity_name'],
            $row['code'],
            (float) $row['drop_chance'],
            $row['icon'],
            $row['description'],
            $row['created_at'],
            $row['image_path'] !== null ? (string) $row['image_path'] : null
        );
    }
}
