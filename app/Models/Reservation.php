<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use PDO;
use Throwable;

/** Data access and atomic capacity checks for reservations. */
class Reservation
{
    private const ALLOWED_TRANSITIONS = [
        'EN_ATTENTE' => ['CONFIRMEE', 'ANNULEE'],
        'CONFIRMEE' => ['ANNULEE'],
        'ANNULEE' => [],
    ];

    public function __construct(private PDO $db)
    {
    }

    /** @return list<array<string, mixed>> */
    public function allWithDetails(): array
    {
        $statement = $this->db->query($this->detailsSql() . ' ORDER BY d.date_heure_depart DESC, r.id DESC');

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|false */
    public function findWithDetails(int $reservationId): array|false
    {
        $statement = $this->db->prepare($this->detailsSql() . ' WHERE r.id = :id');
        $statement->execute(['id' => $reservationId]);

        return $statement->fetch();
    }

    /** @return list<array<string, mixed>> */
    public function departsDisponibles(): array
    {
        $statement = $this->db->query(
            $this->bookableDeparturesSql() . '
             AND v.capacite > COALESCE((
                 SELECT SUM(r.nombre_places) FROM reservations r
                 WHERE r.depart_id = d.id AND r.statut IN (\'EN_ATTENTE\', \'CONFIRMEE\')
             ), 0)
             ORDER BY d.date_heure_depart, d.id'
        );

        return $statement->fetchAll();
    }

    /** @return array<string, mixed>|false */
    public function departDisponible(int $departId): array|false
    {
        $statement = $this->db->prepare(
            $this->bookableDeparturesSql() . ' AND d.id = :depart_id ORDER BY d.date_heure_depart, d.id'
        );
        $statement->execute(['depart_id' => $departId]);

        return $statement->fetch();
    }

    /**
     * Returns the number of seats currently available, or null if the departure
     * does not exist or cannot be booked. Use this for display only; the final
     * check must happen in createIfSeatsAvailable().
     */
    public function availableSeats(int $departId): ?int
    {
        $departure = $this->findBookableDeparture($departId);
        if ($departure === false) {
            return null;
        }

        $reserved = $this->reservedSeats($departId);

        return max(0, (int) $departure['capacite'] - $reserved);
    }

    /**
     * Creates a reservation only if the departure is still bookable and has
     * enough seats. BEGIN IMMEDIATE serializes competing SQLite writers so two
     * requests cannot both claim the same remaining seats.
     *
     * @return array{status:'created'|'departure_unavailable'|'not_enough_seats', reservation_id:?int, available_seats:int}
     */
    public function createIfSeatsAvailable(
        int $voyageurId,
        int $departId,
        int $utilisateurId,
        int $nombrePlaces,
        int $montantTotal
    ): array {
        if ($nombrePlaces < 1) {
            throw new InvalidArgumentException('Le nombre de places doit être supérieur à zéro.');
        }
        if ($montantTotal < 0) {
            throw new InvalidArgumentException('Le montant total ne peut pas être négatif.');
        }

        $this->db->exec('BEGIN IMMEDIATE');
        $transactionOpen = true;

        try {
            $departure = $this->findBookableDeparture($departId);
            if ($departure === false) {
                $this->db->exec('ROLLBACK');
                $transactionOpen = false;

                return [
                    'status' => 'departure_unavailable',
                    'reservation_id' => null,
                    'available_seats' => 0,
                ];
            }

            $availableSeats = max(0, (int) $departure['capacite'] - $this->reservedSeats($departId));
            if ($nombrePlaces > $availableSeats) {
                $this->db->exec('ROLLBACK');
                $transactionOpen = false;

                return [
                    'status' => 'not_enough_seats',
                    'reservation_id' => null,
                    'available_seats' => $availableSeats,
                ];
            }

            $statement = $this->db->prepare(
                "INSERT INTO reservations
                    (voyageur_id, depart_id, utilisateur_id, nombre_places, montant_total, statut)
                 VALUES (:voyageur_id, :depart_id, :utilisateur_id, :nombre_places, :montant_total, 'EN_ATTENTE')"
            );
            $statement->execute([
                'voyageur_id' => $voyageurId,
                'depart_id' => $departId,
                'utilisateur_id' => $utilisateurId,
                'nombre_places' => $nombrePlaces,
                'montant_total' => $montantTotal,
            ]);
            $reservationId = (int) $this->db->lastInsertId();
            $this->db->exec('COMMIT');
            $transactionOpen = false;

            return [
                'status' => 'created',
                'reservation_id' => $reservationId,
                'available_seats' => $availableSeats - $nombrePlaces,
            ];
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $this->db->exec('ROLLBACK');
            }

            throw $exception;
        }
    }

    /** Change a reservation status only when the requested transition is allowed. */
    public function transitionStatus(int $reservationId, string $newStatus): bool
    {
        if (!array_key_exists($newStatus, self::ALLOWED_TRANSITIONS)) {
            return false;
        }

        $this->db->exec('BEGIN IMMEDIATE');
        $transactionOpen = true;
        try {
            $statement = $this->db->prepare('SELECT statut FROM reservations WHERE id = :id');
            $statement->execute(['id' => $reservationId]);
            $currentStatus = $statement->fetchColumn();

            if ($currentStatus === false || !in_array($newStatus, self::ALLOWED_TRANSITIONS[$currentStatus] ?? [], true)) {
                $this->db->exec('ROLLBACK');
                $transactionOpen = false;
                return false;
            }

            $update = $this->db->prepare('UPDATE reservations SET statut = :statut WHERE id = :id');
            $update->execute(['statut' => $newStatus, 'id' => $reservationId]);
            $this->db->exec('COMMIT');
            $transactionOpen = false;
            return true;
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $this->db->exec('ROLLBACK');
            }
            throw $exception;
        }
    }

