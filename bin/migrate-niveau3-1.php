<?php

declare(strict_types=1);

$databasePath = getenv('TAXIBROUSSE_DB_PATH') ?: __DIR__ . '/../database/taxibrousse_manager.db';
if (!is_file($databasePath)) { fwrite(STDERR, "Base SQLite introuvable.\n"); exit(1); }
$db = new PDO('sqlite:' . $databasePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys = ON');
$columns = array_column($db->query('PRAGMA table_info(utilisateurs)')->fetchAll(PDO::FETCH_ASSOC), 'name');
if (!in_array('email_verified_at', $columns, true)) $db->exec('ALTER TABLE utilisateurs ADD COLUMN email_verified_at TEXT');
if (!in_array('pending_email', $columns, true)) $db->exec('ALTER TABLE utilisateurs ADD COLUMN pending_email TEXT');
// Les comptes déjà créés restent utilisables après migration; seuls les nouveaux comptes attendent une confirmation.
$db->exec("UPDATE utilisateurs SET email_verified_at = datetime('now') WHERE email_verified_at IS NULL AND pending_email IS NULL");
$db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS account_security_tokens (
 id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL,
 purpose TEXT NOT NULL CHECK (purpose IN ('PASSWORD_RESET','EMAIL_VERIFICATION')),
 token_hash TEXT NOT NULL UNIQUE, email_to_verify TEXT, expires_at TEXT NOT NULL,
 used_at TEXT, created_at TEXT NOT NULL DEFAULT (datetime('now')),
 FOREIGN KEY(user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_security_tokens_user_purpose ON account_security_tokens(user_id,purpose,expires_at);
CREATE TABLE IF NOT EXISTS security_request_limits (
 purpose TEXT NOT NULL, subject_hash TEXT NOT NULL, window_started_at TEXT NOT NULL,
 request_count INTEGER NOT NULL DEFAULT 1, PRIMARY KEY(purpose,subject_hash)
);
CREATE TABLE IF NOT EXISTS audit_logs (
 id INTEGER PRIMARY KEY AUTOINCREMENT, actor_user_id INTEGER, action TEXT NOT NULL,
 target_type TEXT, target_id INTEGER, details TEXT, created_at TEXT NOT NULL DEFAULT (datetime('now')),
 FOREIGN KEY(actor_user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_audit_logs_created ON audit_logs(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_audit_logs_actor ON audit_logs(actor_user_id,created_at DESC);
SQL);
fwrite(STDOUT, "Migration niveau 3-1 appliquée à {$databasePath}.\n");
