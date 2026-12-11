<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Reservation
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function voyageurs(): array
    {
        $statement = $this->db->query(
            'SELECT id, nom, prenom, telephone
             FROM voyageurs
             ORDER BY nom, prenom, id'
        );

        return $statement->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function departsDisponibles(): array
    {
        $statement = $this->db->query(
            $this->availableDeparturesSql() . '
             ORDER BY d.date_heure_depart, d.id'
        );

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|false */
    public function departDisponible(int $id): array|false
    {
        $statement = $this->db->prepare(
            $this->availableDeparturesSql() . '
             AND d.id = :id
             ORDER BY d.date_heure_depart, d.id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch();
    }

    public function voyageurExiste(int $id): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM voyageurs WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->fetchColumn() !== false;
    }

    public function create(
        int $voyageurId,
        int $departId,
        int $utilisateurId,
        int $nombrePlaces
    ): int|false {
        $statement = $this->db->prepare(
            "INSERT INTO reservations
                (voyageur_id, depart_id, utilisateur_id, nombre_places, montant_total, statut)
             SELECT vo.id, d.id, :utilisateur_id, :places_amount,
                    t.tarif * :places_total, 'EN_ATTENTE'
             FROM voyageurs vo
             JOIN departs d ON d.id = :depart_id
             JOIN trajets t ON t.id = d.trajet_id
             JOIN vehicules v ON v.id = d.vehicule_id
             WHERE vo.id = :voyageur_id
               AND d.statut = 'PROGRAMME'
               AND t.actif = 1
               AND v.statut = 'DISPONIBLE'
               AND datetime(replace(d.date_heure_depart, 'T', ' ')) > datetime('now')
               AND COALESCE((
                    SELECT SUM(r.nombre_places)
                    FROM reservations r
                    WHERE r.depart_id = d.id AND r.statut <> 'ANNULEE'
               ), 0) + :places_check <= v.capacite"
        );
        $statement->execute([
            'utilisateur_id' => $utilisateurId,
            'places_amount' => $nombrePlaces,
            'places_total' => $nombrePlaces,
            'depart_id' => $departId,
            'voyageur_id' => $voyageurId,
            'places_check' => $nombrePlaces,
        ]);

        return $statement->rowCount() > 0 ? (int) $this->db->lastInsertId() : false;
    }

    private function availableDeparturesSql(): string
    {
        return "SELECT d.id, d.date_heure_depart, t.ville_depart, t.ville_arrivee,
                       t.tarif, v.immatriculation, v.marque, v.modele,
                       v.capacite - COALESCE((
                           SELECT SUM(r.nombre_places)
                           FROM reservations r
                           WHERE r.depart_id = d.id AND r.statut <> 'ANNULEE'
                       ), 0) AS places_disponibles
                FROM departs d
                JOIN trajets t ON t.id = d.trajet_id
                JOIN vehicules v ON v.id = d.vehicule_id
                WHERE d.statut = 'PROGRAMME'
                  AND t.actif = 1
                  AND v.statut = 'DISPONIBLE'
                  AND datetime(replace(d.date_heure_depart, 'T', ' ')) > datetime('now')
                  AND v.capacite > COALESCE((
                      SELECT SUM(r.nombre_places)
                      FROM reservations r
                      WHERE r.depart_id = d.id AND r.statut <> 'ANNULEE'
                  ), 0)";
    }
}
