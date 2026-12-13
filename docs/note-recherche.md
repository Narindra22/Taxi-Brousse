# Note de recherche — Taxi-Brousse Manager

Les pistes de l'étape 4 de `Flightphp-Avancement-1.md` étaient encore des champs à compléter. Les thèmes ci-dessous ont donc été explicités à partir du cahier des charges et des choix techniques présents dans l'application. Les deux membres doivent confirmer qu'ils correspondent bien aux pistes demandées par l'enseignant.

| Piste | Réponse synthétique | Source consultée |
|---|---|---|
| Comment Flight relie-t-il une URL à une action ? | Les routes associent une méthode HTTP et un chemin à une fonction ou une méthode de contrôleur. Les paramètres d'URL peuvent être transmis à l'action. Dans le projet, les contrôleurs valident les entrées et appellent les modèles avant de rendre une vue. | [FlightPHP — Routing](https://docs.flightphp.com/en/v3/learn/routing) |
| Comment protéger les accès et les formulaires ? | L'authentification établit l'identité ; l'autorisation vérifie le rôle sur chaque route. Les formulaires qui modifient les données utilisent un jeton CSRF vérifié côté serveur. Les changements d'état ne doivent pas être déclenchés par une requête GET. | [OWASP — Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) · [OWASP — CSRF](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html) |
| Comment éviter l'injection SQL et préserver les relations ? | PDO prépare les requêtes et lie les valeurs fournies par l'utilisateur au lieu de les concaténer dans le SQL. SQLite désactive les clés étrangères par défaut pour chaque connexion : l'application active `PRAGMA foreign_keys = ON`, et le schéma utilise les contraintes et règles `ON DELETE`. Les transactions regroupent les opérations qui doivent réussir ou échouer ensemble. | [PHP — requêtes préparées PDO](https://www.php.net/manual/en/pdo.prepared-statements.php) · [SQLite — clés étrangères](https://www.sqlite.org/foreignkeys.html) · [SQLite — transactions](https://www.sqlite.org/lang_transaction.html) |
| Comment stocker les mots de passe ? | Un mot de passe ne se stocke pas en clair. `password_hash()` produit un hachage adaptatif avec un sel géré par PHP ; `password_verify()` le vérifie à la connexion. Le hash de démonstration de `seed.sql` n'est pas un mot de passe de production. | [PHP — `password_hash`](https://www.php.net/manual/en/function.password-hash.php) |
| Quel contraste viser pour le texte ? | WCAG 2.2 demande un ratio d'au moins 4,5:1 pour le texte courant et 3:1 pour le grand texte. La charte consigne les ratios calculés sur les couleurs effectivement utilisées ; les erreurs et succès ont aussi un message textuel, pas seulement une couleur. | [W3C — Contrast Minimum (WCAG 2.2)](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html) · [Charte graphique](charte-graphique.md) |

## Application au projet

- Les contrôleurs vérifient les rôles et les jetons CSRF ; les modèles emploient des requêtes PDO préparées.
- SQLite reçoit `PRAGMA foreign_keys = ON` lors de la connexion. La réservation vérifie de nouveau le nombre de places au moment de l'enregistrement.
- Les mots de passe des comptes créés sont hachés ; les comptes de démonstration restent limités au développement local.
- Les contrastes, la palette et les règles de composants sont détaillés dans la charte ; le contrôle mobile est suivi séparément dans la checklist de l'étape 9.

**Limite de la recherche :** le document de départ ne nommait pas les pistes et ne fournissait pas de cahier des charges distinct dans le dépôt. La revue par le binôme et la comparaison avec les consignes remises par l'enseignant restent donc à faire.
