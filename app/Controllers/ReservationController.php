<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Idempotency;
use App\Core\ListFilters;
use App\Core\Navigation;
use App\Models\Reservation;
use App\Models\Trajet;
use App\Models\Voyageur;
use DateTimeImmutable;
use DateTimeZone;
use Flight;

class ReservationController
{
    private const ROLES = ['UTILISATEUR', 'GESTIONNAIRE'];
    private const READ_ROLES = ['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'];
    private const STATUS_ROLES = ['GESTIONNAIRE'];

    public static function index(): void
    {
        Navigation::rememberList('reservations');
        if (!Auth::requireRoles(self::READ_ROLES)) {
            return;
        }

        $query = Flight::request()->query;
        $filters = [
            'q' => ListFilters::text($query->q ?? ''),
            'statut' => ListFilters::choice($query->statut ?? null, ['tous', 'EN_ATTENTE', 'CONFIRMEE', 'ANNULEE'], 'tous'),
            'date_debut' => ListFilters::date($query->date_debut ?? ''),
            'date_fin' => ListFilters::date($query->date_fin ?? ''),
            'trajet_id' => ListFilters::positiveInt($query->trajet_id ?? null),
            'depart_passe' => ListFilters::choice($query->depart_passe ?? null, ['0', '1'], '0'),
            'sort' => ListFilters::choice($query->sort ?? null, ['date', 'voyageur', 'trajet', 'montant', 'statut'], 'date'),
            'direction' => ListFilters::choice($query->direction ?? null, ['asc', 'desc'], 'desc'),
        ];

        Flight::render('reservations', [
            'reservations' => (new Reservation(Flight::db()))->allWithDetails($filters + ['now' => (new DateTimeImmutable('now', new DateTimeZone('Indian/Antananarivo')))->format('Y-m-d H:i:s')]),
            'trajets' => (new Trajet(Flight::db()))->options(),
            'filters' => $filters,
            'canCreate' => in_array(Auth::user()['role'] ?? '', self::ROLES, true),
        ], 'body_content');
        Flight::render('layout', ['title' => 'Réservations - Taxi-Brousse Manager']);
    }

    public static function show(string $id): void
    {
        if (!Auth::requireRoles(self::READ_ROLES)) {
            return;
        }

        $reservationId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $model = new Reservation(Flight::db());
        $reservation = $reservationId === false
            ? false
            : $model->findWithDetails($reservationId);
        if ($reservation === false) {
            Flight::response()->status(404);
            Flight::render('not_found', [], 'body_content');
            Flight::render('layout', ['title' => 'Réservation introuvable - Taxi-Brousse Manager']);
            return;
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('reservation_show', [
            'reservation' => $reservation,
            'statusHistory' => $model->statusHistory($reservationId),
            'flash' => $flash,
            'csrfToken' => Auth::csrfToken(),
        ], 'body_content');
        Flight::render('layout', ['title' => 'Fiche réservation - Taxi-Brousse Manager']);
    }

    public static function changeStatus(string $id): void
    {
        if (!Auth::requireRoles(self::STATUS_ROLES)) {
            return;
        }
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $reservationId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $newStatus = trim((string) (Flight::request()->data->statut ?? ''));
        $user = Auth::user();
        $updated = $reservationId !== false
            && $user !== null
            && (new Reservation(Flight::db()))->transitionStatus($reservationId, $newStatus, $user['id']);

        $_SESSION['flash'] = $updated
            ? ['type' => 'success', 'message' => 'Le statut de la réservation a été mis à jour.']
            : ['type' => 'error', 'message' => 'Cette transition de statut est invalide ou la réservation est introuvable.'];
        Flight::redirect($reservationId === false ? '/reservations' : '/reservations/' . $reservationId);
    }

    public static function cancel(string $id): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $reservationId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $user = Auth::user();
        $result = $reservationId === false || $user === null
            ? 'not_found'
            : (new Reservation(Flight::db()))->cancel(
                $reservationId,
                $user['id'],
                $user['role'] === 'GESTIONNAIRE'
            );

        $messages = [
            'cancelled' => ['success', 'La réservation a été annulée et ses places sont de nouveau disponibles.'],
            'not_found' => ['error', 'Cette réservation est introuvable.'],
            'already_cancelled' => ['error', 'Cette réservation est déjà annulée.'],
            'forbidden' => ['error', 'Vous ne pouvez annuler que les réservations que vous avez créées.'],
        ];
        [$type, $message] = $messages[$result];
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];

