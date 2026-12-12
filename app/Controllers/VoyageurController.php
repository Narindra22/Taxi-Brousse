<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\ListFilters;
use App\Models\Voyageur;
use Flight;
use PDOException;

class VoyageurController
{
    private const ROLES = ['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'];
    private const PER_PAGE = 10;

    public static function index(): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }

        $model = new Voyageur(Flight::db());
        $search = ListFilters::text(Flight::request()->query->q ?? '');
        $total = $model->count($search);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $requestedPage = ListFilters::positiveInt(Flight::request()->query->page ?? 1);
        $page = max(1, min($pages, $requestedPage));
        $list = $model->paginate($page, self::PER_PAGE, $search);
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        Flight::render('home', [
            'voyageurs' => $list['items'],
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'search' => $search,
            'errors' => [],
            'old' => [],
            'csrfToken' => Auth::csrfToken(),
            'flash' => $flash,
        ], 'body_content');
        Flight::render('layout', ['title' => 'Voyageurs - Taxi-Brousse Manager']);
    }

    public static function show(string $id): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }
        $voyageur = (new Voyageur(Flight::db()))->find(self::validId($id));
        if ($voyageur === false) {
            self::notFound();
            return;
        }

        Flight::render('voyageur_show', ['voyageur' => $voyageur], 'body_content');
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

        [$values, $errors] = self::validatedInput();
        if ($errors !== []) {
            $list = (new Voyageur(Flight::db()))->paginate(1, self::PER_PAGE);
            Flight::render('home', [
                'voyageurs' => $list['items'],
                'page' => 1,
                'pages' => max(1, (int) ceil($list['total'] / self::PER_PAGE)),
                'total' => $list['total'],
                'search' => '',
                'errors' => $errors,
                'old' => $values,
                'csrfToken' => Auth::csrfToken(),
                'flash' => null,
            ], 'body_content');
            Flight::render('layout', ['title' => 'Voyageurs - Taxi-Brousse Manager']);
            return;
        }

        (new Voyageur(Flight::db()))->create(
            $values['nom'], $values['prenom'], $values['telephone'], $values['email'] ?: null
        );
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le voyageur a été ajouté.'];
        Flight::redirect('/voyageurs');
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
        Flight::redirect('/voyageurs/' . $voyageurId);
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
        try {
            if (!(new Voyageur(Flight::db()))->delete($voyageurId)) {
                self::notFound();
                return;
            }
        } catch (PDOException $exception) {
            if (str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed')) {
                $_SESSION['flash'] = [
                    'type' => 'error',
                    'message' => 'Ce voyageur a des réservations associées et ne peut pas être supprimé.',
                ];
                Flight::redirect('/voyageurs');
                return;
            }
            throw $exception;
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le voyageur a été supprimé.'];
        Flight::redirect('/voyageurs');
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
