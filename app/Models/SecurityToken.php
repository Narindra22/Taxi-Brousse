<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class SecurityToken
{
    public function __construct(private PDO $db) {}

    public function requestLimitReached(string $purpose, string $subject): bool
    {
        $hash = hash('sha256', strtolower(trim($subject)));
        $q = $this->db->prepare('SELECT window_started_at, request_count, window_started_at >= datetime(\'now\', \'-1 hour\') AS window_active FROM security_request_limits WHERE purpose = :p AND subject_hash = :h');
        $q->execute(['p' => $purpose, 'h' => $hash]);
        $row = $q->fetch();
        if (!$row || (int) $row['window_active'] !== 1) {
            $up = $this->db->prepare('INSERT INTO security_request_limits(purpose, subject_hash, window_started_at, request_count) VALUES(:p,:h,datetime(\'now\'),1) ON CONFLICT(purpose,subject_hash) DO UPDATE SET window_started_at=datetime(\'now\'),request_count=1');
            $up->execute(['p' => $purpose, 'h' => $hash]);
            return false;
        }
        if ((int) $row['request_count'] >= 3) return true;
        $up = $this->db->prepare('UPDATE security_request_limits SET request_count=request_count+1 WHERE purpose=:p AND subject_hash=:h');
        $up->execute(['p' => $purpose, 'h' => $hash]);
        return false;
    }

    public function issue(int $userId, string $purpose, ?string $email = null): string
    {
        $this->db->prepare('UPDATE account_security_tokens SET used_at=datetime(\'now\') WHERE user_id=:id AND purpose=:p AND used_at IS NULL')->execute(['id' => $userId, 'p' => $purpose]);
        $raw = bin2hex(random_bytes(32));
        $ttl = $purpose === 'PASSWORD_RESET' ? '+30 minutes' : '+24 hours';
        $q = $this->db->prepare('INSERT INTO account_security_tokens(user_id,purpose,token_hash,email_to_verify,expires_at) VALUES(:u,:p,:h,:e,datetime(\'now\',:ttl))');
        $q->execute(['u' => $userId, 'p' => $purpose, 'h' => hash('sha256', $raw), 'e' => $email, 'ttl' => $ttl]);
        return $raw;
    }

    public function consume(string $raw, string $purpose, ?int $userId = null): array|false
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $raw)) return false;
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('SELECT id,user_id,email_to_verify FROM account_security_tokens WHERE token_hash=:h AND purpose=:p AND (:uid IS NULL OR user_id=:uid) AND used_at IS NULL AND expires_at > datetime(\'now\')');
            $q->execute(['h' => hash('sha256', $raw), 'p' => $purpose, 'uid' => $userId]);
            $row = $q->fetch();
            if (!$row) { $this->db->rollBack(); return false; }
            $mark = $this->db->prepare('UPDATE account_security_tokens SET used_at=datetime(\'now\') WHERE id=:id AND used_at IS NULL');
            $mark->execute(['id' => $row['id']]);
            if ($mark->rowCount() !== 1) { $this->db->rollBack(); return false; }
            $this->db->commit();
            return $row;
        } catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
}
