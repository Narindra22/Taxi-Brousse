# Taxi-Brousse

## Données et suppressions

Les réservations et leurs références sont conservées. La suppression ordinaire passe par les états existants : `utilisateurs.actif = 0`, `vehicules.statut = 'INACTIF'`, `trajets.actif = 0` et `departs.statut = 'ANNULE'`. Les voyageurs utilisent `voyageurs.actif = 0`. Les voyageurs désactivés ne figurent plus dans les listes et les formulaires de réservation ; l’administrateur peut les afficher pour les réactiver.

La suppression définitive est réservée à l’administrateur et n’est possible qu’après désactivation ou annulation. Les clés étrangères (`ON DELETE RESTRICT`) empêchent d’effacer un enregistrement encore référencé par des départs ou des réservations.

Après mise à jour d’une base existante, appliquer la migration additive des voyageurs :

```bash
php bin/migrate-voyageurs-actif.php
```
