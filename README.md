# Taxi-Brousse Manager

Application de consultation et de gestion des trajets, départs, véhicules, voyageurs et réservations, construite avec PHP, Flight et SQLite.

## Prérequis

- PHP **8.1 ou plus récent** avec les extensions `pdo_sqlite` et `mbstring`.
- Composer 2.
- Pour Apache/XAMPP : `mod_rewrite` activé et le répertoire web pointé vers `public/`.

Vérifier PHP et les extensions avec `php -v` et `php -m`.

## Installation et base de démonstration

Depuis la racine `Taxi-Brousse/` :

```bash
composer install
php -r '$path = getenv("TAXIBROUSSE_DB_PATH") ?: "database/taxibrousse_manager.db"; $db = new PDO("sqlite:" . $path); $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $db->exec(file_get_contents("database/schema.sql")); $db->exec(file_get_contents("database/seed.sql"));'
php bin/migrate-voyageurs-actif.php
```

La première commande SQL crée une base neuve si le fichier n'existe pas, puis applique le schéma et les exemples. Sur une base existante, `CREATE TABLE IF NOT EXISTS` ne modifie pas les tables déjà créées : sauvegardez-la avant toute mise à niveau et lancez la migration fournie. `seed.sql` ajoute les données de démonstration sans dupliquer les entrées déjà présentes.

La base locale `database/taxibrousse_manager.db` est ignorée par Git. Pour employer un autre fichier, définissez `TAXIBROUSSE_DB_PATH` avec son chemin absolu avant de créer la base et avant de lancer les commandes ou le serveur. Gardez une copie de sauvegarde avant toute migration.

Pour créer une base de test indépendante, fournissez un nouveau chemin, par exemple `database/demo-test.db`, via `TAXIBROUSSE_DB_PATH`, puis réexécutez les commandes ci-dessus.

## Comptes de démonstration

`seed.sql` fournit un compte de rôle `UTILISATEUR` :

- E-mail : `demo.utilisateur@example.test`
- Mot de passe : `TaxiDemo2026!`

Ces identifiants sont réservés au développement et ne doivent jamais être utilisés en production. La graine ne crée pas de compte administrateur. Créez le premier avec la commande interactive :

```bash
php bin/create-admin.php
```

Le mot de passe est demandé sans être affiché et doit contenir au moins 12 caractères. Après connexion sur `/connexion`, l'administrateur peut créer les comptes `GESTIONNAIRE` et `UTILISATEUR` dans la page « Comptes ». Il n'y a pas d'inscription publique.

## Lancement

Depuis la racine du projet, lancez le serveur PHP de développement :

```bash
php -S 127.0.0.1:8000 -t public public/router.php
```

Ouvrez ensuite <http://127.0.0.1:8000/>. Le routeur de développement transmet les chemins applicatifs à Flight et laisse les fichiers CSS/JavaScript être servis directement. Avec Apache, `public/.htaccess` réécrit les chemins vers `public/index.php`; configurez le document root sur le dossier `public/`.

## Démonstration conseillée

1. Connectez-vous avec le compte `UTILISATEUR` fourni par `seed.sql` et vérifiez qu'une route de gestion, comme `/departs/nouveau`, est refusée.
2. Créez un administrateur avec la commande ci-dessus, puis un compte `GESTIONNAIRE` depuis « Comptes ».
3. Créez un voyageur avec une saisie invalide, corrigez le formulaire, puis créez un départ futur et une réservation de plusieurs places.
4. Connectez-vous aussi avec le compte `UTILISATEUR` pour vérifier la réservation. Filtrez les réservations, ouvrez un détail, annulez une réservation et vérifiez que les places sont libérées.
5. Consultez le tableau de bord sur la période du départ, puis changez le mot de passe depuis le profil et vérifiez la reconnexion.

Les données de démonstration comprennent un départ prévu le 15/01/2027 et une réservation déjà confirmée. Le tableau de bord affiche par défaut les 30 derniers jours : sélectionnez la date du départ pour retrouver ces valeurs.

## Organisation et documentation

- [Maquettes des espaces](docs/maquettes/) et [charte graphique](docs/charte-graphique.md).
- [Note de recherche et sources](docs/note-recherche.md).
- [Modèle de données](docs/modele-donnees.md) et [règles de collaboration](docs/regles-collaboration.md).
- `app/Controllers/` traite les routes ; `app/Models/` accède aux données ; `app/views/` contient les vues.

## Vérifications et limites connues

La création d'une base neuve et l'alimentation par `schema.sql` et `seed.sql` sont vérifiées avec SQLite. Il n'y a pas encore de suite de tests automatisés générale : les parcours métier et les droits doivent être rejoués avec les comptes de démonstration avant une présentation.

Les fonctions de réinitialisation de mot de passe par e-mail, de vérification d'adresse e-mail, de journal d'audit, de corbeille avec restauration, de préférences multilingues et de fonctionnement hors ligne ne font pas partie de cette version.
