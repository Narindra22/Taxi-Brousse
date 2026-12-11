<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Trajet
{
    public function __construct(private PDO $db)
    {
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
