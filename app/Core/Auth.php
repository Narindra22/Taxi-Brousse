<?php

declare(strict_types=1);

namespace App\Core;

use Flight;

final class Auth
{
    public static function boot(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('taxibrousse_session');
        session_set_cookie_params([
            'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
            'path' => '/',
        ]);
        session_start();
    }

    /** @return array{id:int, nom:string, prenom:string, email:string, role:string, email_verified_at?:?string}|null */
    public static function user(): ?array
    {
        $user = $_SESSION['user'] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    /** @param list<string> $roles */
    public static function requireRoles(array $roles, bool $requireVerifiedEmail = true): bool
    {
        $user = self::user();
        if ($user === null) {
            Flight::redirect('/connexion');
            return false;
        }

        $statement = Flight::db()->prepare(
            'SELECT u.nom, u.prenom, u.email, u.actif, u.email_verified_at, r.nom AS role
             FROM utilisateurs u JOIN roles r ON r.id = u.role_id
             WHERE u.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $user['id']]);
        $currentAccount = $statement->fetch();
        if ($currentAccount === false || (int) $currentAccount['actif'] !== 1) {
            unset($_SESSION['user']);
            Flight::redirect('/connexion');
            return false;
        }

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'nom' => $currentAccount['nom'],
            'prenom' => $currentAccount['prenom'],
            'email' => $currentAccount['email'],
            'role' => $currentAccount['role'],
            'email_verified_at' => $currentAccount['email_verified_at'],
        ];

        if (!in_array($currentAccount['role'], $roles, true)) {
            Flight::halt(403, 'Accès interdit. Votre rôle ne permet pas cette action.');
            return false;
        }

        if ($requireVerifiedEmail && empty($currentAccount['email_verified_at'])) {
            Flight::redirect('/verifier-email');
            return false;
        }

        return true;
    }
}
