<?php

declare(strict_types=1);

$databasePath = getenv('TAXIBROUSSE_DB_PATH') ?: __DIR__ . '/../database/taxibrousse_manager.db';
if (!is_file($databasePath)) {
    fwrite(STDERR, "Base SQLite introuvable.\n");
    exit(1);
}

$db = new PDO('sqlite:' . $databasePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS reservation_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    old_status TEXT NOT NULL CHECK (old_status IN ('EN_ATTENTE', 'CONFIRMEE', 'ANNULEE')),
    new_status TEXT NOT NULL CHECK (new_status IN ('EN_ATTENTE', 'CONFIRMEE', 'ANNULEE')),
    actor_user_id INTEGER,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    CHECK (old_status <> new_status),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (actor_user_id) REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_reservation_status_history_reservation
    ON reservation_status_history(reservation_id, created_at, id);
SQL);

fwrite(STDOUT, "Migration de l’historique des statuts appliquée à {$databasePath}.\n");
