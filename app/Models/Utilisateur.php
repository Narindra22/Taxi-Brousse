<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Utilisateur
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array<string, mixed>|false */
    public function findActiveByEmail(string $email): array|false
    {
        $statement = $this->db->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, u.email_verified_at, u.mot_de_passe_hash, r.nom AS role
             FROM utilisateurs u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email AND u.actif = 1
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);

        return $statement->fetch();
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        return $this->db->query(
            'SELECT u.id, u.nom, u.prenom, u.email, u.actif, r.nom AS role
             FROM utilisateurs u JOIN roles r ON r.id = u.role_id
             ORDER BY u.id DESC'
        )->fetchAll();
    }

    public function create(string $nom, string $prenom, string $email, string $password, string $role): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, role_id)
             VALUES (:nom, :prenom, :email, :hash, (SELECT id FROM roles WHERE nom = :role))'
        );
        $statement->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
        ]);
    }

    /** @return array<string, mixed>|false */
    public function findById(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, prenom, email, mot_de_passe_hash
             FROM utilisateurs WHERE id = :id AND actif = 1 LIMIT 1'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch();
    }

    public function updateProfile(int $id, string $nom, string $prenom, string $email): void
    {
        $statement = $this->db->prepare(
            'UPDATE utilisateurs SET nom = :nom, prenom = :prenom, email = :email
             WHERE id = :id AND actif = 1'
        );
        $statement->execute(['id' => $id, 'nom' => $nom, 'prenom' => $prenom, 'email' => $email]);
    }

    public function updatePassword(int $id, string $password): void
    {
        $statement = $this->db->prepare(
            'UPDATE utilisateurs SET mot_de_passe_hash = :hash WHERE id = :id AND actif = 1'
        );
        $statement->execute(['id' => $id, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
    }

    /** @return array<int, array<string, mixed>> */
    public function roles(): array
    {
        return $this->db->query('SELECT nom, description FROM roles ORDER BY id')->fetchAll();
    }

    public function setRole(int $id, string $role): bool
    {
        $exists = $this->db->prepare('SELECT 1 FROM utilisateurs WHERE id = :id');
        $exists->execute(['id' => $id]);
        if ($exists->fetchColumn() === false) {
            return false;
        }

        $statement = $this->db->prepare(
            'UPDATE utilisateurs SET role_id = (SELECT id FROM roles WHERE nom = :role_to_set)
             WHERE id = :id AND EXISTS (SELECT 1 FROM roles WHERE nom = :role_check)'
        );
        $statement->execute(['id' => $id, 'role_to_set' => $role, 'role_check' => $role]);

        return true;
    }

    public function toggleActive(int $id): bool
    {
        $statement = $this->db->prepare(
            'UPDATE utilisateurs SET actif = CASE actif WHEN 1 THEN 0 ELSE 1 END WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    public function deletePermanently(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM utilisateurs WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}
