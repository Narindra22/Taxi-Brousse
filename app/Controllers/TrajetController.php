<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Idempotency;
use App\Core\ListFilters;
use App\Core\Navigation;
use App\Core\Text;
use App\Models\Trajet;
use App\Models\AuditLog;
use Flight;
use PDOException;

class TrajetController
{
    private const MANAGER_ROLES = ['GESTIONNAIRE', 'ADMINISTRATEUR'];

    public static function index(): void
    {
        Navigation::rememberList('trajets');
        $query = Flight::request()->query;
        $filters = [
            'q' => ListFilters::text($query->q ?? ''),
            'actif' => ListFilters::choice($query->actif ?? null, ['tous', '1', '0'], 'tous'),
            'sort' => ListFilters::choice($query->sort ?? null, ['depart', 'arrivee', 'tarif', 'distance'], 'depart'),
            'direction' => ListFilters::choice($query->direction ?? null, ['asc', 'desc'], 'asc'),
        ];
        $canManage = in_array(Auth::user()['role'] ?? '', self::MANAGER_ROLES, true);
        if (!$canManage) {
            $filters['actif'] = '1';
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('trajets', [
            'trajets' => (new Trajet(Flight::db()))->all($filters),
            'filters' => $filters,
            'canManage' => $canManage,
            'isAdmin' => (Auth::user()['role'] ?? '') === 'ADMINISTRATEUR',
            'csrfToken' => Auth::csrfToken(),
            'flash' => $flash,
        ], 'body_content');
        Flight::render('layout', ['title' => 'Trajets - Taxi-Brousse Manager']);
    }

    public static function show(string $id): void
    {
        $trajet = (new Trajet(Flight::db()))->findWithDeparts(self::validId($id));
        if ($trajet === false) {
            self::notFound();
            return;
        }
        if ((int) $trajet['trajet']['actif'] === 0 && !in_array(Auth::user()['role'] ?? '', self::MANAGER_ROLES, true)) {
            self::notFound();
            return;
        }

        Flight::render('trajet_show', $trajet, 'body_content');
        Flight::render('layout', ['title' => 'Fiche trajet - Taxi-Brousse Manager']);
    }

    public static function createForm(): void
    {
        if (!Auth::requireRoles(self::MANAGER_ROLES)) {
            return;
        }

        self::renderForm(self::emptyValues(), [], null, Idempotency::newKey());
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

        [$values, $errors, $data] = self::validatedInput();
        if ($errors !== []) {
            self::renderForm($values, $errors, null, $submissionKey);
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
            'trajet.create',
            $submissionKey,
            Idempotency::fingerprint(['values' => $values, 'data' => $data]),
            fn (): int => (new Trajet(Flight::db()))->create(
                $values['ville_depart'],
                $values['ville_arrivee'],
                $data['distance_km'],
                $data['duree_estimee_minutes'],
                $data['tarif'],
                $data['actif']
            )
        );
        if ($result['status'] === 'conflict') {
            Flight::halt(409, 'Cette demande a déjà été reçue avec des données différentes. Vérifiez la liste des trajets avant d’en créer un autre.');
            return;
        }
        $trajetId = $result['resource_id'];
        if ($trajetId === null) {
            throw new \RuntimeException('La création du trajet n’a pas retourné son identifiant.');
        }
        if ($result['status'] === 'duplicate') {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Cette demande avait déjà été reçue; aucun trajet supplémentaire n’a été créé.'];
            Flight::redirect('/trajets/' . $trajetId . '/modifier');
            return;
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le trajet a été créé.'];
        Flight::redirect('/trajets/' . $trajetId . '/modifier');
    }

    public static function editForm(string $id): void
    {
        if (!Auth::requireRoles(self::MANAGER_ROLES)) {
            return;
        }

        $trajet = (new Trajet(Flight::db()))->find(self::validId($id));
        if ($trajet === false) {
            self::notFound();
            return;
        }

        self::renderForm(self::formValues($trajet), [], (int) $trajet['id']);
    }

    public static function update(string $id): void
    {
        if (!Auth::requireRoles(self::MANAGER_ROLES) || !self::validCsrf()) {
            return;
        }

        $trajetId = self::validId($id);
        $model = new Trajet(Flight::db());
        $trajet = $model->find($trajetId);
        if ($trajet === false) {
            self::notFound();
            return;
        }

        [$values, $errors, $data] = self::validatedInput();
        if ($errors !== []) {
            self::renderForm($values, $errors, $trajetId);
            return;
        }

        $model->update(
            $trajetId,
            $values['ville_depart'],
            $values['ville_arrivee'],
            $data['distance_km'],
            $data['duree_estimee_minutes'],
            $data['tarif'],
            $data['actif']
        );
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le trajet a été modifié.'];
        Flight::redirect('/trajets/' . $trajetId . '/modifier');
    }

    public static function setActive(string $id): void
    {
        if (!Auth::requireRoles(self::MANAGER_ROLES) || !self::validCsrf()) {
            return;
        }
        $trajetId = self::validId($id);
        $activeValue = (string) (Flight::request()->data->actif ?? '');
        if (!in_array($activeValue, ['0', '1'], true)) {
            Flight::halt(400, 'État du trajet invalide.');
            return;
        }

        $model = new Trajet(Flight::db());
        if (!$model->setActive($trajetId, $activeValue === '1')) {
            self::notFound();
            return;
        }
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => $activeValue === '1' ? 'Le trajet a été réactivé.' : 'Le trajet a été désactivé.',
        ];
        if ($activeValue === '0') (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'TRAJET_DEACTIVATED', 'trajet', $trajetId);
        Flight::redirect(Navigation::withQuery(Navigation::listUrl('trajets', '/trajets'), ['actif' => $activeValue]));
    }

    public static function deletePermanently(string $id): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR']) || !self::validCsrf()) {
            return;
        }
        $trajetId = self::validId($id);
        $model = new Trajet(Flight::db());
        $trajet = $model->find($trajetId);
        if ($trajet === false) {
            self::notFound();
            return;
        }
        if ((int) $trajet['actif'] === 1) {
            Flight::halt(400, 'Désactivez le trajet avant sa suppression définitive.');
            return;
        }
        try {
            $model->deletePermanently($trajetId);
            (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'TRAJET_DELETED', 'trajet', $trajetId);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le trajet a été supprimé définitivement.'];
        } catch (PDOException $exception) {
            if (!str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed')) {
                throw $exception;
            }
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ce trajet est lié à des départs et ne peut pas être supprimé définitivement.'];
        }
        Flight::redirect(Navigation::withQuery(Navigation::listUrl('trajets', '/trajets'), ['actif' => '0']));
    }

    /** @return array{ville_depart:string,ville_arrivee:string,distance_km:string,duree_estimee_minutes:string,tarif:string,actif:string} */
    private static function emptyValues(): array
    {
        return [
            'ville_depart' => '',
            'ville_arrivee' => '',
            'distance_km' => '',
            'duree_estimee_minutes' => '',
            'tarif' => '',
            'actif' => '1',
        ];
    }

    /** @param array<string, mixed> $trajet
     *  @return array{ville_depart:string,ville_arrivee:string,distance_km:string,duree_estimee_minutes:string,tarif:string,actif:string}
     */
    private static function formValues(array $trajet): array
    {
        return [
            'ville_depart' => (string) $trajet['ville_depart'],
            'ville_arrivee' => (string) $trajet['ville_arrivee'],
            'distance_km' => $trajet['distance_km'] === null ? '' : (string) $trajet['distance_km'],
            'duree_estimee_minutes' => $trajet['duree_estimee_minutes'] === null
                ? ''
                : (string) $trajet['duree_estimee_minutes'],
            'tarif' => (string) $trajet['tarif'],
            'actif' => (string) $trajet['actif'],
        ];
    }

    /**
     * @return array{
     *   0: array{ville_depart:string,ville_arrivee:string,distance_km:string,duree_estimee_minutes:string,tarif:string,actif:string},
     *   1: array<string,string>,
     *   2: array{distance_km:?float,duree_estimee_minutes:?int,tarif:int,actif:int}
     * }
     */
    private static function validatedInput(): array
    {
        $request = Flight::request()->data;
        $values = [
            'ville_depart' => trim((string) ($request->ville_depart ?? '')),
            'ville_arrivee' => trim((string) ($request->ville_arrivee ?? '')),
            'distance_km' => trim((string) ($request->distance_km ?? '')),
            'duree_estimee_minutes' => trim((string) ($request->duree_estimee_minutes ?? '')),
            'tarif' => trim((string) ($request->tarif ?? '')),
            'actif' => isset($request->actif) ? '1' : '0',
        ];
        $errors = [];

        foreach (['ville_depart' => 'La ville de départ', 'ville_arrivee' => 'La ville d’arrivée'] as $field => $label) {
            if ($values[$field] === '' || Text::length($values[$field]) > 100) {
                $errors[$field] = $label . ' est obligatoire (100 caractères maximum).';
            }
        }
        if (
            $values['ville_depart'] !== ''
            && $values['ville_arrivee'] !== ''
            && strcasecmp($values['ville_depart'], $values['ville_arrivee']) === 0
        ) {
            $errors['ville_arrivee'] = 'La ville d’arrivée doit être différente de la ville de départ.';
        }

        $distance = null;
        if ($values['distance_km'] !== '') {
            if (!is_numeric($values['distance_km']) || !is_finite((float) $values['distance_km']) || (float) $values['distance_km'] < 0) {
                $errors['distance_km'] = 'La distance doit être un nombre positif ou nul.';
            } else {
                $distance = (float) $values['distance_km'];
            }
        }

        $duration = null;
        if ($values['duree_estimee_minutes'] !== '') {
            $validatedDuration = filter_var($values['duree_estimee_minutes'], FILTER_VALIDATE_INT);
            if ($validatedDuration === false || $validatedDuration < 1) {
                $errors['duree_estimee_minutes'] = 'La durée doit être un nombre entier de minutes supérieur à zéro.';
            } else {
                $duration = $validatedDuration;
            }
        }

        $fare = filter_var($values['tarif'], FILTER_VALIDATE_INT);
        if ($fare === false || $fare < 0) {
            $errors['tarif'] = 'Le tarif doit être un nombre entier positif ou nul (en ariary).';
            $fare = 0;
        }

        return [$values, $errors, [
            'distance_km' => $distance,
            'duree_estimee_minutes' => $duration,
            'tarif' => $fare,
            'actif' => (int) $values['actif'],
        ]];
    }

    /** @param array<string, string> $values @param array<string, string> $errors */
    private static function renderForm(array $values, array $errors, ?int $trajetId, ?string $submissionKey = null): void
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('trajet_form', [
            'values' => $values,
            'errors' => $errors,
            'trajetId' => $trajetId,
            'csrfToken' => Auth::csrfToken(),
            'submissionKey' => $submissionKey,
            'flash' => $flash,
        ], 'body_content');
        Flight::render('layout', ['title' => ($trajetId === null ? 'Nouveau trajet' : 'Modifier le trajet') . ' - Taxi-Brousse Manager']);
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
