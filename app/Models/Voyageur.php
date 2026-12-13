<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Voyageur
{
    public function __construct(private PDO $db)
    {
    }

    public function count(string $query = '', bool $includeInactive = false): int
    {
        if ($query === '' && $includeInactive) {
            return (int) $this->db->query('SELECT COUNT(*) FROM voyageurs')->fetchColumn();
        }

        $where = [];
        $parameters = [];
        if (!$includeInactive) {
            $where[] = 'actif = 1';
        }
        if ($query !== '') {
            $where[] = '(nom LIKE :nom OR prenom LIKE :prenom OR telephone LIKE :telephone OR email LIKE :email)';
            $needle = '%' . $query . '%';
            $parameters = ['nom' => $needle, 'prenom' => $needle, 'telephone' => $needle, 'email' => $needle];
        }
        $sql = 'SELECT COUNT(*) FROM voyageurs' . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function all(bool $includeInactive = false): array
    {
        $sql = 'SELECT id, nom, prenom, telephone, email, actif, cree_le FROM voyageurs';
        if (!$includeInactive) {
            $sql .= ' WHERE actif = 1';
        }
        $statement = $this->db->query($sql . ' ORDER BY id DESC');

        return $statement->fetchAll();
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public function paginate(int $page, int $perPage = 10, string $query = '', bool $includeInactive = false): array
    {
        $total = $this->count($query, $includeInactive);
        $offset = ($page - 1) * $perPage;
        $where = [];
        if (!$includeInactive) {
            $where[] = 'actif = 1';
        }
        if ($query !== '') {
            $where[] = '(nom LIKE :nom OR prenom LIKE :prenom OR telephone LIKE :telephone OR email LIKE :email)';
        }
        $sql = 'SELECT id, nom, prenom, telephone, email, actif, cree_le FROM voyageurs';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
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
    public function find(int $id, bool $includeInactive = false): array|false
    {
        $sql = 'SELECT id, nom, prenom, telephone, email, actif, cree_le FROM voyageurs WHERE id = :id';
        if (!$includeInactive) {
            $sql .= ' AND actif = 1';
        }
        $statement = $this->db->prepare($sql);
        $statement->execute(['id' => $id]);

        return $statement->fetch();
    }

    public function create(string $nom, string $prenom, string $telephone, ?string $email): int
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

        return (int) $this->db->lastInsertId();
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

    /** @return 'deactivated'|'already_inactive'|'has_reservations'|'not_found' */
    public function deactivate(int $id): string
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('SELECT actif FROM voyageurs WHERE id = :id');
            $statement->execute(['id' => $id]);
            $active = $statement->fetchColumn();
            if ($active === false) {
                $this->db->rollBack();
                return 'not_found';
            }
            if ((int) $active === 0) {
                $this->db->commit();
                return 'already_inactive';
            }

            $reservations = $this->db->prepare('SELECT 1 FROM reservations WHERE voyageur_id = :id LIMIT 1');
            $reservations->execute(['id' => $id]);
            if ($reservations->fetchColumn() !== false) {
                $this->db->rollBack();
                return 'has_reservations';
            }

            $update = $this->db->prepare('UPDATE voyageurs SET actif = 0 WHERE id = :id');
            $update->execute(['id' => $id]);
            $this->db->commit();
            return 'deactivated';
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function setActive(int $id, bool $active): bool
    {
        $statement = $this->db->prepare('UPDATE voyageurs SET actif = :actif WHERE id = :id');
        $statement->execute(['actif' => $active ? 1 : 0, 'id' => $id]);

        return $statement->rowCount() > 0 || $this->find($id, true) !== false;
    }

    public function deletePermanently(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM voyageurs WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}
