<?php

declare(strict_types=1);

namespace App\Session;

use App\Database;
use PDO;
use SessionHandlerInterface;

final class DatabaseSessionHandler implements SessionHandlerInterface
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connect();
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->pdo->prepare(
            'SELECT data FROM sessions
             WHERE id = :id AND expires_at > :now'
        );

        $stmt->execute([
            'id' => $id,
            'now' => time(),
        ]);

        $data = $stmt->fetchColumn();

        return $data === false ? '' : (string) $data;
    }

    public function write(string $id, string $data): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO sessions (id, data, expires_at)
             VALUES (:id, :data, :expires_at)
             ON CONFLICT (id)
             DO UPDATE SET
                data = EXCLUDED.data,
                expires_at = EXCLUDED.expires_at'
        );

        return $stmt->execute([
            'id' => $id,
            'data' => $data,
            'expires_at' => time() + (int) ini_get('session.gc_maxlifetime'),
        ]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM sessions WHERE id = :id'
        );

        return $stmt->execute(['id' => $id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM sessions WHERE expires_at <= :now'
        );

        $stmt->execute(['now' => time()]);

        return $stmt->rowCount();
    }
}
