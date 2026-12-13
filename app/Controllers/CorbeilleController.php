<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\AuditLog;
use App\Models\Corbeille;
use Flight;
use PDOException;

final class CorbeilleController
{
    public static function index(): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR'])) {
            return;
        }
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('corbeille', [
            'items' => (new Corbeille(Flight::db()))->inactiveItems(),
            'flash' => $flash,
            'csrfToken' => Auth::csrfToken(),
        ], 'body_content');
        Flight::render('layout', ['title' => 'Corbeille - Taxi-Brousse Manager']);
    }

    public static function restore(string $type, string $id): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR']) || !self::validCsrf()) {
            return;
        }
        $itemId = self::validId($id);
        $model = new Corbeille(Flight::db());
        if ($itemId === 0 || !$model->restore($type, $itemId)) {
            self::flash('error', 'Cet élément n’est plus présent dans la corbeille.');
            Flight::redirect('/admin/corbeille');
            return;
        }

        (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], strtoupper($type) . '_RESTORED', $type, $itemId);
        self::flash('success', Corbeille::label($type) . ' réactivé. Les données liées n’ont pas été modifiées.');
        Flight::redirect('/admin/corbeille');
    }

    public static function deletePermanently(string $type, string $id): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR']) || !self::validCsrf()) {
            return;
        }
        $itemId = self::validId($id);
        if ($type === 'compte' && $itemId === (int) Auth::user()['id']) {
            self::flash('error', 'Vous ne pouvez pas supprimer définitivement votre propre compte.');
            Flight::redirect('/admin/corbeille');
            return;
        }

        try {
            $model = new Corbeille(Flight::db());
            if ($itemId === 0 || !$model->deletePermanently($type, $itemId)) {
                self::flash('error', 'Cet élément n’est plus présent dans la corbeille.');
            } else {
                (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], strtoupper($type) . '_DELETED', $type, $itemId);
                self::flash('success', Corbeille::label($type) . ' supprimé définitivement.');
            }
        } catch (PDOException $exception) {
            if (!str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed')) {
                throw $exception;
            }
            self::flash('error', 'Cet élément est lié à des données historiques et ne peut pas être supprimé définitivement.');
        }
        Flight::redirect('/admin/corbeille');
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
        $value = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $value === false ? 0 : $value;
    }

    private static function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}
