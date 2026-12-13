<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class AuditLog
{
    public function __construct(private PDO $db) {}

    public function record(?int $actorId, string $action, ?string $targetType = null, ?int $targetId = null, array $details = []): void
    {
        $q = $this->db->prepare('INSERT INTO audit_logs(actor_user_id,action,target_type,target_id,details) VALUES(:actor,:action,:type,:target,:details)');
        $q->execute([
            'actor' => $actorId, 'action' => $action, 'type' => $targetType, 'target' => $targetId,
            'details' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    public function latest(int $limit = 25, int $offset = 0, string $action = '', string $user = '', string $from = '', string $to = ''): array
    {
        $sql = 'SELECT a.id,a.action,a.target_type,a.target_id,a.details,a.created_at,u.nom,u.prenom,u.email FROM audit_logs a LEFT JOIN utilisateurs u ON u.id=a.actor_user_id WHERE (:action = \'\' OR a.action = :action) AND (:user = \'\' OR CAST(a.actor_user_id AS TEXT) = :user OR u.email LIKE :email) AND (:from = \'\' OR date(a.created_at) >= date(:from)) AND (:to = \'\' OR date(a.created_at) <= date(:to)) ORDER BY a.id DESC LIMIT :lim OFFSET :offset';
        $q = $this->db->prepare($sql);
        $q->bindValue('action', $action); $q->bindValue('user', $user); $q->bindValue('email', '%' . $user . '%');
        $q->bindValue('from', $from); $q->bindValue('to', $to);
        $q->bindValue('lim', max(1, min(100, $limit)), PDO::PARAM_INT);
        $q->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $q->execute();
        return $q->fetchAll();
    }

    public function count(string $action = '', string $user = '', string $from = '', string $to = ''): int
    {
        $q = $this->db->prepare('SELECT COUNT(*) FROM audit_logs a LEFT JOIN utilisateurs u ON u.id=a.actor_user_id WHERE (:action = \'\' OR a.action = :action) AND (:user = \'\' OR CAST(a.actor_user_id AS TEXT) = :user OR u.email LIKE :email) AND (:from = \'\' OR date(a.created_at) >= date(:from)) AND (:to = \'\' OR date(a.created_at) <= date(:to))');
        $q->execute(['action' => $action, 'user' => $user, 'email' => '%' . $user . '%', 'from' => $from, 'to' => $to]);
        return (int) $q->fetchColumn();
    }
}
