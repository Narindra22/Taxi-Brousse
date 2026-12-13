<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Idempotency;
use App\Models\Reservation;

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

$userId = (int) $db->query(
    "SELECT id FROM utilisateurs WHERE email = 'demo.utilisateur@example.test'"
)->fetchColumn();
$key = Idempotency::newKey();
$payloadHash = Idempotency::fingerprint(['nom' => 'Test']);
$createCalls = 0;
$create = static function () use (&$createCalls): int {
    $createCalls++;
    return 42;
};

$first = Idempotency::execute($db, $userId, 'test.create', $key, $payloadHash, $create);
$retry = Idempotency::execute($db, $userId, 'test.create', $key, $payloadHash, $create);
$check(
    $first['status'] === 'created'
        && $retry['status'] === 'duplicate'
        && $first['resource_id'] === $retry['resource_id']
        && $createCalls === 1,
    'réessai identique ne réexécute pas la création'
);

$changedPayload = Idempotency::execute(
    $db,
    $userId,
    'test.create',
    $key,
    Idempotency::fingerprint(['nom' => 'Autre']),
    $create
);
$check(
    $changedPayload['status'] === 'conflict' && $createCalls === 1,
    'même clé avec des données différentes refusée sans nouvelle création'
);

$voyageurId = (int) $db->query(
    "SELECT id FROM voyageurs WHERE email = 'marie.demo@example.test'"
)->fetchColumn();
$departId = (int) $db->query(
    "SELECT id FROM departs WHERE date_heure_depart = '2027-01-15T07:00:00'"
)->fetchColumn();
$reservations = new Reservation($db);
$submissionKey = Idempotency::newKey();
$before = (int) $db->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
$firstReservation = $reservations->createIfSeatsAvailable(
    $voyageurId,
    $departId,
    $userId,
    1,
    15000,
    $submissionKey
);
$db->prepare("UPDATE departs SET statut = 'ANNULE' WHERE id = :id")->execute(['id' => $departId]);
$reservationReplay = $reservations->replaySubmission(
    $voyageurId,
    $departId,
    $userId,
    1,
    $submissionKey
);
$reservationRetry = $reservations->createIfSeatsAvailable(
    $voyageurId,
    $departId,
    $userId,
    1,
    15000,
    $submissionKey
);
$after = (int) $db->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
$check(
    $firstReservation['status'] === 'created'
        && $reservationReplay['status'] === 'duplicate'
        && $reservationRetry['status'] === 'duplicate'
        && $firstReservation['reservation_id'] === $reservationRetry['reservation_id']
        && $after === $before + 1,
    'réessai après annulation du départ retrouve la même réservation sans réserver à nouveau'
);

$reservationConflict = $reservations->createIfSeatsAvailable(
    $voyageurId,
    $departId,
    $userId,
    2,
    30000,
    $submissionKey
);
$check(
    $reservationConflict['status'] === 'idempotency_conflict'
        && (int) $db->query('SELECT COUNT(*) FROM reservations')->fetchColumn() === $after,
    'réessai de réservation avec contenu modifié refusé sans nouvelle réservation'
);

fwrite(STDOUT, "{$checks} vérifications de soumission résiliente réussies.\n");
