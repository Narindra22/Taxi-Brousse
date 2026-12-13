<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$databasePath = getenv('TAXIBROUSSE_DB_PATH') ?: __DIR__ . '/../database/taxibrousse_manager.db';
if (!is_file($databasePath)) {
    fwrite(STDERR, "Base SQLite introuvable : créez-la d'abord avec database/schema.sql.\n");
    exit(1);
}

$db = new PDO('sqlite:' . $databasePath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$nom = trim((string) readline('Nom : '));
$prenom = trim((string) readline('Prénom : '));
$email = trim((string) readline('E-mail : '));
if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Nom, prénom ou adresse e-mail invalide.\n");
    exit(1);
}

$hiddenInput = function (string $prompt): string {
    fwrite(STDOUT, $prompt);
    $canHide = DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec');
    if ($canHide) {
        shell_exec('stty -echo 2>/dev/null');
    }
    try {
        $value = trim((string) fgets(STDIN));
    } finally {
        if ($canHide) {
            shell_exec('stty echo 2>/dev/null');
            fwrite(STDOUT, PHP_EOL);
        }
    }

    return $value;
};

$password = $hiddenInput('Mot de passe (12 caractères minimum) : ');
$confirmation = $hiddenInput('Confirmer le mot de passe : ');
if (strlen($password) < 12 || !hash_equals($password, $confirmation)) {
    fwrite(STDERR, "Mot de passe trop court ou confirmation différente.\n");
    exit(1);
}

$roleId = $db->query("SELECT id FROM roles WHERE nom = 'ADMINISTRATEUR'")->fetchColumn();
if ($roleId === false) {
    fwrite(STDERR, "Rôle ADMINISTRATEUR absent. Créez la base depuis database/schema.sql.\n");
    exit(1);
}

$statement = $db->prepare(
    'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, role_id)
     VALUES (:nom, :prenom, :email, :hash, :role_id)'
);
try {
    $statement->execute([
        'nom' => $nom,
        'prenom' => $prenom,
        'email' => $email,
        'hash' => password_hash($password, PASSWORD_DEFAULT),
        'role_id' => $roleId,
    ]);
    $userId = (int) $db->lastInsertId();
    $token = (new \App\Models\SecurityToken($db))->issue($userId, 'EMAIL_VERIFICATION', $email);
    \App\Core\SecurityMailer::send('EMAIL_VERIFICATION', $email, $token, '/verifier-email/confirmer');
    fwrite(STDOUT, "Compte administrateur créé. Connectez-vous puis consultez storage/outbox.log pour le lien de vérification local.\n");
} catch (PDOException $exception) {
    if (str_contains($exception->getMessage(), 'UNIQUE constraint failed')) {
        fwrite(STDERR, "Cette adresse e-mail est déjà utilisée.\n");
        exit(1);
    }
    throw $exception;
}
