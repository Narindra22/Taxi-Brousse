<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Idempotency;
use App\Core\ListFilters;
use App\Core\Navigation;
use App\Models\Voyageur;
use App\Models\AuditLog;
use Flight;
use PDOException;

class VoyageurController
{
    private const ROLES = ['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'];
    private const PER_PAGE = 10;

    public static function index(): void
    {
        Navigation::rememberList('voyageurs');
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }

        $model = new Voyageur(Flight::db());
        $query = Flight::request()->query;
        $search = ListFilters::text($query->q ?? '');
        $isAdmin = (Auth::user()['role'] ?? '') === 'ADMINISTRATEUR';
        $includeInactive = $isAdmin && ($query->inactifs ?? '') === '1';
        $total = $model->count($search, $includeInactive);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $requestedPage = ListFilters::positiveInt($query->page ?? 1);
        $page = max(1, min($pages, $requestedPage));
        $list = $model->paginate($page, self::PER_PAGE, $search, $includeInactive);
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        Flight::render('home', [
            'voyageurs' => $list['items'],
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'search' => $search,
            'includeInactive' => $includeInactive,
            'isAdmin' => $isAdmin,
            'errors' => [],
            'old' => [],
            'csrfToken' => Auth::csrfToken(),
            'submissionKey' => Idempotency::newKey(),
            'flash' => $flash,
        ], 'body_content');
        Flight::render('layout', ['title' => 'Voyageurs - Taxi-Brousse Manager']);
    }

    public static function show(string $id): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }
        $isAdmin = (Auth::user()['role'] ?? '') === 'ADMINISTRATEUR';
        $voyageur = (new Voyageur(Flight::db()))->find(self::validId($id), $isAdmin);
        if ($voyageur === false) {
            self::notFound();
            return;
        }

        Flight::render('voyageur_show', [
            'voyageur' => $voyageur,
            'isAdmin' => $isAdmin,
        ], 'body_content');
        Flight::render('layout', ['title' => 'Fiche voyageur - Taxi-Brousse Manager']);
    }

    public static function editForm(string $id): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }
        $voyageur = (new Voyageur(Flight::db()))->find(self::validId($id));
        if ($voyageur === false) {
            self::notFound();
            return;
        }

        self::renderEdit($voyageur, [], $voyageur);
    }

    public static function store(): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }
        if (!self::validCsrf()) {
            return;
        }

        $submissionKey = trim((string) (Flight::request()->data->submission_key ?? ''));
        if (!Idempotency::isValidKey($submissionKey)) {
            Flight::halt(400, 'Identifiant de soumission invalide. Rechargez le formulaire.');
            return;
        }

        [$values, $errors] = self::validatedInput();
        if ($errors !== []) {
            $list = (new Voyageur(Flight::db()))->paginate(1, self::PER_PAGE);
            Flight::render('home', [
                'voyageurs' => $list['items'],
                'page' => 1,
                'pages' => max(1, (int) ceil($list['total'] / self::PER_PAGE)),
                'total' => $list['total'],
                'search' => '',
                'includeInactive' => false,
                'isAdmin' => (Auth::user()['role'] ?? '') === 'ADMINISTRATEUR',
                'errors' => $errors,
                'old' => $values,
                'csrfToken' => Auth::csrfToken(),
                'submissionKey' => $submissionKey,
                'flash' => null,
            ], 'body_content');
            Flight::render('layout', ['title' => 'Voyageurs - Taxi-Brousse Manager']);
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
            'voyageur.create',
            $submissionKey,
            Idempotency::fingerprint($values),
            fn (): int => (new Voyageur(Flight::db()))->create(
                $values['nom'],
                $values['prenom'],
                $values['telephone'],
                $values['email'] ?: null
            )
        );
        if ($result['status'] === 'conflict') {
            Flight::halt(409, 'Cette demande a déjà été reçue avec des données différentes. Vérifiez la liste des voyageurs avant d’en ajouter un autre.');
            return;
        }
        if ($result['status'] === 'duplicate') {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Cette demande avait déjà été reçue; aucun voyageur supplémentaire n’a été créé.'];
            Flight::redirect(Navigation::listUrl('voyageurs', '/voyageurs'));
            return;
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le voyageur a été ajouté.'];
        Flight::redirect(Navigation::listUrl('voyageurs', '/voyageurs'));
    }

    public static function update(string $id): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }
        if (!self::validCsrf()) {
            return;
        }
        $voyageurId = self::validId($id);
        $model = new Voyageur(Flight::db());
        $existing = $model->find($voyageurId);
        if ($existing === false) {
            self::notFound();
            return;
        }

        [$values, $errors] = self::validatedInput();
        if ($errors !== []) {
            self::renderEdit($existing, $errors, $values);
            return;
        }

        $model->update($voyageurId, $values['nom'], $values['prenom'], $values['telephone'], $values['email'] ?: null);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Les informations du voyageur ont été modifiées.'];
        Flight::redirect('/voyageurs/' . $voyageurId . '?updated=1');
    }

    public static function delete(string $id): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }
        if (!self::validCsrf()) {
            return;
        }
        $voyageurId = self::validId($id);
        $result = (new Voyageur(Flight::db()))->deactivate($voyageurId);
        if ($result === 'deactivated') (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'VOYAGEUR_DEACTIVATED', 'voyageur', $voyageurId);
        $messages = [
            'deactivated' => ['success', 'Le voyageur a été désactivé.'],
            'already_inactive' => ['error', 'Ce voyageur est déjà désactivé.'],
            'has_reservations' => ['error', 'Ce voyageur a des réservations associées et ne peut pas être désactivé.'],
            'not_found' => ['error', 'Voyageur introuvable.'],
        ];
        [$type, $message] = $messages[$result];
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        Flight::redirect('/voyageurs');
    }

    public static function reactivate(string $id): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR'])) {
            return;
        }
        if (!self::validCsrf()) {
            return;
        }

        $voyageurId = self::validId($id);
        $model = new Voyageur(Flight::db());
        if (!$model->setActive($voyageurId, true)) {
            self::notFound();
            return;
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le voyageur a été réactivé.'];
        Flight::redirect(Navigation::withQuery(Navigation::listUrl('voyageurs', '/voyageurs'), ['inactifs' => '1']));
    }

    public static function deletePermanently(string $id): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR'])) {
            return;
        }
        if (!self::validCsrf()) {
            return;
        }

        $voyageurId = self::validId($id);
        $model = new Voyageur(Flight::db());
        $voyageur = $model->find($voyageurId, true);
        if ($voyageur === false) {
            self::notFound();
            return;
        }
        if ((int) $voyageur['actif'] === 1) {
            Flight::halt(400, 'Désactivez le voyageur avant sa suppression définitive.');
            return;
        }

        try {
            $model->deletePermanently($voyageurId);
            (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'VOYAGEUR_DELETED', 'voyageur', $voyageurId);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le voyageur a été supprimé définitivement.'];
        } catch (PDOException $exception) {
            if (!str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed')) {
                throw $exception;
            }
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ce voyageur est lié à des réservations et ne peut pas être supprimé définitivement.'];
        }
        Flight::redirect(Navigation::withQuery(Navigation::listUrl('voyageurs', '/voyageurs'), ['inactifs' => '1']));
    }

    private static function validId(string $id): int
    {
        $validated = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $validated === false ? 0 : $validated;
    }

    private static function validCsrf(): bool
    {
        if (Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            return true;
        }

        Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
        return false;
    }

    /** @return array{0: array{nom:string,prenom:string,telephone:string,email:string},1: array<string,string>} */
    private static function validatedInput(): array
    {
        $data = Flight::request()->data;
        $values = [
            'nom' => trim((string) ($data->nom ?? '')),
            'prenom' => trim((string) ($data->prenom ?? '')),
            'telephone' => trim((string) ($data->telephone ?? '')),
            'email' => trim((string) ($data->email ?? '')),
        ];
        $errors = [];

        if ($values['nom'] === '' || strlen($values['nom']) > 100) {
            $errors['nom'] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if ($values['prenom'] === '' || strlen($values['prenom']) > 100) {
            $errors['prenom'] = 'Le prénom est obligatoire (100 caractères maximum).';
        }
        if (!preg_match('/^[0-9+(). -]{6,25}$/', $values['telephone'])) {
            $errors['telephone'] = 'Saisissez un numéro de téléphone valide.';
        }
        if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }

        return [$values, $errors];
    }

    /** @param array<string, mixed> $voyageur @param array<string, string> $errors @param array<string, mixed> $values */
    private static function renderEdit(array $voyageur, array $errors, array $values): void
    {
        Flight::render('voyageur_edit', [
            'voyageur' => $voyageur,
            'errors' => $errors,
            'values' => $values,
            'csrfToken' => Auth::csrfToken(),
        ], 'body_content');
        Flight::render('layout', ['title' => 'Modifier un voyageur - Taxi-Brousse Manager']);
    }

    private static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('not_found', [], 'body_content');
        Flight::render('layout', ['title' => 'Page introuvable - Taxi-Brousse Manager']);
    }
}
