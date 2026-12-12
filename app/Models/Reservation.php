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
}
