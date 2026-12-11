# Règles de collaboration

- `main` reste la branche stable. Chaque membre travaille sur sa branche dédiée (`narindra` ou une branche portant son nom), puis propose ses changements vers `main` par une pull request.
- Avant de commencer, récupérer les changements distants (`Fetch` puis `Pull`) et vérifier la branche active.
- Faire des commits courts qui décrivent une seule évolution, avec un message clair, par exemple `feat: ajouter la pagination des voyageurs` ou `docs: préciser l'installation SQLite`.
- Ne pas commiter `vendor/`, la base SQLite locale `database/*.db`, les mots de passe ni les fichiers temporaires. Commiter en revanche les scripts `database/schema.sql` et `database/seed.sql`.
- Relire les changements et vérifier que l'application démarre avant de demander l'intégration. Ne pas pousser de force sur une branche partagée.
- Se répartir les tâches dans le suivi d'avancement et signaler les changements qui touchent aux mêmes fichiers avant de les intégrer.
