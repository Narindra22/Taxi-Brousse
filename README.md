# Taxi-Brousse

## Données et suppressions

Les réservations et leurs références sont conservées. La suppression ordinaire passe par les états existants : `utilisateurs.actif = 0`, `vehicules.statut = 'INACTIF'`, `trajets.actif = 0` et `departs.statut = 'ANNULE'`. Les voyageurs utilisent `voyageurs.actif = 0`. Les voyageurs désactivés ne figurent plus dans les listes et les formulaires de réservation ; l’administrateur peut les afficher pour les réactiver.

La suppression définitive est réservée à l’administrateur et n’est possible qu’après désactivation ou annulation. Les clés étrangères (`ON DELETE RESTRICT`) empêchent d’effacer un enregistrement encore référencé par des départs ou des réservations.

Après mise à jour d’une base existante, appliquer la migration additive des voyageurs :

```bash
php bin/migrate-voyageurs-actif.php
```

## Sécurité des comptes (niveau 3-1)

Pour une base existante, appliquer la migration additive sans recréer ni effacer les données :

```bash
php bin/migrate-niveau3-1.php
```

Les nouveaux comptes doivent vérifier leur adresse avant d’accéder aux fonctions privées. En développement, les messages sont simulés dans `storage/outbox.log` (hors dossier public et ignoré par Git). Ouvrir le lien `url` correspondant dans le navigateur où le compte est connecté. La base ne conserve que le hachage SHA-256 du jeton. Les liens de réinitialisation expirent après 30 minutes; les liens de vérification après 24 heures. Les demandes de réinitialisation et de renvoi de vérification sont limitées à trois par adresse et par heure. Pour changer l’URL locale, définir `APP_BASE_URL`; pour déplacer la boîte locale, définir `TAXIBROUSSE_MAIL_LOG_PATH`.

Le journal d’audit est accessible à l’administrateur dans **Journal d’audit** (`/admin/journal`). Il enregistre les échecs de connexion, les changements de rôles, les désactivations et suppressions, ainsi que les réinitialisations et vérifications d’adresse. Il ne contient ni mot de passe ni jeton.