    /**
     * Cancels a reservation if the acting user owns it or can manage all reservations.
     *
     * @return 'cancelled'|'not_found'|'already_cancelled'|'forbidden'
     */
    public function cancel(int $reservationId, int $userId, bool $canManageAll): string
    {
        $this->db->exec('BEGIN IMMEDIATE');
        $transactionOpen = true;

        try {
            $statement = $this->db->prepare(
                'SELECT utilisateur_id, statut FROM reservations WHERE id = :id'
            );
            $statement->execute(['id' => $reservationId]);
            $reservation = $statement->fetch();

            if ($reservation === false) {
                $this->db->exec('ROLLBACK');
                $transactionOpen = false;
                return 'not_found';
            }

            if (!$canManageAll && (int) $reservation['utilisateur_id'] !== $userId) {
                $this->db->exec('ROLLBACK');
                $transactionOpen = false;
                return 'forbidden';
            }

            if ($reservation['statut'] === 'ANNULEE') {
                $this->db->exec('ROLLBACK');
                $transactionOpen = false;
                return 'already_cancelled';
            }

            if (!in_array($reservation['statut'], ['EN_ATTENTE', 'CONFIRMEE'], true)) {
                $this->db->exec('ROLLBACK');
                $transactionOpen = false;
                return 'already_cancelled';
            }

            $update = $this->db->prepare(
                "UPDATE reservations SET statut = 'ANNULEE' WHERE id = :id"
            );
            $update->execute(['id' => $reservationId]);
            $this->db->exec('COMMIT');
            $transactionOpen = false;

            return 'cancelled';
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $this->db->exec('ROLLBACK');
            }

            throw $exception;
        }
    }

    /** @return array{capacite:int}|false */
    private function findBookableDeparture(int $departId): array|false
    {
        $statement = $this->db->prepare(
            "SELECT v.capacite
             FROM departs d
             JOIN trajets t ON t.id = d.trajet_id
             JOIN vehicules v ON v.id = d.vehicule_id
             WHERE d.id = :depart_id
               AND d.statut = 'PROGRAMME'
               AND t.actif = 1
               AND v.statut = 'DISPONIBLE'"
        );
        $statement->execute(['depart_id' => $departId]);
        $row = $statement->fetch();

        return $row === false ? false : ['capacite' => (int) $row['capacite']];
    }

    private function reservedSeats(int $departId): int
    {
        $statement = $this->db->prepare(
            "SELECT COALESCE(SUM(nombre_places), 0)
             FROM reservations
             WHERE depart_id = :depart_id
               AND statut IN ('EN_ATTENTE', 'CONFIRMEE')"
        );
        $statement->execute(['depart_id' => $departId]);

        return (int) $statement->fetchColumn();
    }

    private function bookableDeparturesSql(): string
    {
        return "SELECT d.id, d.date_heure_depart, t.ville_depart, t.ville_arrivee,
                       t.tarif, v.immatriculation, v.marque, v.modele,
                       v.capacite - COALESCE((
                           SELECT SUM(r.nombre_places) FROM reservations r
                           WHERE r.depart_id = d.id AND r.statut IN ('EN_ATTENTE', 'CONFIRMEE')
                       ), 0) AS places_disponibles
                FROM departs d
                JOIN trajets t ON t.id = d.trajet_id
                JOIN vehicules v ON v.id = d.vehicule_id
                WHERE d.statut = 'PROGRAMME' AND t.actif = 1 AND v.statut = 'DISPONIBLE'";
    }

    private function detailsSql(): string
    {
        return "SELECT r.id, r.utilisateur_id, r.nombre_places, r.montant_total, r.statut, r.cree_le,
                       vo.nom AS voyageur_nom, vo.prenom AS voyageur_prenom,
                       vo.telephone AS voyageur_telephone, vo.email AS voyageur_email,
                       d.date_heure_depart, d.statut AS depart_statut,
                       t.ville_depart, t.ville_arrivee, t.distance_km,
                       t.duree_estimee_minutes, t.tarif AS tarif_unitaire,
                       v.immatriculation, v.marque, v.modele,
                       u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom
                FROM reservations r
                JOIN voyageurs vo ON vo.id = r.voyageur_id
                JOIN departs d ON d.id = r.depart_id
                JOIN trajets t ON t.id = d.trajet_id
                JOIN vehicules v ON v.id = d.vehicule_id
                JOIN utilisateurs u ON u.id = r.utilisateur_id";
    }
}
