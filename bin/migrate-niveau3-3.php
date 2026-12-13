<?php

declare(strict_types=1);

$databasePath = getenv('TAXIBROUSSE_DB_PATH') ?: __DIR__ . '/../database/taxibrousse_manager.db';
if (!is_file($databasePath)) {
    fwrite(STDERR, "Base SQLite introuvable : {$databasePath}\n");
    exit(1);
}

$db = new PDO('sqlite:' . $databasePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS idempotency_requests (
    key_hash TEXT PRIMARY KEY,
    user_id INTEGER NOT NULL,
    action TEXT NOT NULL,
    payload_hash TEXT NOT NULL,
    resource_id INTEGER NOT NULL CHECK (resource_id > 0),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_idempotency_requests_created
    ON idempotency_requests(created_at);
SQL);

fwrite(STDOUT, "Migration niveau 3-3 appliquée à {$databasePath}.\n");