        Flight::redirect($reservationId === false ? '/reservations' : '/reservations/' . $reservationId);
    }

    public static function createForm(): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }

        self::renderForm(self::emptyValues(), [], Idempotency::newKey());
    }

    public static function store(): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $submissionKey = trim((string) (Flight::request()->data->submission_key ?? ''));
        if (!Idempotency::isValidKey($submissionKey)) {
            Flight::halt(400, 'Identifiant de soumission invalide. Rechargez le formulaire.');
            return;
        }

        $model = new Reservation(Flight::db());
        $user = Auth::user();
        if ($user === null) {
            Flight::redirect('/connexion');
            return;
        }

        $request = Flight::request()->data;
        $retryVoyageurId = filter_var(trim((string) ($request->voyageur_id ?? '')), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $retryDepartId = filter_var(trim((string) ($request->depart_id ?? '')), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $retrySeats = filter_var(trim((string) ($request->nombre_places ?? '')), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($retryVoyageurId !== false && $retryDepartId !== false && $retrySeats !== false) {
            $replay = $model->replaySubmission(
                $retryVoyageurId,
                $retryDepartId,
                (int) $user['id'],
                $retrySeats,
                $submissionKey
            );
            if ($replay !== null && $replay['status'] === 'idempotency_conflict') {
                Flight::halt(409, 'Cette demande a déjà été reçue avec des données différentes. Vérifiez la liste des réservations avant d’en créer une autre.');
                return;
            }
            if ($replay !== null && $replay['reservation_id'] !== null) {
                $_SESSION['flash'] = [
                    'type' => 'success',
                    'message' => 'Cette demande avait déjà été enregistrée; aucune réservation supplémentaire n’a été créée.',
                ];
                Flight::redirect('/reservations/' . $replay['reservation_id']);
                return;
            }
        }

        [$values, $errors, $voyageurId, $departId, $nombrePlaces, $depart] = self::validatedInput($model);
        if ($errors !== []) {
            self::renderForm($values, $errors, $submissionKey);
            return;
        }

        $tarifUnitaire = (int) $depart['tarif'];
        $montantTotal = $tarifUnitaire * $nombrePlaces;
        $result = $model->createIfSeatsAvailable(
            $voyageurId,
            $departId,
            $user['id'],
            $nombrePlaces,
            $montantTotal,
            $submissionKey
        );
        if ($result['status'] === 'idempotency_conflict') {
            Flight::halt(409, 'Cette demande a déjà été reçue avec des données différentes. Vérifiez la liste des réservations avant d’en créer une autre.');
            return;
        }
        if ($result['status'] === 'duplicate' && $result['reservation_id'] !== null) {
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Cette demande avait déjà été enregistrée; aucune réservation supplémentaire n’a été créée.',
            ];
            Flight::redirect('/reservations/' . $result['reservation_id']);
            return;
        }
        if ($result['status'] !== 'created') {
            if ($result['status'] === 'not_enough_seats') {
                $errors['nombre_places'] = 'Il ne reste que ' . $result['available_seats'] . ' place(s) pour ce départ.';
            } else {
                $errors['depart_id'] = 'Ce départ n’est plus réservable.';
            }
            self::renderForm($values, $errors, $submissionKey);
            return;
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'La réservation a été enregistrée pour ' . number_format($montantTotal, 0, ',', ' ') . ' Ar.',
        ];
        Flight::redirect('/reservations/nouvelle');
    }

    /**
     * @return array{
     *   0: array{voyageur_id:string,depart_id:string,nombre_places:string},
     *   1: array<string,string>,
     *   2: int,
     *   3: int,
     *   4: int,
     *   5: array<string,mixed>|false
     * }
     */
    private static function validatedInput(Reservation $model): array
    {
        $request = Flight::request()->data;
        $values = [
            'voyageur_id' => trim((string) ($request->voyageur_id ?? '')),
            'depart_id' => trim((string) ($request->depart_id ?? '')),
            'nombre_places' => trim((string) ($request->nombre_places ?? '')),
        ];
        $errors = [];

        $voyageurId = filter_var($values['voyageur_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($voyageurId === false || (new Voyageur(Flight::db()))->find($voyageurId) === false) {
            $errors['voyageur_id'] = 'Sélectionnez un voyageur existant.';
            $voyageurId = 0;
        }

        $departId = filter_var($values['depart_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $depart = $departId === false ? false : $model->departDisponible($departId);
        if ($depart === false) {
            $errors['depart_id'] = 'Sélectionnez un départ programmé et disponible.';
            $departId = 0;
        } else {
            $availableSeats = $model->availableSeats($departId);
            if ($availableSeats === null) {
                $errors['depart_id'] = 'Sélectionnez un départ programmé et disponible.';
                $depart = false;
                $departId = 0;
            } else {
                $depart['places_disponibles'] = $availableSeats;
            }
        }

        $nombrePlaces = filter_var($values['nombre_places'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($nombrePlaces === false) {
            $errors['nombre_places'] = 'Le nombre de places doit être un entier supérieur à zéro.';
            $nombrePlaces = 0;
        } elseif ($depart !== false && $nombrePlaces > (int) $depart['places_disponibles']) {
            $errors['nombre_places'] = 'Il ne reste que ' . (int) $depart['places_disponibles'] . ' place(s) pour ce départ.';
        }
        if (
            $depart !== false
            && $nombrePlaces > 0
            && (int) $depart['tarif'] > 0
            && $nombrePlaces > intdiv(PHP_INT_MAX, (int) $depart['tarif'])
        ) {
            $errors['nombre_places'] = 'Le montant total dépasse la valeur maximale autorisée.';
        }

        return [$values, $errors, $voyageurId, $departId, $nombrePlaces, $depart];
    }

    /** @return array{voyageur_id:string,depart_id:string,nombre_places:string} */
    private static function emptyValues(): array
    {
        return ['voyageur_id' => '', 'depart_id' => '', 'nombre_places' => '1'];
    }

    /** @param array{voyageur_id:string,depart_id:string,nombre_places:string} $values
     *  @param array<string,string> $errors
     */
    private static function renderForm(array $values, array $errors, string $submissionKey): void
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $model = new Reservation(Flight::db());
        Flight::render('reservation_form', [
            'values' => $values,
            'errors' => $errors,
            'voyageurs' => (new Voyageur(Flight::db()))->all(),
            'departs' => $model->departsDisponibles(),
            'csrfToken' => Auth::csrfToken(),
            'submissionKey' => $submissionKey,
            'flash' => $flash,
        ], 'body_content');
        Flight::render('layout', ['title' => 'Nouvelle réservation - Taxi-Brousse Manager']);
    }
}
