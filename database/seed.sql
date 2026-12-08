PRAGMA foreign_keys = ON;

-- Ajouter un véhicule fictif
INSERT INTO vehicules (
    immatriculation, marque, modele, capacite, statut
) VALUES (
    '1234 TAA', 'Toyota', 'Hiace', 15, 'DISPONIBLE'
);

-- Ajouter un trajet fictif
INSERT INTO trajets (
    ville_depart, ville_arrivee, distance_km,
    duree_estimee_minutes, tarif, actif
) VALUES (
    'Antananarivo', 'Antsirabe', 170, 240, 15000, 1
);

-- Ajouter un compte de test.
-- IMPORTANT : remplacer la valeur illustrative du hash par un vrai hash
-- généré par l'application avec un algorithme adapté (ex. Argon2id ou bcrypt).
INSERT INTO utilisateurs (
    nom, prenom, email, mot_de_passe_hash, role_id
) VALUES (
    'Rakoto', 'Jean', 'jean.test@example.com',
    'HASH_A_REMPLACER',
    (SELECT id FROM roles WHERE nom = 'UTILISATEUR')
);

-- Ajouter un voyageur fictif
INSERT INTO voyageurs (nom, prenom, telephone, email)
VALUES ('Rabe', 'Marie', '0340000000', 'marie.test@example.com');

-- Ajouter un départ fictif
INSERT INTO departs (
    trajet_id, vehicule_id, date_heure_depart, statut
) VALUES (
    (SELECT id FROM trajets
     WHERE ville_depart = 'Antananarivo'
       AND ville_arrivee = 'Antsirabe'
     ORDER BY id DESC LIMIT 1),
    (SELECT id FROM vehicules
     WHERE immatriculation = '1234 TAA'),
    '2027-01-15T07:00:00',
    'PROGRAMME'
);

-- Ajouter une réservation fictive
INSERT INTO reservations (
    voyageur_id, depart_id, utilisateur_id,
    nombre_places, montant_total, statut
) VALUES (
    (SELECT id FROM voyageurs
     WHERE email = 'marie.test@example.com'),
    (SELECT id FROM departs
     ORDER BY id DESC LIMIT 1),
    (SELECT id FROM utilisateurs
     WHERE email = 'jean.test@example.com'),
    1,
    15000,
    'CONFIRMEE'
);
