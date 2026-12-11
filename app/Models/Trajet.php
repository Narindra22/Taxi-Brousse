<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Trajet
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        $statement = $this->db->query(
            'SELECT id, ville_depart, ville_arrivee, distance_km, tarif, actif
             FROM trajets
             ORDER BY ville_depart, ville_arrivee'
        );

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|false */
    public function find(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id, ville_depart, ville_arrivee, distance_km, duree_estimee_minutes, tarif, actif
             FROM trajets WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch();
    }

    /**
     * @return array{trajet: array<string, mixed>, departs: array<int, array<string, mixed>>}|false
     */
    public function findWithDeparts(int $id): array|false
    {
        $statement = $this->db->prepare(
            'SELECT t.id, t.ville_depart, t.ville_arrivee, t.distance_km,
                    t.duree_estimee_minutes, t.tarif, t.actif,
                    d.id AS depart_id, d.date_heure_depart, d.statut AS depart_statut,
                    v.immatriculation, v.marque, v.modele
             FROM trajets t
             LEFT JOIN departs d ON d.trajet_id = t.id
             LEFT JOIN vehicules v ON v.id = d.vehicule_id
             WHERE t.id = :id
             ORDER BY d.date_heure_depart, d.id'
        );
        $statement->execute(['id' => $id]);
        $rows = $statement->fetchAll();

        if ($rows === []) {
            return false;
        }

        $firstRow = $rows[0];
        $trajet = [
            'id' => $firstRow['id'],
            'ville_depart' => $firstRow['ville_depart'],
            'ville_arrivee' => $firstRow['ville_arrivee'],
            'distance_km' => $firstRow['distance_km'],
            'duree_estimee_minutes' => $firstRow['duree_estimee_minutes'],
            'tarif' => $firstRow['tarif'],
            'actif' => $firstRow['actif'],
        ];
        $departs = [];

        foreach ($rows as $row) {
            if ($row['depart_id'] === null) {
                continue;
            }

            $departs[] = [
                'id' => $row['depart_id'],
                'date_heure_depart' => $row['date_heure_depart'],
                'statut' => $row['depart_statut'],
                'immatriculation' => $row['immatriculation'],
                'marque' => $row['marque'],
                'modele' => $row['modele'],
            ];
        }

        return ['trajet' => $trajet, 'departs' => $departs];
    }

    public function create(
        string $villeDepart,
        string $villeArrivee,
        ?float $distanceKm,
        ?int $dureeEstimeeMinutes,
        int $tarif,
        int $actif
    ): int {
        $statement = $this->db->prepare(
            'INSERT INTO trajets
                (ville_depart, ville_arrivee, distance_km, duree_estimee_minutes, tarif, actif)
             VALUES (:ville_depart, :ville_arrivee, :distance_km, :duree_estimee_minutes, :tarif, :actif)'
        );
        $statement->execute([
            'ville_depart' => $villeDepart,
            'ville_arrivee' => $villeArrivee,
            'distance_km' => $distanceKm,
            'duree_estimee_minutes' => $dureeEstimeeMinutes,
            'tarif' => $tarif,
            'actif' => $actif,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $id,
        string $villeDepart,
        string $villeArrivee,
        ?float $distanceKm,
        ?int $dureeEstimeeMinutes,
        int $tarif,
        int $actif
    ): bool {
        $statement = $this->db->prepare(
            'UPDATE trajets
             SET ville_depart = :ville_depart,
                 ville_arrivee = :ville_arrivee,
                 distance_km = :distance_km,
                 duree_estimee_minutes = :duree_estimee_minutes,
                 tarif = :tarif,
                 actif = :actif
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'ville_depart' => $villeDepart,
            'ville_arrivee' => $villeArrivee,
            'distance_km' => $distanceKm,
            'duree_estimee_minutes' => $dureeEstimeeMinutes,
            'tarif' => $tarif,
            'actif' => $actif,
        ]);

        return $statement->rowCount() > 0 || $this->find($id) !== false;
    }
}
