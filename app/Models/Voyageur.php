<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Voyageur
{
    public function __construct(private PDO $db)
    {
    }

    public function count(string $query = ''): int
    {
        if ($query === '') {
            return (int) $this->db->query('SELECT COUNT(*) FROM voyageurs')->fetchColumn();
        }

        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM voyageurs
             WHERE nom LIKE :nom OR prenom LIKE :prenom OR telephone LIKE :telephone OR email LIKE :email'
        );
        $needle = '%' . $query . '%';
        $statement->execute([
            'nom' => $needle,
            'prenom' => $needle,
            'telephone' => $needle,
            'email' => $needle,
        ]);

        return (int) $statement->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        $statement = $this->db->query(
            'SELECT id, nom, prenom, telephone, email, cree_le
             FROM voyageurs
             ORDER BY id DESC'
        );

        return $statement->fetchAll();
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public function paginate(int $page, int $perPage = 10, string $query = ''): array
    {
        $total = $this->count($query);
        $offset = ($page - 1) * $perPage;
        $sql = 'SELECT id, nom, prenom, telephone, email, cree_le FROM voyageurs';
        if ($query !== '') {
            $sql .= ' WHERE nom LIKE :nom OR prenom LIKE :prenom OR telephone LIKE :telephone OR email LIKE :email';
        }
        $sql .= ' ORDER BY id DESC LIMIT :limit OFFSET :offset';
        $statement = $this->db->prepare($sql);
        if ($query !== '') {
            $needle = '%' . $query . '%';
            $statement->bindValue(':nom', $needle, PDO::PARAM_STR);
            $statement->bindValue(':prenom', $needle, PDO::PARAM_STR);
            $statement->bindValue(':telephone', $needle, PDO::PARAM_STR);
            $statement->bindValue(':email', $needle, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return ['items' => $statement->fetchAll(), 'total' => $total];
    }

    /** @return array<string, mixed>|false */
    public function find(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, prenom, telephone, email, cree_le FROM voyageurs WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch();
    }

    public function create(string $nom, string $prenom, string $telephone, ?string $email): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO voyageurs (nom, prenom, telephone, email)
             VALUES (:nom, :prenom, :telephone, :email)'
        );
        $statement->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'telephone' => $telephone,
            'email' => $email,
        ]);
    }

    public function update(int $id, string $nom, string $prenom, string $telephone, ?string $email): bool
    {
        $statement = $this->db->prepare(
            'UPDATE voyageurs SET nom = :nom, prenom = :prenom, telephone = :telephone, email = :email
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'nom' => $nom,
            'prenom' => $prenom,
            'telephone' => $telephone,
            'email' => $email,
        ]);

        return $statement->rowCount() > 0 || $this->find($id) !== false;
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM voyageurs WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}
