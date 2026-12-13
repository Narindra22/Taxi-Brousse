<?php

declare(strict_types=1);

$databasePath = getenv('TAXIBROUSSE_DB_PATH') ?: __DIR__ . '/../database/taxibrousse_manager.db';
if (!is_file($databasePath)) {
    fwrite(STDERR, "Base SQLite introuvable : {$databasePath}\n");
    exit(1);
}

$db = new PDO('sqlite:' . $databasePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys = ON');
$vehicleColumns = array_column($db->query('PRAGMA table_info(vehicules)')->fetchAll(PDO::FETCH_ASSOC), 'name');
if (!in_array('statut_avant_inactivation', $vehicleColumns, true)) {
    $db->exec("ALTER TABLE vehicules ADD COLUMN statut_avant_inactivation TEXT CHECK (statut_avant_inactivation IS NULL OR statut_avant_inactivation IN ('DISPONIBLE', 'EN_MAINTENANCE'))");
}
$db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS user_preferences (
    user_id INTEGER PRIMARY KEY,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'mg')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON UPDATE CASCADE ON DELETE CASCADE
)
SQL);

fwrite(STDOUT, "Migration niveau 3-2 appliquée à {$databasePath}.\n");
