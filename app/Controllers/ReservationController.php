<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\Reservation;
use Flight;

class ReservationController
{
    private const ROLES = ['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'];

    public static function createForm(): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }

        self::renderForm(self::emptyValues(), []);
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

        $model = new Reservation(Flight::db());
        [$values, $errors, $voyageurId, $departId, $nombrePlaces, $depart] = self::validatedInput($model);
        if ($errors !== []) {
            self::renderForm($values, $errors);
            return;
        }

        $user = Auth::user();
        if ($user === null) {
            Flight::redirect('/connexion');
            return;
        }

        $reservationId = $model->create(
            $voyageurId,
            $departId,
            $user['id'],
            $nombrePlaces
        );
        if ($reservationId === false) {
            $errors['depart_id'] = 'Ce départ n’a plus assez de places ou n’est plus réservable.';
            self::renderForm($values, $errors);
            return;
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'La réservation a été enregistrée pour ' . number_format((int) $depart['tarif'] * $nombrePlaces, 0, ',', ' ') . ' Ar.',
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
        if ($voyageurId === false || !$model->voyageurExiste($voyageurId)) {
            $errors['voyageur_id'] = 'Sélectionnez un voyageur existant.';
            $voyageurId = 0;
        }

        $departId = filter_var($values['depart_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $depart = $departId === false ? false : $model->departDisponible($departId);
        if ($depart === false) {
            $errors['depart_id'] = 'Sélectionnez un départ programmé et disponible.';
            $departId = 0;
        }

        $nombrePlaces = filter_var($values['nombre_places'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($nombrePlaces === false) {
            $errors['nombre_places'] = 'Le nombre de places doit être un entier supérieur à zéro.';
            $nombrePlaces = 0;
        } elseif ($depart !== false && $nombrePlaces > (int) $depart['places_disponibles']) {
            $errors['nombre_places'] = 'Il ne reste que ' . (int) $depart['places_disponibles'] . ' place(s) pour ce départ.';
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
    private static function renderForm(array $values, array $errors): void
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $model = new Reservation(Flight::db());
        Flight::render('reservation_form', [
            'values' => $values,
            'errors' => $errors,
            'voyageurs' => $model->voyageurs(),
            'departs' => $model->departsDisponibles(),
            'csrfToken' => Auth::csrfToken(),
            'flash' => $flash,
        ], 'body_content');
        Flight::render('layout', ['title' => 'Nouvelle réservation - Taxi-Brousse Manager']);
    }
}
