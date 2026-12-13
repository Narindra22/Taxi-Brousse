<?php

declare(strict_types=1);

$databasePath = getenv('TAXIBROUSSE_DB_PATH') ?: __DIR__ . '/../database/taxibrousse_manager.db';
if (!is_file($databasePath)) {
    fwrite(STDERR, "Base SQLite introuvable : créez-la d'abord avec database/schema.sql.\n");
    exit(1);
}

$db = new PDO('sqlite:' . $databasePath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$columns = $db->query('PRAGMA table_info(voyageurs)')->fetchAll();

if (!in_array('actif', array_column($columns, 'name'), true)) {
    $db->exec('ALTER TABLE voyageurs ADD COLUMN actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))');
    fwrite(STDOUT, "Migration appliquée : les voyageurs existants sont actifs.\n");
    exit(0);
}

fwrite(STDOUT, "Aucune migration nécessaire : la colonne voyageurs.actif existe déjà.\n");
