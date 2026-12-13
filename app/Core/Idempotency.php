<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class Idempotency
{
    public static function newKey(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function isValidKey(string $key): bool
    {
        return preg_match('/\A[a-f0-9]{64}\z/', $key) === 1;
    }

    /** @param array<string, mixed> $payload */
    public static function fingerprint(array $payload): string
    {
        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /** @return array{status:'duplicate'|'conflict',resource_id:?int}|null */
    public static function findInCurrentTransaction(
        PDO $db,
        int $userId,
        string $action,
        string $key,
        string $payloadHash
    ): ?array {
        if (!self::isValidKey($key)) {
            throw new InvalidArgumentException('Clé de soumission invalide.');
        }

        $statement = $db->prepare(
            'SELECT user_id, action, payload_hash, resource_id
             FROM idempotency_requests
             WHERE key_hash = :key_hash'
        );
        $statement->execute(['key_hash' => hash('sha256', $key)]);
        $existing = $statement->fetch();
        if ($existing === false) {
            return null;
        }

        if (
            (int) $existing['user_id'] !== $userId
            || $existing['action'] !== $action
            || !hash_equals($existing['payload_hash'], $payloadHash)
        ) {
            return ['status' => 'conflict', 'resource_id' => null];
        }

        return ['status' => 'duplicate', 'resource_id' => (int) $existing['resource_id']];
    }

    public static function pruneExpired(PDO $db): void
    {
        $db->exec("DELETE FROM idempotency_requests WHERE created_at < datetime('now', '-24 hours')");
    }

    public static function recordInCurrentTransaction(
        PDO $db,
        int $userId,
        string $action,
        string $key,
        string $payloadHash,
        int $resourceId
    ): void {
        if (!self::isValidKey($key) || $resourceId < 1) {
            throw new InvalidArgumentException('Référence de soumission invalide.');
        }

        $statement = $db->prepare(
            'INSERT INTO idempotency_requests
                (key_hash, user_id, action, payload_hash, resource_id)
             VALUES (:key_hash, :user_id, :action, :payload_hash, :resource_id)'
        );
        $statement->execute([
            'key_hash' => hash('sha256', $key),
            'user_id' => $userId,
            'action' => $action,
            'payload_hash' => $payloadHash,
            'resource_id' => $resourceId,
        ]);
    }

    /**
     * @param callable(): int $create
     * @return array{status:'created'|'duplicate'|'conflict',resource_id:?int}
     */
    public static function execute(
        PDO $db,
        int $userId,
        string $action,
        string $key,
        string $payloadHash,
        callable $create
    ): array {
        $db->exec('BEGIN IMMEDIATE');
        $transactionOpen = true;

        try {
            self::pruneExpired($db);
            $existing = self::findInCurrentTransaction($db, $userId, $action, $key, $payloadHash);
            if ($existing !== null) {
                $db->exec('ROLLBACK');
                $transactionOpen = false;
                return $existing;
            }

            $resourceId = $create();
            if ($resourceId < 1) {
                throw new RuntimeException('La création n’a pas retourné une référence valide.');
            }

            self::recordInCurrentTransaction($db, $userId, $action, $key, $payloadHash, $resourceId);
            $db->exec('COMMIT');
            $transactionOpen = false;

            return ['status' => 'created', 'resource_id' => $resourceId];
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $db->exec('ROLLBACK');
            }
            throw $exception;
        }
    }
}
