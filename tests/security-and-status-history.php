<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Reservation;
use App\Models\SecurityToken;
use App\Controllers\AuthController;
use App\Controllers\ReservationController;
use App\Controllers\SecurityController;
use App\Core\Auth;

$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec((string) file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec((string) file_get_contents(__DIR__ . '/../database/seed.sql'));

$checks = 0;
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException('ÉCHEC : ' . $message);
    }

    $checks++;
    fwrite(STDOUT, "OK : {$message}\n");
};

$createAccount = static function (string $role, string $email) use ($db): int {
    $roleQuery = $db->prepare('SELECT id FROM roles WHERE nom = :role');
    $roleQuery->execute(['role' => $role]);
    $roleId = $roleQuery->fetchColumn();
    if ($roleId === false) {
        throw new RuntimeException('Rôle manquant : ' . $role);
    }

    $insert = $db->prepare(
        'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, role_id, email_verified_at)
         VALUES (:nom, :prenom, :email, :password_hash, :role_id, datetime(\'now\'))'
    );
    $insert->execute([
        'nom' => 'Test',
        'prenom' => $role,
        'email' => $email,
        'password_hash' => password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT),
        'role_id' => $roleId,
    ]);

    return (int) $db->lastInsertId();
};

$demoUserId = (int) $db->query(
    "SELECT id FROM utilisateurs WHERE email = 'demo.utilisateur@example.test'"
)->fetchColumn();
$voyageurId = (int) $db->query(
    "SELECT id FROM voyageurs WHERE email = 'marie.demo@example.test'"
)->fetchColumn();
$departId = (int) $db->query(
    "SELECT id FROM departs WHERE date_heure_depart = '2027-01-15T07:00:00'"
)->fetchColumn();
$managerId = $createAccount('GESTIONNAIRE', 'manager-test@example.test');

$reservations = new Reservation($db);
$created = $reservations->createIfSeatsAvailable($voyageurId, $departId, $demoUserId, 2, 30000);
$reservationId = $created['reservation_id'];
$check($created['status'] === 'created' && $reservationId !== null, 'création de réservation de test');

$check(
    $reservations->transitionStatus($reservationId, 'CONFIRMEE', $managerId),
    'transition EN_ATTENTE vers CONFIRMEE acceptée'
);
$check(
    !$reservations->transitionStatus($reservationId, 'EN_ATTENTE', $managerId),
    'transition de retour vers EN_ATTENTE refusée'
);
$check(
    $reservations->cancel($reservationId, $managerId, false) === 'forbidden',
    'annulation par un compte non propriétaire refusée'
);

$history = $reservations->statusHistory($reservationId);
$check(
    count($history) === 1
        && $history[0]['old_status'] === 'EN_ATTENTE'
        && $history[0]['new_status'] === 'CONFIRMEE'
        && (int) $history[0]['actor_user_id'] === $managerId
        && $history[0]['actor_email'] === 'manager-test@example.test',
    'historique de confirmation avec acteur enregistré'
);

$check(
    $reservations->cancel($reservationId, $demoUserId, false) === 'cancelled',
    'annulation par le propriétaire acceptée'
);
$history = $reservations->statusHistory($reservationId);
$check(
    count($history) === 2
        && $history[0]['new_status'] === 'CONFIRMEE'
        && $history[1]['old_status'] === 'CONFIRMEE'
        && $history[1]['new_status'] === 'ANNULEE'
        && (int) $history[1]['actor_user_id'] === $demoUserId,
    'historique ordonné chronologiquement et annulation enregistrée'
);
$check(
    !$reservations->transitionStatus($reservationId, 'CONFIRMEE', $managerId)
        && count($reservations->statusHistory($reservationId)) === 2,
    'transition après annulation refusée sans nouvel événement'
);

$atomic = $reservations->createIfSeatsAvailable($voyageurId, $departId, $demoUserId, 1, 15000);
$atomicId = $atomic['reservation_id'];
$db->exec(
    "CREATE TRIGGER fail_status_history BEFORE INSERT ON reservation_status_history
     BEGIN SELECT RAISE(ABORT, 'test transaction rollback'); END"
);
$historyInsertFailed = false;
try {
    $reservations->transitionStatus($atomicId, 'CONFIRMEE', $managerId);
} catch (PDOException) {
    $historyInsertFailed = true;
}
$db->exec('DROP TRIGGER fail_status_history');
$check(
    $historyInsertFailed
        && $reservations->findWithDetails($atomicId)['statut'] === 'EN_ATTENTE'
        && $reservations->statusHistory($atomicId) === [],
    'échec d’écriture de l’historique annule aussi le changement de statut'
);

$tokens = new SecurityToken($db);
$expiredToken = $tokens->issue($demoUserId, 'PASSWORD_RESET');
$db->prepare(
    'UPDATE account_security_tokens SET expires_at = datetime(\'now\', \'-1 minute\')
     WHERE token_hash = :hash'
)->execute(['hash' => hash('sha256', $expiredToken)]);
$check(
    $tokens->consume($expiredToken, 'PASSWORD_RESET') === false,
    'jeton de réinitialisation expiré refusé'
);

$singleUseToken = $tokens->issue($demoUserId, 'PASSWORD_RESET');
$check(
    $tokens->consume($singleUseToken, 'PASSWORD_RESET') !== false
        && $tokens->consume($singleUseToken, 'PASSWORD_RESET') === false,
    'jeton de réinitialisation refusé après son premier usage'
);

$limitSubject = 'limit-' . bin2hex(random_bytes(8)) . '@example.test';
$check(
    !$tokens->requestLimitReached('PASSWORD_RESET', $limitSubject)
        && !$tokens->requestLimitReached('PASSWORD_RESET', $limitSubject)
        && !$tokens->requestLimitReached('PASSWORD_RESET', $limitSubject)
        && $tokens->requestLimitReached('PASSWORD_RESET', $limitSubject),
    'limite de trois demandes par heure appliquée'
);

// Tests de contrôleurs sur la base mémoire : aucune base locale n'est utilisée.
$outbox = tempnam(sys_get_temp_dir(), 'taxi-outbox-');
if ($outbox === false) {
    throw new RuntimeException('Impossible de créer le fichier temporaire de test.');
}
unlink($outbox);
putenv('TAXIBROUSSE_MAIL_LOG_PATH=' . $outbox);
putenv('APP_BASE_URL=http://localhost:8000');

$request = (object) [
    'data' => (object) ['csrf_token' => 'security-test-csrf', 'email' => ''],
    'query' => (object) [],
];
$rendered = [];
$haltStatus = null;
$resetMessage = null;
$redirectUrl = null;
Flight::map('db', static fn () => $db);
Flight::map('request', static fn () => $request);
Flight::map('render', static function (string $view, ?array $data = null, ?string $key = null) use (&$rendered, &$resetMessage): void {
    $rendered[] = ['view' => $view, 'data' => $data];
    if ($view === 'forgot_password') {
        $resetMessage = $data['message'] ?? null;
    }
});
Flight::map('halt', static function (int $status, string $message = '') use (&$haltStatus): void {
    $haltStatus = $status;
});
Flight::map('redirect', static function (string $url) use (&$redirectUrl): void {
    $redirectUrl = $url;
});

$_SESSION = ['csrf_token' => 'security-test-csrf'];
$request->data->email = 'demo.utilisateur@example.test';
SecurityController::requestReset();
$knownMessage = $resetMessage;
$knownMailCount = is_file($outbox) ? count(file($outbox, FILE_IGNORE_NEW_LINES)) : 0;

$request->data->email = 'adresse.inconnue@example.test';
SecurityController::requestReset();
$unknownMessage = $resetMessage;
$unknownMailCount = count(file($outbox, FILE_IGNORE_NEW_LINES));
$check(
    $knownMessage === $unknownMessage && $knownMailCount === 1 && $unknownMailCount === 1,
    'même message pour une adresse connue ou inconnue sans divulguer le compte'
);
unlink($outbox);

$expiredControllerToken = $tokens->issue($demoUserId, 'PASSWORD_RESET');
$db->prepare(
    'UPDATE account_security_tokens SET expires_at = datetime(\'now\', \'-1 minute\')
     WHERE token_hash = :hash'
)->execute(['hash' => hash('sha256', $expiredControllerToken)]);
$request->data = (object) [
    'csrf_token' => 'security-test-csrf',
    'token' => $expiredControllerToken,
    'password' => 'NewSecurePassword2026!',
    'password_confirmation' => 'NewSecurePassword2026!',
];
$rendered = [];
SecurityController::resetPassword();
$resetForm = array_values(array_filter($rendered, static fn (array $item): bool => $item['view'] === 'reset_password'))[0] ?? null;
$check(
    $resetForm !== null
        && in_array('Ce lien est invalide ou expiré. Faites une nouvelle demande.', $resetForm['data']['errors'], true),
    'lien de réinitialisation expiré refusé avec un message clair'
);

$resetToken = $tokens->issue($demoUserId, 'PASSWORD_RESET');
$request->data = (object) [
    'csrf_token' => 'security-test-csrf',
    'token' => $resetToken,
    'password' => 'UpdatedSecurePassword2026!',
    'password_confirmation' => 'UpdatedSecurePassword2026!',
];
$rendered = [];
SecurityController::resetPassword();
$resetSuccess = array_values(array_filter($rendered, static fn (array $item): bool => $item['view'] === 'reset_password'))[0] ?? null;
$passwordQuery = $db->prepare('SELECT mot_de_passe_hash FROM utilisateurs WHERE id = :id');
$passwordQuery->execute(['id' => $demoUserId]);
$check(
    $resetSuccess !== null
        && $resetSuccess['data']['done'] === true
        && password_verify('UpdatedSecurePassword2026!', $passwordQuery->fetchColumn()),
    'réinitialisation complète du mot de passe réussie'
);

$oldEmail = 'demo.utilisateur@example.test';
$newEmail = 'verified-new-address@example.test';
$db->prepare('UPDATE utilisateurs SET pending_email = :email, email_verified_at = NULL WHERE id = :id')
    ->execute(['email' => $newEmail, 'id' => $demoUserId]);
$verificationToken = $tokens->issue($demoUserId, 'EMAIL_VERIFICATION', $newEmail);
$_SESSION['user'] = ['id' => $demoUserId];
$redirectUrl = null;
$check(
    !Auth::requireRoles(['UTILISATEUR']) && $redirectUrl === '/verifier-email',
    'accès privé bloqué avant la vérification de la nouvelle adresse'
);
$request->data = (object) ['csrf_token' => 'security-test-csrf', 'token' => $verificationToken];
$redirectUrl = null;
SecurityController::confirmVerification();
$accountQuery = $db->prepare('SELECT email, pending_email, email_verified_at FROM utilisateurs WHERE id = :id');
$accountQuery->execute(['id' => $demoUserId]);
$verifiedAccount = $accountQuery->fetch();
$check(
    $redirectUrl === '/profil'
        && $verifiedAccount['email'] === $newEmail
        && $verifiedAccount['pending_email'] === null
        && $verifiedAccount['email_verified_at'] !== null,
    'nouvelle adresse confirmée avant le remplacement de l’ancienne'
);
$db->prepare('UPDATE utilisateurs SET email = :email WHERE id = :id')
    ->execute(['email' => $oldEmail, 'id' => $demoUserId]);

$_SESSION['user'] = ['id' => $demoUserId];
$rendered = [];
$haltStatus = null;
SecurityController::audit();
$check($haltStatus === 403 && $rendered === [], 'accès au journal refusé à un utilisateur non administrateur');

$adminId = $createAccount('ADMINISTRATEUR', 'admin-test@example.test');
$_SESSION['user'] = ['id' => $adminId];
$rendered = [];
$haltStatus = null;
SecurityController::audit();
$check($haltStatus === null && $rendered !== [], 'accès au journal autorisé à un administrateur');

$_SESSION['user'] = ['id' => $demoUserId];
$request->data = (object) [
    'csrf_token' => 'security-test-csrf',
    'email' => $oldEmail,
    'password' => 'mot-de-passe-incorrect',
];
$rendered = [];
AuthController::login();
$failedLogin = $db->query("SELECT actor_user_id, details FROM audit_logs WHERE action = 'LOGIN_FAILED' ORDER BY id DESC LIMIT 1")->fetch();
$check(
    $failedLogin !== false && $failedLogin['actor_user_id'] === null && $failedLogin['details'] === null,
    'échec de connexion journalisé sans adresse ni mot de passe'
);

$_SESSION['user'] = ['id' => $adminId];
$rendered = [];
SecurityController::audit();
$auditView = array_values(array_filter($rendered, static fn (array $item): bool => $item['view'] === 'audit_logs'))[0] ?? null;
$check(
    $auditView !== null
        && count(array_filter($auditView['data']['entries'], static fn (array $entry): bool => $entry['action'] === 'LOGIN_FAILED')) > 0,
    'échec de connexion visible dans le journal administrateur'
);

$_SESSION['user'] = ['id' => $demoUserId];
$haltStatus = null;
ReservationController::changeStatus((string) $reservationId);
$check($haltStatus === 403, 'changement de statut refusé à un utilisateur simple');

putenv('TAXIBROUSSE_MAIL_LOG_PATH');
putenv('APP_BASE_URL');

fwrite(STDOUT, "{$checks} vérifications réussies.\n");
