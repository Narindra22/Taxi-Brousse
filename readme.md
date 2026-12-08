# Mon Projet Flight

Structure prête à l'emploi pour une application PHP avec le micro-framework **Flight**.

## Installation

1. Depuis la racine du projet, installer les dépendances :
   ```bash
   composer install
   ```
2. Créer la base SQLite à partir du schéma :
   ```bash
   php -r '$db = new PDO("sqlite:database/taxibrousse_manager.db"); $db->exec(file_get_contents("database/shema.sql"));'
   ```
   Le script crée les tables et les rôles initiaux. Le fichier `database/taxibrousse_manager.db` est ignoré par Git ; chaque membre crée sa propre base avec cette commande.
3. Lancer le serveur PHP intégré depuis la racine du projet :
   ```bash
   php -S localhost:8000 -t public
   ```
4. Créer le premier compte administrateur avec `php bin/create-admin.php`, puis ouvrir `http://localhost:8000/connexion`.

Une fois connecté, la page d'accueil affiche la liste des voyageurs enregistrés dans SQLite. Le schéma se trouve dans `database/shema.sql`. Il n'y a pas encore de fichier `seed.sql` ; seules les tables et les trois rôles sont créés par le script.

## Authentification et rôles

Les comptes sont créés par un administrateur. Pour créer le premier administrateur, depuis la racine du projet, lancez :

```bash
php bin/create-admin.php
```

La commande demande le nom, le prénom, l'adresse e-mail et un mot de passe d'au moins 12 caractères. Le mot de passe est saisi sans affichage et stocké sous forme de hash.

Connectez-vous ensuite sur `http://localhost:8000/connexion`. L'administrateur peut créer les autres comptes dans « Comptes ». Les voyageurs sont accessibles aux rôles `UTILISATEUR`, `GESTIONNAIRE` et `ADMINISTRATEUR`.
