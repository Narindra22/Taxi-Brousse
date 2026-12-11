<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\Trajet;
use Flight;

class TrajetController
{
    private const ROLES = ['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'];

    public static function index(): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }

        Flight::render('trajets', [
            'trajets' => (new Trajet(Flight::db()))->all(),
        ], 'body_content');
        Flight::render('layout', ['title' => 'Trajets - Taxi-Brousse Manager']);
    }

    public static function show(string $id): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }

        $trajet = (new Trajet(Flight::db()))->findWithDeparts(self::validId($id));
        if ($trajet === false) {
            Flight::response()->status(404);
            Flight::render('not_found', [], 'body_content');
            Flight::render('layout', ['title' => 'Page introuvable - Taxi-Brousse Manager']);
            return;
        }

        Flight::render('trajet_show', $trajet, 'body_content');
        Flight::render('layout', ['title' => 'Fiche trajet - Taxi-Brousse Manager']);
    }

    private static function validId(string $id): int
    {
        $validated = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $validated === false ? 0 : $validated;
    }
}
