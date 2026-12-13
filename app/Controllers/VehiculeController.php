<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Idempotency;
use App\Core\Navigation;
use App\Core\Text;
use App\Models\Vehicule;
use App\Models\AuditLog;
use Flight;
use PDOException;

class VehiculeController
{
    private const ROLES = ['GESTIONNAIRE', 'ADMINISTRATEUR'];
    private const STATUSES = ['DISPONIBLE', 'EN_MAINTENANCE', 'INACTIF'];

    public static function index(): void
    {
        Navigation::rememberList('vehicules');
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        Flight::render('vehicules', [
            'vehicules' => (new Vehicule(Flight::db()))->all(),
            'flash' => $flash,
            'isAdmin' => (Auth::user()['role'] ?? '') === 'ADMINISTRATEUR',
            'csrfToken' => Auth::csrfToken(),
        ], 'body_content');
        Flight::render('layout', ['title' => 'Véhicules - Taxi-Brousse Manager']);
    }

    public static function createForm(): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }

        self::renderForm(self::emptyValues(), [], null, Idempotency::newKey());
    }

    public static function store(): void
    {
        if (!Auth::requireRoles(self::ROLES) || !self::validCsrf()) {
            return;
        }

        $submissionKey = trim((string) (Flight::request()->data->submission_key ?? ''));
        if (!Idempotency::isValidKey($submissionKey)) {
            Flight::halt(400, 'Identifiant de soumission invalide. Rechargez le formulaire.');
            return;
        }

        [$values, $errors, $data] = self::validatedInput();
        $model = new Vehicule(Flight::db());
        if ($errors !== []) {
            self::renderForm($values, $errors, null, $submissionKey);
            return;
        }

        try {
            $user = Auth::user();
            if ($user === null) {
                Flight::redirect('/connexion');
                return;
            }
            $result = Idempotency::execute(
                Flight::db(),
                (int) $user['id'],
                'vehicule.create',
                $submissionKey,
                Idempotency::fingerprint(['values' => $values, 'data' => $data]),
                fn (): int => $model->create(
                    $values['immatriculation'],
                    $data['marque'],
                    $data['modele'],
                    $data['capacite'],
                    $values['statut']
                )
            );
        } catch (PDOException $exception) {
            if (!str_contains($exception->getMessage(), 'UNIQUE constraint failed: vehicules.immatriculation')) {
                throw $exception;
            }
            $errors['immatriculation'] = 'Cette immatriculation est déjà utilisée.';
            self::renderForm($values, $errors, null, $submissionKey);
            return;
        }

        if ($result['status'] === 'conflict') {
            Flight::halt(409, 'Cette demande a déjà été reçue avec des données différentes. Vérifiez la liste des véhicules avant d’en ajouter un autre.');
            return;
        }
        if ($result['status'] === 'duplicate') {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Cette demande avait déjà été reçue; aucun véhicule supplémentaire n’a été créé.'];
            Flight::redirect(Navigation::listUrl('vehicules', '/vehicules'));
            return;
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le véhicule a été ajouté.'];
        Flight::redirect(Navigation::listUrl('vehicules', '/vehicules'));
    }

    public static function editForm(string $id): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }

        $vehicule = (new Vehicule(Flight::db()))->find(self::validId($id));
        if ($vehicule === false) {
            self::notFound();
            return;
        }

        self::renderForm(self::formValues($vehicule), [], (int) $vehicule['id']);
    }

    public static function update(string $id): void
    {
        if (!Auth::requireRoles(self::ROLES) || !self::validCsrf()) {
            return;
        }

        $vehiculeId = self::validId($id);
        $model = new Vehicule(Flight::db());
        $vehicule = $model->find($vehiculeId);
        if ($vehicule === false) {
            self::notFound();
            return;
        }

        [$values, $errors, $data] = self::validatedInput();
        if ($errors === [] && $model->registrationExists($values['immatriculation'], $vehiculeId)) {
            $errors['immatriculation'] = 'Cette immatriculation est déjà utilisée.';
        }
        if ($errors !== []) {
            self::renderForm($values, $errors, $vehiculeId);
            return;
        }

        try {
            $model->update(
                $vehiculeId,
                $values['immatriculation'],
                $data['marque'],
                $data['modele'],
                $data['capacite'],
                $values['statut']
            );
        } catch (PDOException $exception) {
            if (!str_contains($exception->getMessage(), 'UNIQUE constraint failed: vehicules.immatriculation')) {
                throw $exception;
            }
            $errors['immatriculation'] = 'Cette immatriculation est déjà utilisée.';
            self::renderForm($values, $errors, $vehiculeId);
            return;
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le véhicule a été modifié.'];
        Flight::redirect(Navigation::listUrl('vehicules', '/vehicules'));
    }

    public static function deactivate(string $id): void
    {
        if (!Auth::requireRoles(self::ROLES) || !self::validCsrf()) {
            return;
        }
        $vehiculeId = self::validId($id);
        if (!(new Vehicule(Flight::db()))->setInactive($vehiculeId)) {
            self::notFound();
            return;
        }
        (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'VEHICULE_DEACTIVATED', 'vehicule', $vehiculeId);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le véhicule a été désactivé.'];
        Flight::redirect(Navigation::listUrl('vehicules', '/vehicules'));
    }

    public static function deletePermanently(string $id): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR']) || !self::validCsrf()) {
            return;
        }
        $vehiculeId = self::validId($id);
        $model = new Vehicule(Flight::db());
        $vehicule = $model->find($vehiculeId);
        if ($vehicule === false) {
            self::notFound();
            return;
        }
        if ($vehicule['statut'] !== 'INACTIF') {
            Flight::halt(400, 'Désactivez le véhicule avant sa suppression définitive.');
            return;
        }
        try {
            $model->deletePermanently($vehiculeId);
            (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'VEHICULE_DELETED', 'vehicule', $vehiculeId);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le véhicule a été supprimé définitivement.'];
        } catch (PDOException $exception) {
            if (!str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed')) {
                throw $exception;
            }
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ce véhicule est lié à des départs et ne peut pas être supprimé définitivement.'];
        }
        Flight::redirect(Navigation::listUrl('vehicules', '/vehicules'));
    }

    /** @return array{immatriculation:string,marque:string,modele:string,capacite:string,statut:string} */
    private static function emptyValues(): array
    {
        return [
            'immatriculation' => '',
            'marque' => '',
            'modele' => '',
            'capacite' => '',
            'statut' => 'DISPONIBLE',
        ];
    }

    /** @param array<string, mixed> $vehicule
     *  @return array{immatriculation:string,marque:string,modele:string,capacite:string,statut:string}
     */
    private static function formValues(array $vehicule): array
    {
        return [
            'immatriculation' => (string) $vehicule['immatriculation'],
            'marque' => (string) ($vehicule['marque'] ?? ''),
            'modele' => (string) ($vehicule['modele'] ?? ''),
            'capacite' => (string) $vehicule['capacite'],
            'statut' => (string) $vehicule['statut'],
        ];
    }

    /**
     * @return array{
     *   0: array{immatriculation:string,marque:string,modele:string,capacite:string,statut:string},
     *   1: array<string,string>,
     *   2: array{marque:?string,modele:?string,capacite:int}
     * }
     */
    private static function validatedInput(): array
    {
        $request = Flight::request()->data;
        $values = [
            'immatriculation' => strtoupper(trim((string) ($request->immatriculation ?? ''))),
            'marque' => trim((string) ($request->marque ?? '')),
            'modele' => trim((string) ($request->modele ?? '')),
            'capacite' => trim((string) ($request->capacite ?? '')),
            'statut' => trim((string) ($request->statut ?? '')),
        ];
        $errors = [];

        if ($values['immatriculation'] === '' || Text::length($values['immatriculation']) > 20) {
            $errors['immatriculation'] = 'L’immatriculation est obligatoire (20 caractères maximum).';
        }
        foreach (['marque', 'modele'] as $field) {
            if (Text::length($values[$field]) > 100) {
                $errors[$field] = '100 caractères maximum.';
            }
        }

        $capacity = filter_var($values['capacite'], FILTER_VALIDATE_INT);
        if ($capacity === false || $capacity < 1) {
            $errors['capacite'] = 'La capacité doit être un nombre entier supérieur à zéro.';
            $capacity = 1;
        }
        if (!in_array($values['statut'], self::STATUSES, true)) {
            $errors['statut'] = 'Sélectionnez un statut valide.';
        }

        return [$values, $errors, [
            'marque' => $values['marque'] === '' ? null : $values['marque'],
            'modele' => $values['modele'] === '' ? null : $values['modele'],
            'capacite' => $capacity,
        ]];
    }

    /** @param array<string, string> $values @param array<string, string> $errors */
    private static function renderForm(array $values, array $errors, ?int $vehiculeId, ?string $submissionKey = null): void
    {
        Flight::render('vehicule_form', [
            'values' => $values,
            'errors' => $errors,
            'vehiculeId' => $vehiculeId,
            'csrfToken' => Auth::csrfToken(),
            'submissionKey' => $submissionKey,
        ], 'body_content');
        Flight::render('layout', [
            'title' => ($vehiculeId === null ? 'Nouveau véhicule' : 'Modifier le véhicule') . ' - Taxi-Brousse Manager',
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
