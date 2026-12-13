<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Idempotency;
use App\Core\ListFilters;
use App\Core\Navigation;
use App\Models\Depart;
use App\Models\AuditLog;
use App\Models\Trajet;
use DateTimeImmutable;
use Flight;
use PDOException;

class DepartController
{
    private const MANAGER_ROLES = ['GESTIONNAIRE', 'ADMINISTRATEUR'];
    private const STATUSES = ['PROGRAMME', 'ANNULE', 'TERMINE'];

    public static function index(): void
    {
        Navigation::rememberList('departs');
        $query = Flight::request()->query;
        $filters = [
            'q' => ListFilters::text($query->q ?? ''),
            'statut' => ListFilters::choice($query->statut ?? null, ['tous', ...self::STATUSES], 'tous'),
            'date_debut' => ListFilters::date($query->date_debut ?? ''),
            'date_fin' => ListFilters::date($query->date_fin ?? ''),
            'trajet_id' => ListFilters::positiveInt($query->trajet_id ?? null),
            'places_faibles' => ListFilters::choice($query->places_faibles ?? null, ['0', '1'], '0'),
            'now' => (new DateTimeImmutable('now', new \DateTimeZone('Indian/Antananarivo')))->format('Y-m-d H:i:s'),
            'sort' => ListFilters::choice($query->sort ?? null, ['date', 'depart', 'arrivee', 'statut', 'vehicule'], 'date'),
            'direction' => ListFilters::choice($query->direction ?? null, ['asc', 'desc'], 'asc'),
        ];

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('departs', [
            'departs' => (new Depart(Flight::db()))->all($filters),
            'trajets' => (new Trajet(Flight::db()))->options(),
            'filters' => $filters,
            'isAdmin' => (Auth::user()['role'] ?? '') === 'ADMINISTRATEUR',
            'canManage' => in_array(Auth::user()['role'] ?? '', self::MANAGER_ROLES, true),
            'csrfToken' => Auth::csrfToken(),
            'flash' => $flash,
        ], 'body_content');
        Flight::render('layout', ['title' => 'Départs - Taxi-Brousse Manager']);
    }

    public static function createForm(): void
    {
        if (!Auth::requireRoles(self::MANAGER_ROLES)) {
            return;
        }

        self::renderForm(self::emptyValues(), [], null, null, null, Idempotency::newKey());
    }

