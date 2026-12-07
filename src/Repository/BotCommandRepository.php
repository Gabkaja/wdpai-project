<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\BotCommand;
use PDO;

final class BotCommandRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $statement = $this->pdo->query('SELECT id, command, is_builtin, enabled, cooldown_seconds, response_template FROM bot_commands ORDER BY command');
        $commands = [];
        $aliases = $this->aliasesByCommand();

        foreach ($statement->fetchAll() as $row) {
            $id = (int) $row['id'];
            $commands[] = new BotCommand(
                $id,
                (string) $row['command'],
                (bool) $row['is_builtin'],
                (bool) $row['enabled'],
                (int) $row['cooldown_seconds'],
                $row['response_template'] !== null ? (string) $row['response_template'] : null,
                $aliases[$id] ?? []
            );
        }

        return $commands;
    }

    public function findEnabledByWord(string $word): ?BotCommand
    {
        $statement = $this->pdo->prepare('
            SELECT c.id, c.command, c.is_builtin, c.enabled, c.cooldown_seconds, c.response_template
            FROM bot_commands c
            WHERE c.enabled = TRUE
              AND (c.command = :word OR EXISTS (SELECT 1 FROM bot_command_aliases a WHERE a.command_id = c.id AND a.alias = :word))
            LIMIT 1
        ');
        $statement->execute([':word' => $word]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        $id = (int) $row['id'];
        $aliases = $this->aliasesByCommand($id);

        return new BotCommand(
            $id,
            (string) $row['command'],
            (bool) $row['is_builtin'],
            (bool) $row['enabled'],
            (int) $row['cooldown_seconds'],
            $row['response_template'] !== null ? (string) $row['response_template'] : null,
            $aliases[$id] ?? []
        );
    }

    public function findByWord(string $word): ?BotCommand
    {
        $statement = $this->pdo->prepare('
            SELECT c.id, c.command, c.is_builtin, c.enabled, c.cooldown_seconds, c.response_template
            FROM bot_commands c
            WHERE c.command = :word OR EXISTS (SELECT 1 FROM bot_command_aliases a WHERE a.command_id = c.id AND a.alias = :word)
            LIMIT 1
        ');
        $statement->execute([':word' => $word]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        $id = (int) $row['id'];
        $aliases = $this->aliasesByCommand($id);

        return new BotCommand(
            $id,
            (string) $row['command'],
            (bool) $row['is_builtin'],
            (bool) $row['enabled'],
            (int) $row['cooldown_seconds'],
            $row['response_template'] !== null ? (string) $row['response_template'] : null,
            $aliases[$id] ?? []
        );
    }

    public function update(int $id, bool $enabled, int $cooldownSeconds, ?string $responseTemplate): void
    {
        $statement = $this->pdo->prepare('UPDATE bot_commands SET enabled = :enabled, cooldown_seconds = :cooldown_seconds, response_template = :response_template, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $statement->bindValue(':enabled', $enabled, PDO::PARAM_BOOL);
        $statement->bindValue(':cooldown_seconds', $cooldownSeconds, PDO::PARAM_INT);
        $statement->bindValue(':response_template', $responseTemplate, $responseTemplate === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public function replaceAliases(int $id, array $aliases): void
    {
        $this->pdo->beginTransaction();

        try {
            $delete = $this->pdo->prepare('DELETE FROM bot_command_aliases WHERE command_id = :id');
            $delete->bindValue(':id', $id, PDO::PARAM_INT);
            $delete->execute();

            $insert = $this->pdo->prepare('INSERT INTO bot_command_aliases (alias, command_id) VALUES (:alias, :id)');

            foreach ($aliases as $alias) {
                $insert->bindValue(':alias', $alias, PDO::PARAM_STR);
                $insert->bindValue(':id', $id, PDO::PARAM_INT);
                $insert->execute();
            }

            $this->pdo->commit();
        } catch (\PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($exception->getCode() === '23505') {
                throw new \DomainException('alias_taken');
            }

            throw $exception;
        } catch (\Throwable $throwable) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $throwable;
        }
    }

    public function createCustom(string $command, bool $enabled, int $cooldownSeconds, ?string $responseTemplate): int
    {
        $statement = $this->pdo->prepare('INSERT INTO bot_commands (command, is_builtin, enabled, cooldown_seconds, response_template) VALUES (:command, FALSE, :enabled, :cooldown_seconds, :response_template) RETURNING id');
        $statement->bindValue(':command', $command, PDO::PARAM_STR);
        $statement->bindValue(':enabled', $enabled, PDO::PARAM_BOOL);
        $statement->bindValue(':cooldown_seconds', $cooldownSeconds, PDO::PARAM_INT);
        $statement->bindValue(':response_template', $responseTemplate, $responseTemplate === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        try {
            $statement->execute();
        } catch (\PDOException $exception) {
            if ($exception->getCode() === '23505') {
                throw new \DomainException('command_taken');
            }

            throw $exception;
        }

        return (int) $statement->fetchColumn();
    }

    public function deleteCustom(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM bot_commands WHERE id = :id AND is_builtin = FALSE');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        if ($statement->rowCount() === 0) {
            throw new \DomainException('command_not_found');
        }
    }

    public function enabledNames(): array
    {
        $statement = $this->pdo->query('SELECT command FROM bot_commands WHERE enabled = TRUE ORDER BY command');

        return array_map(static fn (array $row): string => (string) $row['command'], $statement->fetchAll());
    }

    private function aliasesByCommand(?int $commandId = null): array
    {
        if ($commandId === null) {
            $statement = $this->pdo->query('SELECT command_id, alias FROM bot_command_aliases ORDER BY alias');
        } else {
            $statement = $this->pdo->prepare('SELECT command_id, alias FROM bot_command_aliases WHERE command_id = :id ORDER BY alias');
            $statement->bindValue(':id', $commandId, PDO::PARAM_INT);
            $statement->execute();
        }

        $aliases = [];

        foreach ($statement->fetchAll() as $row) {
            $aliases[(int) $row['command_id']][] = (string) $row['alias'];
        }

        return $aliases;
    }
}
