<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\SecurityMailer;
use App\Models\AuditLog;
use App\Models\SecurityToken;
use Flight;

final class SecurityController
{
    public static function forgotForm(): void { self::render('forgot_password', ['errors' => [], 'csrfToken' => Auth::csrfToken(), 'message' => null]); }

    public static function requestReset(): void
    {
        if (!self::csrf()) return;
        $email = trim((string) (Flight::request()->data->email ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
            $tokens = new SecurityToken(Flight::db());
            if (!$tokens->requestLimitReached('PASSWORD_RESET', $email)) {
                $q = Flight::db()->prepare('SELECT id,email FROM utilisateurs WHERE email=:e COLLATE NOCASE AND actif=1');
                $q->execute(['e' => $email]);
                if ($user = $q->fetch()) {
                    $token = $tokens->issue((int) $user['id'], 'PASSWORD_RESET');
                    SecurityMailer::send('PASSWORD_RESET', $user['email'], $token, '/reinitialiser-mot-de-passe');
                }
            }
        }
        self::render('forgot_password', ['errors' => [], 'csrfToken' => Auth::csrfToken(), 'message' => 'Si cette adresse est associée à un compte, un lien de réinitialisation a été envoyé.']);
    }

    public static function resetForm(): void
    {
        $token = (string) (Flight::request()->query->token ?? '');
        self::render('reset_password', ['token' => $token, 'csrfToken' => Auth::csrfToken(), 'errors' => [], 'done' => false]);
    }

    public static function resetPassword(): void
    {
        if (!self::csrf()) return;
        $data = Flight::request()->data;
        $token = (string) ($data->token ?? '');
        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->password_confirmation ?? '');
        $errors = [];
        if (strlen($password) < 12) $errors[] = 'Le mot de passe doit contenir au moins 12 caractères.';
        if (!hash_equals($password, $confirmation)) $errors[] = 'La confirmation du mot de passe ne correspond pas.';
        if ($errors === []) {
            $db = Flight::db();
            $db->beginTransaction();
            try {
                $q = $db->prepare('SELECT id,user_id FROM account_security_tokens WHERE token_hash=:h AND purpose=\'PASSWORD_RESET\' AND used_at IS NULL AND expires_at > datetime(\'now\')');
                $q->execute(['h' => hash('sha256', $token)]);
                $row = preg_match('/^[a-f0-9]{64}$/', $token) ? $q->fetch() : false;
                if (!$row) { $db->rollBack(); $errors[] = 'Ce lien est invalide ou expiré. Faites une nouvelle demande.'; }
                else {
                    $db->prepare('UPDATE account_security_tokens SET used_at=datetime(\'now\') WHERE user_id=:id AND purpose=\'PASSWORD_RESET\' AND used_at IS NULL')->execute(['id' => $row['user_id']]);
                    $changed = $db->prepare('UPDATE utilisateurs SET mot_de_passe_hash=:hash WHERE id=:id AND actif=1');
                    $changed->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $row['user_id']]);
                    if ($changed->rowCount() !== 1) {
                        $db->rollBack();
                        $errors[] = 'Ce compte ne peut plus modifier son mot de passe. Contactez un administrateur.';
                        self::render('reset_password', ['token' => '', 'csrfToken' => Auth::csrfToken(), 'errors' => $errors, 'done' => false]);
                        return;
                    }
                    $db->commit();
                    (new AuditLog($db))->record((int) $row['user_id'], 'PASSWORD_RESET', 'utilisateur', (int) $row['user_id']);
                    self::render('reset_password', ['token' => '', 'csrfToken' => Auth::csrfToken(), 'errors' => [], 'done' => true]);
                    return;
                }
            } catch (\Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
        }
        self::render('reset_password', ['token' => $token, 'csrfToken' => Auth::csrfToken(), 'errors' => $errors, 'done' => false]);
    }

    public static function verification(): void
    {
        if (!Auth::requireRoles(['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], false)) return;
        $user = Auth::user();
        $q = Flight::db()->prepare('SELECT email,email_verified_at,pending_email FROM utilisateurs WHERE id=:id');
        $q->execute(['id' => $user['id']]);
        $account = $q->fetch();
        $message = !empty($account['email_verified_at']) ? 'Votre adresse e-mail est vérifiée.' : 'Votre adresse e-mail n’est pas encore vérifiée.';
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        self::render('verify_email', ['account' => $account, 'message' => $message, 'flash' => $flash, 'csrfToken' => Auth::csrfToken(), 'errors' => [], 'token' => '']);
    }

    public static function resendVerification(): void
    {
        if (!Auth::requireRoles(['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], false) || !self::csrf()) return;
        $user = Auth::user(); $db = Flight::db();
        $q = $db->prepare('SELECT email,pending_email,email_verified_at FROM utilisateurs WHERE id=:id'); $q->execute(['id' => $user['id']]); $account = $q->fetch();
        if (empty($account['email_verified_at'])) {
            $email = $account['pending_email'] ?: $account['email'];
            $tokens = new SecurityToken($db);
            if (!$tokens->requestLimitReached('EMAIL_VERIFICATION', $email)) {
                $token = $tokens->issue((int) $user['id'], 'EMAIL_VERIFICATION', $email);
                SecurityMailer::send('EMAIL_VERIFICATION', $email, $token, '/verifier-email/confirmer');
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le lien de vérification a été ajouté à la boîte d’envoi locale.'];
            } else $_SESSION['flash'] = ['type' => 'error', 'message' => 'Trop de demandes. Réessayez après une heure.'];
        } else $_SESSION['flash'] = ['type' => 'success', 'message' => 'Votre adresse e-mail est déjà vérifiée.'];
        Flight::redirect('/verifier-email');
    }

    public static function confirmVerification(): void
    {
        if (!Auth::requireRoles(['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], false)) return;
        if (!self::csrf()) return;
        $token = (string) (Flight::request()->data->token ?? '');
        $tokens = new SecurityToken(Flight::db());
        $row = $tokens->consume($token, 'EMAIL_VERIFICATION', (int) Auth::user()['id']);
        if ($row) {
            $email = $row['email_to_verify'];
            $q = Flight::db()->prepare('UPDATE utilisateurs SET email=COALESCE(pending_email,:email),pending_email=NULL,email_verified_at=datetime(\'now\') WHERE id=:id');
            $q->execute(['email' => $email, 'id' => $row['user_id']]);
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['email_verified_at'] = date('Y-m-d H:i:s');
            (new AuditLog(Flight::db()))->record((int) $row['user_id'], 'EMAIL_VERIFIED', 'utilisateur', (int) $row['user_id']);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Adresse e-mail vérifiée.'];
        } else $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ce lien est invalide, expiré ou associé à un autre compte.'];
        Flight::redirect('/profil');
    }

    public static function confirmationForm(): void
    {
        if (!Auth::requireRoles(['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], false)) return;
        $token = (string) (Flight::request()->query->token ?? '');
        self::render('verify_email', ['account' => ['email' => '', 'pending_email' => null, 'email_verified_at' => null], 'message' => 'Confirmez l’adresse e-mail avec le bouton ci-dessous.', 'flash' => null, 'csrfToken' => Auth::csrfToken(), 'errors' => [], 'token' => $token]);
    }

    public static function audit(): void
    {
        if (!Auth::requireRoles(['ADMINISTRATEUR'])) return;
        $query = Flight::request()->query;
        $filters = ['action' => trim((string) ($query->action ?? '')), 'user' => trim((string) ($query->user ?? '')), 'from' => (string) ($query->from ?? ''), 'to' => (string) ($query->to ?? '')];
        foreach (['from', 'to'] as $dateKey) if ($filters[$dateKey] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters[$dateKey])) $filters[$dateKey] = '';
        $model = new AuditLog(Flight::db());
        $perPage = 25;
        $total = $model->count(...array_values($filters));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = filter_var($query->page ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $page = min($page, $pages);
        self::render('audit_logs', ['entries' => $model->latest($perPage, ($page - 1) * $perPage, ...array_values($filters)), 'filters' => $filters, 'page' => $page, 'pages' => $pages, 'csrfToken' => Auth::csrfToken()]);
    }

    private static function csrf(): bool
    {
        if (!Auth::verifyCsrf(Flight::request()->data->csrf_token ?? null)) { Flight::halt(400, 'Formulaire expiré. Rechargez la page et réessayez.'); return false; }
        return true;
    }

    private static function render(string $view, array $data): void
    {
        Flight::render($view, $data, 'body_content');
        Flight::render('layout', ['title' => 'Sécurité du compte - Taxi-Brousse Manager']);
    }
}
