# Modèle de données

Le modèle du projet reprend le vocabulaire taxi-brousse. `voyageurs` représente les clients qui réservent un trajet.

```mermaid
erDiagram
    ROLES ||--o{ UTILISATEURS : attribue
    UTILISATEURS ||--o{ RESERVATIONS : enregistre
    VOYAGEURS ||--o{ RESERVATIONS : effectue
    TRAJETS ||--o{ DEPARTS : planifie
    VEHICULES ||--o{ DEPARTS : assure
    DEPARTS ||--o{ RESERVATIONS : concerne

    ROLES {
        int id PK
        text nom UK
        text description
    }
    UTILISATEURS {
        int id PK
        text nom
        text prenom
        text email UK
        text mot_de_passe_hash
        int role_id FK
        int actif
        text cree_le
    }
    VOYAGEURS {
        int id PK
        text nom
        text prenom
        text telephone
        text email
        text cree_le
    }
    VEHICULES {
        int id PK
        text immatriculation UK
        text marque
        text modele
        int capacite
        text statut
    }
    TRAJETS {
        int id PK
        text ville_depart
        text ville_arrivee
        real distance_km
        int duree_estimee_minutes
        int tarif
        int actif
    }
    DEPARTS {
        int id PK
        int trajet_id FK
        int vehicule_id FK
        text date_heure_depart
        text statut
        text cree_le
    }
    RESERVATIONS {
        int id PK
        int voyageur_id FK
        int depart_id FK
        int utilisateur_id FK
        int nombre_places
        int montant_total
        text statut
        datetime cree_le
    }
```

## Contraintes et suppressions

- Les identifiants sont des clés primaires auto-incrémentées. Les e-mails de comptes et les immatriculations sont uniques.
- Les clés étrangères relient les comptes à un rôle, les départs à un trajet et un véhicule, et les réservations au voyageur, au départ et au compte qui les a saisies.
- Les contraintes `CHECK` imposent notamment une capacité et un nombre de places positifs, des tarifs non négatifs et des statuts autorisés.
- Les suppressions de références sont bloquées (`ON DELETE RESTRICT`) pour préserver l’historique des réservations. Les comptes sont désactivés avec `actif` plutôt que supprimés.
- Les voyageurs n’ont pas encore de suppression logique. La suppression définitive est refusée par SQLite si des réservations les référencent.
