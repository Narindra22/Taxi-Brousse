<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class TableauDeBord
{
    public function __construct(private PDO $db)
    {
    }

    public function departuresForDay(string $date): int
    {
        $statement = $this->db->prepare(
            "SELECT COUNT(*) FROM departs
             WHERE substr(date_heure_depart, 1, 10) = :date
               AND statut = 'PROGRAMME'"
        );
        $statement->execute(['date' => $date]);

        return (int) $statement->fetchColumn();
    }

    /** @return array{revenus_confirmes:int,reservations_confirmees:int,reservations_en_attente:int} */
    public function summary(string $dateDebut, string $dateFin): array
    {
        $statement = $this->db->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN r.statut = 'CONFIRMEE' THEN r.montant_total ELSE 0 END), 0) AS revenus_confirmes,
                COALESCE(SUM(CASE WHEN r.statut = 'CONFIRMEE' THEN 1 ELSE 0 END), 0) AS reservations_confirmees,
                COALESCE(SUM(CASE WHEN r.statut = 'EN_ATTENTE' THEN 1 ELSE 0 END), 0) AS reservations_en_attente
             FROM reservations r
             JOIN departs d ON d.id = r.depart_id
             WHERE substr(d.date_heure_depart, 1, 10) BETWEEN :date_debut AND :date_fin"
        );
        $statement->execute(['date_debut' => $dateDebut, 'date_fin' => $dateFin]);
        $row = $statement->fetch();

        return [
            'revenus_confirmes' => (int) $row['revenus_confirmes'],
            'reservations_confirmees' => (int) $row['reservations_confirmees'],
            'reservations_en_attente' => (int) $row['reservations_en_attente'],
        ];
    }

    /** @return array<string, int> Map of departure date to confirmed reservation count. */
    public function confirmedReservationsByDay(string $dateDebut, string $dateFin): array
    {
        $statement = $this->db->prepare(
            "SELECT substr(d.date_heure_depart, 1, 10) AS jour, COUNT(*) AS total
             FROM reservations r
             JOIN departs d ON d.id = r.depart_id
             WHERE r.statut = 'CONFIRMEE'
               AND substr(d.date_heure_depart, 1, 10) BETWEEN :date_debut AND :date_fin
             GROUP BY substr(d.date_heure_depart, 1, 10)
             ORDER BY jour"
        );
        $statement->execute(['date_debut' => $dateDebut, 'date_fin' => $dateFin]);
        $counts = [];
        foreach ($statement->fetchAll() as $row) {
            $counts[(string) $row['jour']] = (int) $row['total'];
        }

        return $counts;
    }
}
