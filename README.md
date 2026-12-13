# Taxi-Brousse Manager

Application de gestion des trajets, départs, véhicules, voyageurs et réservations, développée avec PHP, Flight et SQLite.

## Prérequis

- PHP 8.1 ou plus récent, avec PDO SQLite activé
- Composer 2
- SQLite 3 en ligne de commande pour initialiser une base neuve

## Installation et lancement

Depuis le dossier `Taxi-Brousse` :

```bash
composer install
sqlite3 database/taxibrousse_manager.db < database/schema.sql
sqlite3 database/taxibrousse_manager.db < database/seed.sql
APP_BASE_URL=http://127.0.0.1:8000 php -S 127.0.0.1:8000 -t public public/router.php
```

Ouvrir ensuite `http://127.0.0.1:8000`. La base locale par défaut est `database/taxibrousse_manager.db`.

Pour une base existante, sauvegarder le fichier SQLite puis appliquer les migrations additives nécessaires :

```bash
php bin/migrate-voyageurs-actif.php
php bin/migrate-niveau3-1.php
php bin/migrate-reservation-status-history.php
php bin/migrate-niveau3-2.php
php bin/migrate-niveau3-3.php
```

La migration niveau 3-3 ajoute la table de clés de soumission; elle est additive et peut être relancée sans recréer la table. Les scripts et l’application acceptent `TAXIBROUSSE_DB_PATH` pour choisir une autre base SQLite.

## Données et suppressions

Les réservations et leurs références sont conservées. La suppression ordinaire passe par les états existants : `utilisateurs.actif = 0`, `vehicules.statut = 'INACTIF'`, `trajets.actif = 0` et `departs.statut = 'ANNULE'`. Les voyageurs utilisent `voyageurs.actif = 0`. Les voyageurs désactivés ne figurent plus dans les listes et les formulaires de réservation; l’administrateur peut les afficher pour les réactiver.

La suppression définitive est réservée à l’administrateur et n’est possible qu’après désactivation ou annulation. Les clés étrangères (`ON DELETE RESTRICT`) empêchent d’effacer un enregistrement encore référencé par des départs ou des réservations.

La corbeille `/admin/corbeille` regroupe les voyageurs, comptes, trajets et véhicules désactivés. Elle est réservée à l’administrateur; les restaurations et suppressions définitives sont inscrites au journal d’audit. Une restauration ne réactive pas les autres éléments liés. Les véhicules retrouvent leur état antérieur à la désactivation; pour les véhicules rendus inactifs avant la migration niveau 3-2, l’état de restauration par défaut est `DISPONIBLE`.

Le tableau de bord signale les départs programmés avec deux places disponibles ou moins et les réservations encore en attente après l’heure de départ. Le profil permet de choisir les libellés principaux en français ou en malagasy et d’afficher ou masquer ces alertes. Appliquer `php bin/migrate-niveau3-2.php` une seule fois après avoir sauvegardé la base locale existante.

## Perte de connexion et réessai

L’application indique l’état en ligne/hors ligne et envoie les formulaires avec `fetch`. Si le réseau ou le serveur ne répond pas, le formulaire reste affiché avec ses valeurs et un bouton **Réessayer**. `navigator.onLine` donne une indication du navigateur, mais seul le résultat réel de l’envoi confirme que le serveur répond.

Les formulaires de création de réservations, voyageurs, trajets, départs et véhicules portent une clé aléatoire propre à leur soumission. Le serveur stocke uniquement son hachage avec l’utilisateur, l’action, l’empreinte des données et l’identifiant créé, dans la même transaction que l’enregistrement. Un même envoi rejoué avec la même clé et les mêmes données retourne l’enregistrement existant; la même clé avec des données différentes reçoit un conflit et ne crée rien. Les clés expirent après 24 heures. Les adresses e-mail des comptes restent également protégées contre les doublons par leur contrainte d’unicité.

Pour le test manuel : ouvrir un formulaire de réservation, saisir les champs, activer **Hors connexion** dans les outils de développement du navigateur et envoyer. Vérifier le message, la conservation de la saisie et le bouton de reprise; repasser en ligne puis réessayer. Pour tester une réponse perdue après traitement serveur, les tests automatisés rejouent la même clé et vérifient qu’une seule réservation existe.

## Fonctions restantes et limites connues

- L’envoi réel d’e-mails n’est pas configuré : les liens de vérification et de réinitialisation sont écrits dans `storage/outbox.log`.
- La reprise réseau n’est pas une file d’attente hors ligne : il faut garder la page ouverte pour conserver la saisie. Fermer ou recharger la page peut faire perdre les valeurs.
- La protection d’idempotence couvre les créations de réservations, voyageurs, trajets, départs et véhicules pendant 24 heures; après expiration, l’application ne peut plus reconnaître cette clé.
- Les traductions malagasy ne couvrent que les libellés principaux. Le test par une personne extérieure au binôme et une vérification sur de vrais téléphones doivent encore être faits par le binôme.

