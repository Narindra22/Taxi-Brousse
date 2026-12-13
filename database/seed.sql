-- Données de démonstration uniquement. Ne pas utiliser ces identifiants en production.
PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

INSERT OR IGNORE INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, role_id, email_verified_at)
SELECT 'Demo', 'Utilisateur', 'demo.utilisateur@example.test',
       '$2y$10$SanUox9ZPf3Et70ps4/lnujsFjTAgE7CR.DWEnl77.LZVQlh.ob96', id, datetime('now')
FROM roles WHERE nom = 'UTILISATEUR';

INSERT OR IGNORE INTO vehicules (immatriculation, marque, modele, capacite, statut)
VALUES ('DEMO-001', 'Toyota', 'Hiace', 15, 'DISPONIBLE');

INSERT INTO trajets (ville_depart, ville_arrivee, distance_km, duree_estimee_minutes, tarif, actif)
SELECT 'Antananarivo', 'Antsirabe', 170, 240, 15000, 1
WHERE NOT EXISTS (
    SELECT 1 FROM trajets WHERE ville_depart = 'Antananarivo' AND ville_arrivee = 'Antsirabe'
);

INSERT INTO voyageurs (nom, prenom, telephone, email)
SELECT 'Rabe', 'Marie', '0340000000', 'marie.demo@example.test'
WHERE NOT EXISTS (SELECT 1 FROM voyageurs WHERE email = 'marie.demo@example.test');

INSERT INTO departs (trajet_id, vehicule_id, date_heure_depart, statut)
SELECT t.id, v.id, '2027-01-15T07:00:00', 'PROGRAMME'
FROM trajets t CROSS JOIN vehicules v
WHERE t.ville_depart = 'Antananarivo'
  AND t.ville_arrivee = 'Antsirabe'
  AND v.immatriculation = 'DEMO-001'
  AND NOT EXISTS (
      SELECT 1 FROM departs d
      WHERE d.trajet_id = t.id AND d.vehicule_id = v.id
        AND d.date_heure_depart = '2027-01-15T07:00:00'
  );

INSERT INTO reservations (voyageur_id, depart_id, utilisateur_id, nombre_places, montant_total, statut)
SELECT vo.id, d.id, u.id, 1, 15000, 'CONFIRMEE'
FROM voyageurs vo
CROSS JOIN departs d
CROSS JOIN utilisateurs u
WHERE vo.email = 'marie.demo@example.test'
  AND d.date_heure_depart = '2027-01-15T07:00:00'
  AND u.email = 'demo.utilisateur@example.test'
  AND NOT EXISTS (
      SELECT 1 FROM reservations r
      WHERE r.voyageur_id = vo.id AND r.depart_id = d.id AND r.utilisateur_id = u.id
  );

-- Cette réservation est une donnée initiale; aucune transition antérieure n'est inventée.
COMMIT;

-- Compte de démonstration : demo.utilisateur@example.test / TaxiDemo2026!