    public static function store(): void
    {
        if (!Auth::requireRoles(self::MANAGER_ROLES) || !self::validCsrf()) {
            return;
        }

        $submissionKey = trim((string) (Flight::request()->data->submission_key ?? ''));
        if (!Idempotency::isValidKey($submissionKey)) {
            Flight::halt(400, 'Identifiant de soumission invalide. Rechargez le formulaire.');
            return;
        }

        $model = new Depart(Flight::db());
        [$values, $errors, $data] = self::validatedInput($model);
        if ($errors !== []) {
            self::renderForm($values, $errors, null, null, null, $submissionKey);
            return;
        }

        $user = Auth::user();
        if ($user === null) {
            Flight::redirect('/connexion');
            return;
        }
        $result = Idempotency::execute(
            Flight::db(),
            (int) $user['id'],
            'depart.create',
            $submissionKey,
            Idempotency::fingerprint($data),
            fn (): int => $model->create(
                $data['trajet_id'],
                $data['vehicule_id'],
                $data['date_heure_depart'],
                $data['statut']
            )
        );
        if ($result['status'] === 'conflict') {
            Flight::halt(409, 'Cette demande a déjà été reçue avec des données différentes. Vérifiez la liste des départs avant d’en créer un autre.');
            return;
        }
        $departId = $result['resource_id'];
        if ($departId === null) {
            throw new \RuntimeException('La création du départ n’a pas retourné son identifiant.');
        }
        if ($result['status'] === 'duplicate') {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Cette demande avait déjà été reçue; aucun départ supplémentaire n’a été créé.'];
            Flight::redirect('/departs/' . $departId . '/modifier');
            return;
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le départ a été créé.'];
        Flight::redirect('/departs/' . $departId . '/modifier');
    }

    public static function editForm(string $id): void
    {
        if (!Auth::requireRoles(self::MANAGER_ROLES)) {
            return;
        }

        $model = new Depart(Flight::db());
        $depart = $model->find(self::validId($id));
        if ($depart === false) {
            self::notFound();
            return;
        }

        self::renderForm(self::formValues($depart), [], (int) $depart['id']);
    }

    public static function update(string $id): void
    {
        if (!Auth::requireRoles(self::MANAGER_ROLES) || !self::validCsrf()) {
            return;
        }

        $departId = self::validId($id);
        $model = new Depart(Flight::db());
        $depart = $model->find($departId);
        if ($depart === false) {
            self::notFound();
            return;
        }

        [$values, $errors, $data] = self::validatedInput(
            $model,
            (int) $depart['vehicule_id'],
            (int) $depart['trajet_id'],
            $departId
        );
        if ($errors !== []) {
            self::renderForm($values, $errors, $departId, (int) $depart['trajet_id'], (int) $depart['vehicule_id']);
            return;
        }

        $model->update(
            $departId,
            $data['trajet_id'],
            $data['vehicule_id'],
            $data['date_heure_depart'],
            $data['statut']
        );
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le départ a été modifié.'];
        Flight::redirect('/departs/' . $departId . '/modifier');
    }

    public static function cancel(string $id): void
    {
        if (!Auth::requireRoles(self::MANAGER_ROLES) || !self::validCsrf()) {
            return;
        }
        $departId = self::validId($id);
        if (!(new Depart(Flight::db()))->cancel($departId)) {
            self::notFound();
            return;
        }
        (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'DEPART_CANCELLED', 'depart', $departId);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le départ a été annulé.'];
        Flight::redirect(Navigation::listUrl('departs', '/departs'));
    }

    public static function deletePermanently(string $id): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR']) || !self::validCsrf()) {
            return;
        }
        $departId = self::validId($id);
        $model = new Depart(Flight::db());
        $depart = $model->find($departId);
        if ($depart === false) {
            self::notFound();
            return;
        }
        if (!in_array($depart['statut'], ['ANNULE', 'TERMINE'], true)) {
            Flight::halt(400, 'Annulez ou terminez le départ avant sa suppression définitive.');
            return;
        }
        try {
            $model->deletePermanently($departId);
            (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'DEPART_DELETED', 'depart', $departId);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le départ a été supprimé définitivement.'];
        } catch (PDOException $exception) {
            if (!str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed')) {
                throw $exception;
            }
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ce départ est lié à des réservations et ne peut pas être supprimé définitivement.'];
        }
        Flight::redirect(Navigation::listUrl('departs', '/departs'));
    }

    /** @return array{trajet_id:string,vehicule_id:string,date_heure_depart:string,statut:string} */
    private static function emptyValues(): array
    {
        return ['trajet_id' => '', 'vehicule_id' => '', 'date_heure_depart' => '', 'statut' => 'PROGRAMME'];
    }

    /** @param array<string, mixed> $depart
     *  @return array{trajet_id:string,vehicule_id:string,date_heure_depart:string,statut:string}
     */
    private static function formValues(array $depart): array
    {
        return [
            'trajet_id' => (string) $depart['trajet_id'],
            'vehicule_id' => (string) $depart['vehicule_id'],
            'date_heure_depart' => str_replace(' ', 'T', substr((string) $depart['date_heure_depart'], 0, 16)),
            'statut' => (string) $depart['statut'],
        ];
    }

    /**
     * @return array{
     *   0: array{trajet_id:string,vehicule_id:string,date_heure_depart:string,statut:string},
     *   1: array<string,string>,
     *   2: array{trajet_id:int,vehicule_id:int,date_heure_depart:string,statut:string}
     * }
     */
    private static function validatedInput(
        Depart $model,
        ?int $currentVehiculeId = null,
        ?int $currentTrajetId = null,
        ?int $currentDepartId = null
    ): array
    {
        $request = Flight::request()->data;
        $values = [
            'trajet_id' => trim((string) ($request->trajet_id ?? '')),
            'vehicule_id' => trim((string) ($request->vehicule_id ?? '')),
            'date_heure_depart' => trim((string) ($request->date_heure_depart ?? '')),
            'statut' => trim((string) ($request->statut ?? '')),
        ];
        $errors = [];

        $trajetId = filter_var($values['trajet_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($trajetId === false || !$model->canUseTrajet($trajetId, $currentTrajetId)) {
            $errors['trajet_id'] = 'Sélectionnez un trajet existant et actif.';
            $trajetId = 0;
        }

        $vehiculeId = filter_var($values['vehicule_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($vehiculeId === false || !$model->canUseVehicule($vehiculeId, $currentVehiculeId)) {
            $errors['vehicule_id'] = 'Sélectionnez un véhicule disponible.';
            $vehiculeId = 0;
        }

        $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $values['date_heure_depart']);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (
            $dateTime === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $dateTime->format('Y-m-d\TH:i') !== $values['date_heure_depart']
        ) {
            $errors['date_heure_depart'] = 'Saisissez une date et une heure de départ valides.';
        } elseif (
            $vehiculeId > 0
            && !$model->isVehicleFreeAt($vehiculeId, $values['date_heure_depart'], $currentDepartId)
        ) {
            $errors['vehicule_id'] = 'Ce véhicule est déjà affecté à un autre départ à cette date et heure.';
        }

        if (!in_array($values['statut'], self::STATUSES, true)) {
            $errors['statut'] = 'Sélectionnez un statut valide.';
        }

        return [$values, $errors, [
            'trajet_id' => $trajetId,
            'vehicule_id' => $vehiculeId,
            'date_heure_depart' => $values['date_heure_depart'],
            'statut' => $values['statut'],
        ]];
    }

    /** @param array<string, string> $values @param array<string, string> $errors */
    private static function renderForm(
        array $values,
        array $errors,
        ?int $departId,
        ?int $currentTrajetId = null,
        ?int $currentVehiculeId = null,
        ?string $submissionKey = null
    ): void {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $model = new Depart(Flight::db());
        Flight::render('depart_form', [
            'values' => $values,
            'errors' => $errors,
            'departId' => $departId,
            'trajets' => $model->trajetsForForm($currentTrajetId),
            'vehicules' => $model->vehiculesForForm($currentVehiculeId),
            'statuses' => self::STATUSES,
            'csrfToken' => Auth::csrfToken(),
            'submissionKey' => $submissionKey,
            'flash' => $flash,
        ], 'body_content');
        Flight::render('layout', [
            'title' => ($departId === null ? 'Nouveau départ' : 'Modifier le départ') . ' - Taxi-Brousse Manager',
        ]);
    }

    private static function validCsrf(): bool
    {
        if (Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            return true;
        }

        Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
        return false;
    }

    private static function validId(string $id): int
    {
        $validated = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $validated === false ? 0 : $validated;
    }

    private static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('not_found', [], 'body_content');
        Flight::render('layout', ['title' => 'Page introuvable - Taxi-Brousse Manager']);
    }
}