## Comptes de démonstration

La graine crée le compte suivant :

| Rôle | Adresse | Mot de passe |
|---|---|---|
| UTILISATEUR | `demo.utilisateur@example.test` | `TaxiDemo2026!` |

Ce compte est réservé aux essais locaux. Aucun compte gestionnaire ou administrateur préconfiguré n’est fourni. Pour créer un premier administrateur, lancer `APP_BASE_URL=http://127.0.0.1:8000 php bin/create-admin.php`, puis se connecter et ouvrir le lien de vérification généré dans `storage/outbox.log`. Le script demande le mot de passe sans l’afficher.

## E-mails de développement

Les courriels de réinitialisation et de vérification sont simulés dans `storage/outbox.log`, en dehors du dossier public et ignoré par Git. Ouvrir le lien `url` dans le même navigateur et la même session que le compte concerné. Les jetons sont stockés sous forme de hachage SHA-256; les liens de réinitialisation expirent après 30 minutes et ceux de vérification après 24 heures. Les demandes sont limitées à trois par adresse et par heure.

`APP_BASE_URL` détermine l’hôte inclus dans les liens. `TAXIBROUSSE_MAIL_LOG_PATH` permet de déplacer le fichier de sortie local.

## Réservations et historique

Les transitions permises sont `EN_ATTENTE → CONFIRMEE`, `EN_ATTENTE → ANNULEE` et `CONFIRMEE → ANNULEE`. La confirmation est réservée au gestionnaire; l’annulation est permise au propriétaire de la réservation ou au gestionnaire. Chaque transition autorisée, y compris une annulation, enregistre l’ancien statut, le nouveau statut, le compte acteur et la date dans `reservation_status_history`, dans la même transaction que la mise à jour. L’historique s’affiche du plus ancien au plus récent dans le détail de la réservation. Les réservations initiales de `seed.sql` ne reçoivent pas de changements historiques inventés.

Le journal d’audit (`/admin/journal`) est réservé aux administrateurs. Il enregistre notamment les échecs de connexion, les changements de rôles, les désactivations, les suppressions, les réinitialisations et les vérifications d’adresse; il ne contient ni mot de passe ni jeton de sécurité.

## Tests

Lancer les tests ciblés de sécurité et d’historique depuis la racine du projet :

```bash
php tests/security-and-status-history.php
php tests/resilient-submissions.php
```

Ils utilisent une base SQLite en mémoire et ne modifient pas la base locale. Le premier couvre les jetons et les autorisations; le second couvre les réessais identiques et les soumissions avec contenu modifié.

## Déroulé de démonstration du niveau 3-1

Préparer un compte administrateur vérifié et un compte utilisateur temporaire dont l’adresse e-mail peut être consultée dans `storage/outbox.log`.

1. **Vérification d’e-mail** : créer le compte temporaire depuis **Comptes**, se déconnecter de l’administrateur, se connecter au nouveau compte avec le mot de passe saisi, puis ouvrir le lien `EMAIL_VERIFICATION` dans cette session. Vérifier ensuite que l’accès privé est autorisé.
2. **Mot de passe oublié** : se déconnecter, ouvrir `/mot-de-passe-oublie`, saisir l’adresse du compte temporaire, récupérer le lien `PASSWORD_RESET` dans la boîte locale, choisir un nouveau mot de passe puis se reconnecter.
3. **Journal d’audit** : provoquer un échec de connexion avec le compte temporaire, se connecter comme administrateur et ouvrir `/admin/journal`. Vérifier que l’échec est visible et que ni adresse saisie ni mot de passe ne sont exposés dans la ligne.
4. **Historique de réservation** : avec un départ disposant de places, créer une réservation en attente, la confirmer comme gestionnaire, puis l’annuler comme propriétaire. La fiche doit montrer les deux transitions, leurs comptes acteurs et leurs dates.

Les messages sont simulés : aucune boîte e-mail externe n’est contactée. Les tests automatisés couvrent aussi les liens expirés et réutilisés, la limite de demandes et les refus d’accès par rôle.

## Démonstration du niveau 3-2

1. Se connecter avec un compte pouvant créer une réservation, ouvrir `/reservations/nouvelle`, remplir le formulaire et choisir **Hors connexion** dans les outils de développement avant l’envoi. Vérifier que les valeurs restent présentes et que le bouton **Réessayer** apparaît.
2. Revenir en ligne et réessayer. Vérifier la fiche de la réservation et confirmer qu’une seule réservation a été créée.
3. Pour expliquer le cas où le serveur a reçu la requête mais où la réponse s’est perdue, préciser que le navigateur renvoie la même clé de soumission; le serveur retrouve alors l’identifiant déjà créé au lieu d’enregistrer une seconde réservation.
