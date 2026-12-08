# Mon Projet Flight

Structure prête à l'emploi pour une application PHP avec le micro-framework **Flight**.

## Installation

1. Installer les dépendances via Composer :
   ```bash
   composer install
   ```
2. Configurer vos variables d'environnement dans le fichier `.env`.
3. Lancer le serveur de développement PHP intégré depuis la racine du projet :
   ```bash
   php -S localhost:8000 -t public
   ```
4. Ouvrir `http://localhost:8000` dans votre navigateur.

## Authentification et rôles

Les comptes sont créés par un administrateur. Pour créer le premier administrateur, depuis la racine du projet, lancez :

```bash
php bin/create-admin.php
```

La commande demande le nom, le prénom, l'adresse e-mail et un mot de passe d'au moins 12 caractères. Le mot de passe est saisi sans affichage et stocké sous forme de hash.

Connectez-vous ensuite sur `http://localhost:8000/connexion`. L'administrateur peut créer les autres comptes dans « Comptes ». Les voyageurs sont accessibles aux rôles `UTILISATEUR`, `GESTIONNAIRE` et `ADMINISTRATEUR`.
