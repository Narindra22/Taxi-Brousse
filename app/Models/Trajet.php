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
            'SELECT id, ville_depart, ville_arrivee, distance_km, duree_estimee_minutes, tarif, actif
             FROM trajets
             ORDER BY ville_depart, ville_arrivee'
        );

        return $statement->fetchAll();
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

        $trajet = [
            'id' => $rows[0]['id'],
            'ville_depart' => $rows[0]['ville_depart'],
            'ville_arrivee' => $rows[0]['ville_arrivee'],
            'distance_km' => $rows[0]['distance_km'],
            'duree_estimee_minutes' => $rows[0]['duree_estimee_minutes'],
            'tarif' => $rows[0]['tarif'],
            'actif' => $rows[0]['actif'],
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
}
