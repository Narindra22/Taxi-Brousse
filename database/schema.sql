-- =========================================================
-- TAXIBROUSSE MANAGER
-- Création de la base de données SQLite
-- =========================================================

PRAGMA foreign_keys = ON;

-- 1. Rôles
CREATE TABLE IF NOT EXISTS roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT
);

-- 2. Utilisateurs de la partie privée
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe_hash TEXT NOT NULL,
    role_id INTEGER NOT NULL,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    email_verified_at TEXT,
    pending_email TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (role_id) REFERENCES roles(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 3. Voyageurs
CREATE TABLE IF NOT EXISTS voyageurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    telephone TEXT NOT NULL,
    email TEXT,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);

-- 4. Véhicules
CREATE TABLE IF NOT EXISTS vehicules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    immatriculation TEXT NOT NULL UNIQUE,
    marque TEXT,
    modele TEXT,
    capacite INTEGER NOT NULL CHECK (capacite > 0),
    statut TEXT NOT NULL DEFAULT 'DISPONIBLE'
        CHECK (statut IN ('DISPONIBLE', 'EN_MAINTENANCE', 'INACTIF')),
    statut_avant_inactivation TEXT
        CHECK (statut_avant_inactivation IS NULL OR statut_avant_inactivation IN ('DISPONIBLE', 'EN_MAINTENANCE'))
);

-- 5. Trajets
CREATE TABLE IF NOT EXISTS trajets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ville_depart TEXT NOT NULL,
    ville_arrivee TEXT NOT NULL,
    distance_km REAL CHECK (distance_km IS NULL OR distance_km >= 0),
    duree_estimee_minutes INTEGER
        CHECK (duree_estimee_minutes IS NULL OR duree_estimee_minutes > 0),
    tarif INTEGER NOT NULL CHECK (tarif >= 0),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    CHECK (ville_depart <> ville_arrivee)
);

-- 6. Départs
CREATE TABLE IF NOT EXISTS departs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    trajet_id INTEGER NOT NULL,
    vehicule_id INTEGER NOT NULL,
    date_heure_depart TEXT NOT NULL,
    statut TEXT NOT NULL DEFAULT 'PROGRAMME'
        CHECK (statut IN ('PROGRAMME', 'ANNULE', 'TERMINE')),
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (trajet_id) REFERENCES trajets(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (vehicule_id) REFERENCES vehicules(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 7. Réservations
CREATE TABLE IF NOT EXISTS reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    voyageur_id INTEGER NOT NULL,
    depart_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    nombre_places INTEGER NOT NULL DEFAULT 1 CHECK (nombre_places > 0),
    montant_total INTEGER NOT NULL CHECK (montant_total >= 0),
    statut TEXT NOT NULL DEFAULT 'EN_ATTENTE'
        CHECK (statut IN ('EN_ATTENTE', 'CONFIRMEE', 'ANNULEE')),
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (voyageur_id) REFERENCES voyageurs(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (depart_id) REFERENCES departs(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- Index utiles pour les recherches fréquentes
CREATE INDEX IF NOT EXISTS idx_utilisateurs_role
    ON utilisateurs(role_id);

CREATE INDEX IF NOT EXISTS idx_reservations_voyageur
    ON reservations(voyageur_id);

CREATE INDEX IF NOT EXISTS idx_reservations_depart
    ON reservations(depart_id);

CREATE INDEX IF NOT EXISTS idx_reservations_utilisateur
    ON reservations(utilisateur_id);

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

CREATE TABLE IF NOT EXISTS account_security_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    purpose TEXT NOT NULL CHECK (purpose IN ('PASSWORD_RESET', 'EMAIL_VERIFICATION')),
    token_hash TEXT NOT NULL UNIQUE,
    email_to_verify TEXT,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_security_tokens_user_purpose
    ON account_security_tokens(user_id, purpose, expires_at);

CREATE TABLE IF NOT EXISTS security_request_limits (
    purpose TEXT NOT NULL,
    subject_hash TEXT NOT NULL,
    window_started_at TEXT NOT NULL,
    request_count INTEGER NOT NULL DEFAULT 1,
    PRIMARY KEY (purpose, subject_hash)
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_user_id INTEGER,
    action TEXT NOT NULL,
    target_type TEXT,
    target_id INTEGER,
    details TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (actor_user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_audit_logs_created ON audit_logs(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_audit_logs_actor ON audit_logs(actor_user_id, created_at DESC);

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

CREATE TABLE IF NOT EXISTS user_preferences (
    user_id INTEGER PRIMARY KEY,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'mg')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_departs_trajet_date
    ON departs(trajet_id, date_heure_depart);

CREATE INDEX IF NOT EXISTS idx_departs_vehicule_date
    ON departs(vehicule_id, date_heure_depart);

-- Rôles initiaux
INSERT OR IGNORE INTO roles (nom, description) VALUES
    ('UTILISATEUR', 'Gère les voyageurs et les réservations selon ses droits.'),
    ('GESTIONNAIRE', 'Gère les véhicules, trajets, départs et réservations.'),
    ('ADMINISTRATEUR', 'Gère les comptes utilisateurs et les rôles.');

-- Fin du script
