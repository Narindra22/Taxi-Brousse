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

## Trajets, véhicules et départs

### `trajets`

Un trajet décrit un itinéraire réutilisable, indépendamment d'une date de départ.

| Champ | Règle | Description |
|---|---|---|
| `id` | Clé primaire auto-incrémentée | Identifiant du trajet. |
| `ville_depart`, `ville_arrivee` | Obligatoires et différentes | Villes de début et de fin de l'itinéraire. |
| `distance_km` | Facultative ; si fournie, supérieure ou égale à 0 | Distance estimée en kilomètres. |
| `duree_estimee_minutes` | Facultative ; si fournie, strictement supérieure à 0 | Durée estimée du trajet. |
| `tarif` | Obligatoire et supérieur ou égal à 0 | Tarif de référence par place, en ariary. |
| `actif` | 0 ou 1, vaut 1 par défaut | Permet de retirer un itinéraire de l'offre sans effacer son historique. |

### `vehicules`

Un véhicule peut assurer plusieurs départs au fil du temps. Son immatriculation identifie le véhicule de manière unique.

| Champ | Règle | Description |
|---|---|---|
| `id` | Clé primaire auto-incrémentée | Identifiant du véhicule. |
| `immatriculation` | Obligatoire et unique | Plaque d'immatriculation. |
| `marque`, `modele` | Facultatifs | Informations descriptives du véhicule. |
| `capacite` | Obligatoire et strictement supérieure à 0 | Nombre maximal de places. |
| `statut` | `DISPONIBLE`, `EN_MAINTENANCE` ou `INACTIF` ; `DISPONIBLE` par défaut | État opérationnel du véhicule. |

### `departs`

Un départ est une occurrence datée d'un trajet, assurée par un véhicule. Un même trajet et un même véhicule peuvent donc apparaître dans plusieurs départs à des dates différentes.

| Champ | Règle | Description |
|---|---|---|
| `id` | Clé primaire auto-incrémentée | Identifiant du départ. |
| `trajet_id` | Obligatoire, clé étrangère vers `trajets.id` | Itinéraire effectué. |
| `vehicule_id` | Obligatoire, clé étrangère vers `vehicules.id` | Véhicule affecté au départ. |
| `date_heure_depart` | Obligatoire | Date et heure prévues, stockées sous forme de texte ISO 8601 par l'application. |
| `statut` | `PROGRAMME`, `ANNULE` ou `TERMINE` ; `PROGRAMME` par défaut | État du départ. |
| `cree_le` | Horodatage automatique | Date de création de l'enregistrement. |

Les clés étrangères du départ utilisent `ON UPDATE CASCADE` et `ON DELETE RESTRICT` : une mise à jour de clé est propagée, mais un trajet ou véhicule référencé par un départ ne peut pas être supprimé. Des index sur `(trajet_id, date_heure_depart)` et `(vehicule_id, date_heure_depart)` accélèrent les recherches par trajet/date et véhicule/date. La capacité du véhicule et les places restantes doivent être vérifiées par la logique applicative lors de la création ou confirmation d'une réservation ; le schéma actuel ne contient pas de contrainte SQL qui calcule ces places.

## Réservations

Une réservation associe un voyageur à un départ et conserve l'identifiant du compte qui l'a enregistrée. Elle porte sur un nombre de places et un montant total.

| Champ | Règle | Description |
|---|---|---|
| `id` | Clé primaire auto-incrémentée | Identifiant de la réservation. |
| `voyageur_id` | Obligatoire, clé étrangère vers `voyageurs.id` | Voyageur concerné. |
| `depart_id` | Obligatoire, clé étrangère vers `departs.id` | Départ réservé. |
| `utilisateur_id` | Obligatoire, clé étrangère vers `utilisateurs.id` | Compte qui a enregistré la réservation. |
| `nombre_places` | Entier strictement positif ; vaut 1 par défaut | Nombre de places demandées. La disponibilité doit être contrôlée par la logique applicative en tenant compte de la capacité et des réservations non annulées. |
| `montant_total` | Entier positif ou nul | Montant total de la réservation, en ariary. Le schéma ne stocke pas séparément le tarif unitaire appliqué. |
| `statut` | `EN_ATTENTE`, `CONFIRMEE` ou `ANNULEE` ; `EN_ATTENTE` par défaut | État de la réservation. |
| `cree_le` | Horodatage automatique | Date de création de la réservation. |

Les trois clés étrangères utilisent `ON UPDATE CASCADE` et `ON DELETE RESTRICT`. Une réservation garde donc ses références au voyageur, au départ et au compte qui l'a enregistrée ; ces enregistrements référencés ne peuvent pas être supprimés tant que la réservation existe. Les index `idx_reservations_voyageur`, `idx_reservations_depart` et `idx_reservations_utilisateur` accélèrent les recherches par chacune de ces relations. Le montant total est conservé dans la réservation, mais le tarif par place n'est pas figé dans une colonne distincte : si le tarif du trajet change, l'application devra définir explicitement comment préserver le montant historique.
