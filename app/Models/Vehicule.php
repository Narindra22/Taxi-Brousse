<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Vehicule
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        $statement = $this->db->query(
            'SELECT id, immatriculation, marque, modele, capacite, statut
             FROM vehicules
             ORDER BY immatriculation COLLATE NOCASE'
        );

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|false */
    public function find(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, immatriculation, marque, modele, capacite, statut
             FROM vehicules
             WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch();
    }

    public function registrationExists(string $registration, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM vehicules
                WHERE immatriculation = :immatriculation COLLATE NOCASE';
        if ($exceptId !== null) {
            $sql .= ' AND id != :except_id';
        }

        $statement = $this->db->prepare($sql);
        $parameters = ['immatriculation' => $registration];
        if ($exceptId !== null) {
            $parameters['except_id'] = $exceptId;
        }
        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }

    public function create(
        string $registration,
        ?string $brand,
        ?string $model,
        int $capacity,
        string $status
    ): int {
        $statement = $this->db->prepare(
            'INSERT INTO vehicules (immatriculation, marque, modele, capacite, statut)
             VALUES (:immatriculation, :marque, :modele, :capacite, :statut)'
        );
        $statement->execute([
            'immatriculation' => $registration,
            'marque' => $brand,
            'modele' => $model,
            'capacite' => $capacity,
            'statut' => $status,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $id,
        string $registration,
        ?string $brand,
        ?string $model,
        int $capacity,
        string $status
    ): bool {
        $statement = $this->db->prepare(
            'UPDATE vehicules
             SET immatriculation = :immatriculation,
                 marque = :marque,
                 modele = :modele,
                 capacite = :capacite,
                 statut_avant_inactivation = CASE
                    WHEN :statut_avant = \'INACTIF\' AND statut <> \'INACTIF\' THEN statut
                    WHEN :statut_nettoyage = \'INACTIF\' THEN statut_avant_inactivation
                    ELSE NULL
                 END,
                 statut = :statut
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'immatriculation' => $registration,
            'marque' => $brand,
            'modele' => $model,
            'capacite' => $capacity,
            'statut_avant' => $status,
            'statut_nettoyage' => $status,
            'statut' => $status,
        ]);

        return $statement->rowCount() > 0 || $this->find($id) !== false;
    }

    public function deletePermanently(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM vehicules WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    public function setInactive(int $id): bool
    {
        $statement = $this->db->prepare("UPDATE vehicules SET statut_avant_inactivation = CASE WHEN statut <> 'INACTIF' THEN statut ELSE statut_avant_inactivation END, statut = 'INACTIF' WHERE id = :id");
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0 || $this->find($id) !== false;
    }
}
