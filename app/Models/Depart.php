<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Depart
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array<string, mixed>|false */
    public function find(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT d.id, d.trajet_id, d.vehicule_id, d.date_heure_depart, d.statut,
                    t.ville_depart, t.ville_arrivee, v.immatriculation, v.statut AS statut_vehicule
             FROM departs d
             JOIN trajets t ON t.id = d.trajet_id
             JOIN vehicules v ON v.id = d.vehicule_id
             WHERE d.id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch();
    }

    /** @return list<array<string, mixed>> */
    public function trajetsForForm(?int $currentTrajetId = null): array
    {
        $statement = $this->db->prepare(
            'SELECT id, ville_depart, ville_arrivee
             FROM trajets
             WHERE actif = 1 OR id = :current_id
             ORDER BY ville_depart, ville_arrivee'
        );
        $statement->execute(['current_id' => $currentTrajetId ?? 0]);

        return $statement->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function vehiculesForForm(?int $currentVehiculeId = null): array
    {
        $statement = $this->db->prepare(
            "SELECT id, immatriculation, marque, modele, capacite, statut
             FROM vehicules
             WHERE statut = 'DISPONIBLE' OR id = :current_id
             ORDER BY immatriculation"
        );
        $statement->execute(['current_id' => $currentVehiculeId ?? 0]);

        return $statement->fetchAll();
    }

    public function canUseTrajet(int $id, ?int $currentTrajetId = null): bool
    {
        $statement = $this->db->prepare('SELECT actif FROM trajets WHERE id = :id');
        $statement->execute(['id' => $id]);
        $active = $statement->fetchColumn();

        return $active !== false && ((int) $active === 1 || $currentTrajetId === $id);
    }

    public function canUseVehicule(int $id, ?int $currentVehiculeId = null): bool
    {
        $statement = $this->db->prepare('SELECT statut FROM vehicules WHERE id = :id');
        $statement->execute(['id' => $id]);
        $status = $statement->fetchColumn();

        return $status === 'DISPONIBLE' || ($currentVehiculeId === $id && $status !== false);
    }

    public function isVehicleFreeAt(int $vehicleId, string $dateTime, ?int $exceptDepartId = null): bool
    {
        $statement = $this->db->prepare(
            "SELECT 1 FROM departs
             WHERE vehicule_id = :vehicule_id
               AND date_heure_depart = :date_heure_depart
               AND statut <> 'ANNULE'
               AND id <> :except_id
             LIMIT 1"
        );
        $statement->execute([
            'vehicule_id' => $vehicleId,
            'date_heure_depart' => $dateTime,
            'except_id' => $exceptDepartId ?? 0,
        ]);

        return $statement->fetchColumn() === false;
    }

    public function create(int $trajetId, int $vehiculeId, string $dateTime, string $status): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO departs (trajet_id, vehicule_id, date_heure_depart, statut)
             VALUES (:trajet_id, :vehicule_id, :date_heure_depart, :statut)'
        );
        $statement->execute([
            'trajet_id' => $trajetId,
            'vehicule_id' => $vehiculeId,
            'date_heure_depart' => $dateTime,
            'statut' => $status,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, int $trajetId, int $vehiculeId, string $dateTime, string $status): bool
    {
        $statement = $this->db->prepare(
            'UPDATE departs
             SET trajet_id = :trajet_id,
                 vehicule_id = :vehicule_id,
                 date_heure_depart = :date_heure_depart,
                 statut = :statut
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'trajet_id' => $trajetId,
            'vehicule_id' => $vehiculeId,
            'date_heure_depart' => $dateTime,
            'statut' => $status,
        ]);

        return $statement->rowCount() > 0 || $this->find($id) !== false;
    }
}
