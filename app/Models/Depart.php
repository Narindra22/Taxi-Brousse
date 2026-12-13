<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Depart
{
    public function __construct(private PDO $db)
    {
    }

    /** @param array{q?:string,statut?:string,date_debut?:string,date_fin?:string,trajet_id?:int,places_faibles?:string,now?:string,sort?:string,direction?:string} $filters
     *  @return list<array<string, mixed>>
     */
    public function all(array $filters = []): array
    {
        $sortColumns = [
            'date' => 'd.date_heure_depart',
            'depart' => 't.ville_depart',
            'arrivee' => 't.ville_arrivee',
            'statut' => 'd.statut',
            'vehicule' => 'v.immatriculation',
        ];
        $sortColumn = $sortColumns[$filters['sort'] ?? 'date'] ?? 'd.date_heure_depart';
        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
        $where = [];
        $parameters = [];

        if (($filters['q'] ?? '') !== '') {
            $where[] = '(t.ville_depart LIKE :ville_depart OR t.ville_arrivee LIKE :ville_arrivee)';
            $needle = '%' . $filters['q'] . '%';
            $parameters['ville_depart'] = $needle;
            $parameters['ville_arrivee'] = $needle;
        }
        if (($filters['statut'] ?? 'tous') !== 'tous') {
            $where[] = 'd.statut = :statut';
            $parameters['statut'] = $filters['statut'];
        }
        if (($filters['date_debut'] ?? '') !== '') {
            $where[] = 'substr(d.date_heure_depart, 1, 10) >= :date_debut';
            $parameters['date_debut'] = $filters['date_debut'];
        }
        if (($filters['date_fin'] ?? '') !== '') {
            $where[] = 'substr(d.date_heure_depart, 1, 10) <= :date_fin';
            $parameters['date_fin'] = $filters['date_fin'];
        }
        if (($filters['trajet_id'] ?? 0) > 0) {
            $where[] = 'd.trajet_id = :trajet_id';
            $parameters['trajet_id'] = $filters['trajet_id'];
        }
        if (($filters['places_faibles'] ?? '0') === '1') {
            $where[] = "d.statut = 'PROGRAMME' AND t.actif = 1 AND v.statut = 'DISPONIBLE'
                AND datetime(d.date_heure_depart) >= datetime(:now)
                AND v.capacite - COALESCE((SELECT SUM(r.nombre_places) FROM reservations r
                    WHERE r.depart_id = d.id AND r.statut IN ('EN_ATTENTE', 'CONFIRMEE')), 0) <= 2";
            $parameters['now'] = $filters['now'] ?? date('Y-m-d H:i:s');
        }

        $sql = "SELECT d.id, d.trajet_id, d.vehicule_id, d.date_heure_depart, d.statut,
                       t.ville_depart, t.ville_arrivee, t.tarif,
                       v.immatriculation, v.marque, v.modele, v.capacite
                FROM departs d
                JOIN trajets t ON t.id = d.trajet_id
                JOIN vehicules v ON v.id = d.vehicule_id";
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY $sortColumn $direction, d.id ASC";

        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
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
               AND substr(replace(date_heure_depart, 'T', ' '), 1, 16)
                   = substr(replace(:date_heure_depart, 'T', ' '), 1, 16)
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

    public function deletePermanently(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM departs WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    public function cancel(int $id): bool
    {
        $statement = $this->db->prepare("UPDATE departs SET statut = 'ANNULE' WHERE id = :id");
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0 || $this->find($id) !== false;
    }
}
