<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Navigation;
use App\Core\SecurityMailer;
use App\Models\AuditLog;
use App\Models\SecurityToken;
use App\Models\Utilisateur;
use App\Models\UserPreference;
use Flight;
use PDOException;

class AuthController
{
    public static function profile(): void
    {
        if (!Auth::requireRoles(['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], false)) {
            return;
        }

        $user = Auth::user();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        self::renderProfile([], [
            'nom' => $user['nom'],
            'prenom' => $user['prenom'],
            'email' => $user['email'],
        ], $flash);
    }

    public static function updateProfile(): void
    {
        if (!Auth::requireRoles(['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], false)) {
            return;
        }
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $user = Auth::user();
        $data = Flight::request()->data;
        $values = [
            'nom' => trim((string) ($data->nom ?? '')),
            'prenom' => trim((string) ($data->prenom ?? '')),
            'email' => trim((string) ($data->email ?? '')),
        ];
        $errors = [];
        if ($values['nom'] === '' || strlen($values['nom']) > 100) {
            $errors[] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if ($values['prenom'] === '' || strlen($values['prenom']) > 100) {
            $errors[] = 'Le prénom est obligatoire (100 caractères maximum).';
        }
        if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Saisissez une adresse e-mail valide (254 caractères maximum).';
        }

        $model = new Utilisateur(Flight::db());
        if ($errors === []) {
            try {
                $currentEmail = $user['email'];
                if (strcasecmp($currentEmail, $values['email']) === 0) {
                    $statement = Flight::db()->prepare('UPDATE utilisateurs SET nom=:nom,prenom=:prenom,email_verified_at=CASE WHEN pending_email IS NOT NULL AND email_verified_at IS NULL THEN datetime(\'now\') ELSE email_verified_at END,pending_email=NULL WHERE id=:id');
                    $statement->execute(['nom' => $values['nom'], 'prenom' => $values['prenom'], 'id' => $user['id']]);
                } else {
                    $duplicate = Flight::db()->prepare('SELECT 1 FROM utilisateurs WHERE email=:email COLLATE NOCASE AND id<>:id UNION SELECT 1 FROM utilisateurs WHERE pending_email=:email COLLATE NOCASE AND id<>:id LIMIT 1');
                    $duplicate->execute(['email' => $values['email'], 'id' => $user['id']]);
                    if ($duplicate->fetchColumn() !== false) {
                        $errors[] = 'Un autre compte utilise déjà cette adresse e-mail.';
                    } else {
                    $statement = Flight::db()->prepare('UPDATE utilisateurs SET nom=:nom,prenom=:prenom,pending_email=:email,email_verified_at=NULL WHERE id=:id');
                    $statement->execute(['nom' => $values['nom'], 'prenom' => $values['prenom'], 'email' => $values['email'], 'id' => $user['id']]);
                    $token = (new SecurityToken(Flight::db()))->issue((int) $user['id'], 'EMAIL_VERIFICATION', $values['email']);
                    SecurityMailer::send('EMAIL_VERIFICATION', $values['email'], $token, '/verifier-email/confirmer');
                    }
                }
                if ($errors !== []) {
                    self::renderProfile($errors, $values, null);
                    return;
                }
                $_SESSION['user']['nom'] = $values['nom'];
                $_SESSION['user']['prenom'] = $values['prenom'];
                $_SESSION['flash'] = ['type' => 'success', 'message' => strcasecmp($currentEmail, $values['email']) === 0 ? 'Votre profil a été mis à jour.' : 'Profil mis à jour. Confirmez la nouvelle adresse e-mail depuis le lien envoyé.'];
                Flight::redirect('/profil');
                return;
            } catch (PDOException $exception) {
                if (str_contains($exception->getMessage(), 'UNIQUE constraint failed')) {
                    $errors[] = 'Un compte utilise déjà cette adresse e-mail.';
                } else {
                    throw $exception;
                }
            }
        }

        self::renderProfile($errors, $values, null);
    }

    public static function changePassword(): void
    {
        if (!Auth::requireRoles(['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], false)) {
            return;
        }
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $user = Auth::user();
        $data = Flight::request()->data;
        $currentPassword = (string) ($data->current_password ?? '');
        $newPassword = (string) ($data->new_password ?? '');
        $confirmation = (string) ($data->password_confirmation ?? '');
        $errors = [];
        $account = (new Utilisateur(Flight::db()))->findById($user['id']);
        if ($account === false || !password_verify($currentPassword, $account['mot_de_passe_hash'])) {
            $errors[] = 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($newPassword) < 12) {
            $errors[] = 'Le nouveau mot de passe doit contenir au moins 12 caractères.';
        }
        if ($newPassword !== $confirmation) {
            $errors[] = 'La confirmation du nouveau mot de passe ne correspond pas.';
        }
        if ($currentPassword !== '' && $newPassword === $currentPassword) {
            $errors[] = 'Choisissez un mot de passe différent de l’actuel.';
        }

        if ($errors !== []) {
            self::renderProfile($errors, [
                'nom' => $user['nom'], 'prenom' => $user['prenom'], 'email' => $user['email'],
            ], null);
            return;
        }

        (new Utilisateur(Flight::db()))->updatePassword($user['id'], $newPassword);
        session_regenerate_id(true);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Votre mot de passe a été modifié.'];
        Flight::redirect('/profil');
    }

    public static function updatePreferences(): void
    {
        if (!Auth::requireRoles(['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], false)) {
            return;
        }
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $data = Flight::request()->data;
        $language = (string) ($data->language ?? '');
        if (!in_array($language, ['fr', 'mg'], true)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Choisissez une langue proposée.'];
            Flight::redirect('/profil#preferences');
            return;
        }

        $enabled = ($data->notifications_enabled ?? '') === '1';
        (new UserPreference(Flight::db()))->save((int) Auth::user()['id'], $language, $enabled);
        $_SESSION['language'] = $language;
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Vos préférences ont été enregistrées.'];
        Flight::redirect('/profil#preferences');
    }

    public static function loginForm(): void
    {
        if (Auth::user() !== null) {
            Flight::redirect('/');
            return;
        }

        self::renderLogin([], '');
    }

    public static function login(): void
    {
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $email = trim((string) (Flight::request()->data->email ?? ''));
        $password = (string) (Flight::request()->data->password ?? '');
        $account = (new Utilisateur(Flight::db()))->findActiveByEmail($email);

        if ($account === false || !password_verify($password, $account['mot_de_passe_hash'])) {
            (new AuditLog(Flight::db()))->record(null, 'LOGIN_FAILED');
            self::renderLogin(['Identifiants incorrects ou compte inactif.'], $email);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $account['id'],
            'nom' => $account['nom'],
            'prenom' => $account['prenom'],
            'email' => $account['email'],
            'role' => $account['role'],
            'email_verified_at' => $account['email_verified_at'] ?? null,
        ];
        $_SESSION['language'] = (new UserPreference(Flight::db()))->forUser((int) $account['id'])['language'];
        unset($_SESSION['csrf_token']);
        Flight::redirect('/');
    }

    public static function logout(): void
    {
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
        Flight::redirect('/connexion');
    }

    public static function users(): void
    {
        Navigation::rememberList('comptes');
        if (!Auth::requireRoles(['ADMINISTRATEUR'])) {
            return;
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('users', [
            'users' => (new Utilisateur(Flight::db()))->all(),
            'roles' => (new Utilisateur(Flight::db()))->roles(),
            'errors' => [],
            'old' => [],
            'csrfToken' => Auth::csrfToken(),
            'flash' => $flash,
        ], 'body_content');
        Flight::render('layout', ['title' => 'Comptes utilisateurs - Taxi-Brousse Manager']);
    }

    public static function createUser(): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR'])) {
            return;
        }
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $data = Flight::request()->data;
        $nom = trim((string) ($data->nom ?? ''));
        $prenom = trim((string) ($data->prenom ?? ''));
        $email = trim((string) ($data->email ?? ''));
        $password = (string) ($data->password ?? '');
        $role = (string) ($data->role ?? '');
        $errors = [];

        if ($nom === '' || strlen($nom) > 100) {
            $errors[] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if ($prenom === '' || strlen($prenom) > 100) {
            $errors[] = 'Le prénom est obligatoire (100 caractères maximum).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Saisissez une adresse e-mail valide.';
        }
        if (strlen($password) < 12) {
            $errors[] = 'Le mot de passe doit contenir au moins 12 caractères.';
        }
        $roles = (new Utilisateur(Flight::db()))->roles();
        if (!in_array($role, array_column($roles, 'nom'), true)) {
            $errors[] = 'Sélectionnez un rôle valide.';
        }

        $old = compact('nom', 'prenom', 'email', 'role');
        if ($errors === []) {
            try {
                $model = new Utilisateur(Flight::db());
                $model->create($nom, $prenom, $email, $password, $role);
                $created = $model->findActiveByEmail($email);
                if ($created) {
                    $token = (new SecurityToken(Flight::db()))->issue((int) $created['id'], 'EMAIL_VERIFICATION', $email);
                    SecurityMailer::send('EMAIL_VERIFICATION', $email, $token, '/verifier-email/confirmer');
                    (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'USER_CREATED', 'utilisateur', (int) $created['id']);
                }
                Flight::redirect('/admin/utilisateurs?created=1');
                return;
            } catch (PDOException $exception) {
                if (str_contains($exception->getMessage(), 'UNIQUE constraint failed')) {
                    $errors[] = 'Un compte utilise déjà cette adresse e-mail.';
                } else {
                    throw $exception;
                }
            }
        }

        Flight::render('users', [
            'users' => (new Utilisateur(Flight::db()))->all(),
            'roles' => $roles,
            'errors' => $errors,
            'old' => $old,
            'csrfToken' => Auth::csrfToken(),
            'flash' => null,
        ], 'body_content');
        Flight::render('layout', ['title' => 'Comptes utilisateurs - Taxi-Brousse Manager']);
    }

    public static function updateUserRole(string $id): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR'])) {
            return;
        }
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $role = trim((string) (Flight::request()->data->role ?? ''));
        $users = new Utilisateur(Flight::db());
        $validRoles = array_column($users->roles(), 'nom');
        if ($userId === false || !in_array($role, $validRoles, true)) {
            Flight::halt(400, 'Compte ou rôle invalide.');
            return;
        }
        if ((int) Auth::user()['id'] === $userId && $role !== 'ADMINISTRATEUR') {
            Flight::halt(400, 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
            return;
        }
        if (!$users->setRole($userId, $role)) {
            Flight::halt(404, 'Compte introuvable.');
            return;
        }
        (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'ROLE_CHANGED', 'utilisateur', $userId, ['role' => $role]);

        Flight::redirect('/admin/utilisateurs?updated=1');
    }

    public static function toggleUserActive(string $id): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR'])) {
            return;
        }
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($userId === false) {
            Flight::halt(400, 'Identifiant de compte invalide.');
            return;
        }
        if ((int) Auth::user()['id'] === $userId) {
            Flight::halt(400, 'Vous ne pouvez pas désactiver votre propre compte.');
            return;
        }
        if (!(new Utilisateur(Flight::db()))->toggleActive($userId)) {
            Flight::halt(404, 'Compte introuvable.');
            return;
        }
        (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'USER_STATUS_CHANGED', 'utilisateur', $userId);

        Flight::redirect('/admin/utilisateurs?updated=1');
    }

    public static function deleteUserPermanently(string $id): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR'])) {
            return;
        }
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) {
            Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.');
            return;
        }

        $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($userId === false) {
            Flight::halt(400, 'Identifiant de compte invalide.');
            return;
        }
        $model = new Utilisateur(Flight::db());
        $user = null;
        foreach ($model->all() as $candidate) {
            if ((int) $candidate['id'] === $userId) {
                $user = $candidate;
                break;
            }
        }
        if ($user === null) {
            Flight::halt(404, 'Compte introuvable.');
            return;
        }
        if ((int) $user['actif'] === 1) {
            Flight::halt(400, 'Désactivez le compte avant sa suppression définitive.');
            return;
        }
        if ((int) Auth::user()['id'] === $userId) {
            Flight::halt(400, 'Vous ne pouvez pas supprimer votre propre compte administrateur.');
            return;
        }

        try {
            $model->deletePermanently($userId);
            (new AuditLog(Flight::db()))->record((int) Auth::user()['id'], 'USER_DELETED', 'utilisateur', $userId);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le compte a été supprimé définitivement.'];
        } catch (PDOException $exception) {
            if (!str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed')) {
                throw $exception;
            }
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ce compte est lié à des réservations et ne peut pas être supprimé définitivement.'];
        }

        Flight::redirect(Navigation::listUrl('comptes', '/admin/utilisateurs'));
    }

    /** @param list<string> $errors */
    private static function renderLogin(array $errors, string $email): void
    {
        Flight::render('login', [
            'errors' => $errors,
            'email' => $email,
            'csrfToken' => Auth::csrfToken(),
        ], 'body_content');
        Flight::render('layout', ['title' => 'Connexion - Taxi-Brousse Manager']);
    }

    /** @param list<string> $errors @param array{nom:string, prenom:string, email:string} $values */
    private static function renderProfile(array $errors, array $values, ?array $flash): void
    {
        $user = Auth::user();
        $preferences = $user === null
            ? ['language' => 'fr', 'notifications_enabled' => 1]
            : (new UserPreference(Flight::db()))->forUser((int) $user['id']);
        $_SESSION['language'] = $preferences['language'];
        Flight::render('profile', [
            'errors' => $errors,
            'values' => $values,
            'flash' => $flash,
            'csrfToken' => Auth::csrfToken(),
            'preferences' => $preferences,
        ], 'body_content');
        Flight::render('layout', ['title' => 'Mon profil - Taxi-Brousse Manager']);
    }
}
