# Charte graphique — Taxi-Brousse Manager

## Identité

Le mot-symbole **TB Taxi-Brousse** associe un médaillon « TB » au nom du service. Le bleu profond évoque la fiabilité ; la forme rappelle un repère de trajet. Garder ce logo dans la navigation principale, sans le déformer ni lui ajouter d’effet.

## Couleurs

| Rôle | Couleur | Usage |
|---|---|---|
| Bleu profond | `#002540` | Titres, identité et repères |
| Turquoise | `#00696C` | Liens et actions principales |
| Turquoise foncé | `#004F51` | Survol des actions |
| Orange latérite | `#C85307` | Focus clavier et accent ponctuel |
| Texte | `#1B1C1A` | Texte courant |
| Fond | `#FBF9F6` | Fond de page |
| Surface | `#FFFFFF` | Contenu et formulaires |
| Bordure des champs | `#72777F` | Champs et sélecteurs |
| Erreur | `#A32121` | Erreur, toujours accompagnée d’un message |
| Succès | `#14532D` sur `#DCFCE7` | Confirmation avec texte explicite |

## Typographie et ton

Utiliser **Alata** pour les titres (avec repli système) et **Instrument Sans** pour le texte, les formulaires et les tableaux (repli `system-ui`). Garder une hiérarchie simple, des titres en casse de phrase et une taille lisible sur mobile.

Les messages sont en français, courtois, directs et orientés vers la prochaine action : expliquer ce qui s’est passé et comment continuer. Ne jamais transmettre un état uniquement par sa couleur ou une icône.

## Composants et mise en page

- **Navigation** : identité en premier, liens explicites, éléments repliés sur plusieurs lignes sur petit écran.
- **Boutons** : turquoise pour l’action principale, libellé avec un verbe ; hauteur minimale de 44 px ; état de survol, désactivé et focus clavier visibles.
- **Champs** : libellé visible au-dessus, bordure contrastée, hauteur minimale de 44 px ; garder la valeur saisie et placer les erreurs près du champ.
- **Tableaux** : en-têtes distincts et bordures légères. Sur téléphone, défilement horizontal dans un conteneur identifié et utilisable au clavier, sans élargir la page.
- **États** : utiliser les styles succès/erreur avec un message textuel et les rôles d’accessibilité appropriés.
- **Responsive** : contenu fluide, une colonne sur téléphone, marges réduites, aucun défilement horizontal de la page.

## Contraste vérifié

Mesures WCAG 2.1 calculées avec la luminance relative sRGB (script local), sur fond blanc `#FFFFFF` sauf indication :

| Premier plan / fond | Ratio | Résultat |
|---|---:|---|
| Texte `#1B1C1A` / fond page `#FBF9F6` | 16,28:1 | Conforme AA |
| Lien `#00696C` / blanc | 6,49:1 | Conforme AA |
| Erreur `#A32121` / blanc | 7,51:1 | Conforme AA |
| Message réseau en erreur `#A32121` / fond `#FFF0EF` | 6,78:1 | Conforme AA |
| État réseau `#42474E` / fond `#F5F3F0` | 8,45:1 | Conforme AA |
| Bordure `#72777F` / blanc | 4,51:1 | Lisible comme repère de contrôle |
| Bouton blanc / survol `#004F51` | 9,39:1 | Conforme AA |
| Succès `#14532D` / `#DCFCE7` | 8,30:1 | Conforme AA |
| Focus `#C85307` / fond page `#FBF9F6` | 4,26:1 | Conforme AA pour le repère |

## Vérification mobile et essai utilisateur

Contrôler les pages principales à 320 px et 390 px : navigation et formulaires utilisables, aucun débordement de page, tableaux défilants dans leur zone. Faire ensuite tester sans assistance le parcours « trouver un départ et réserver deux places » par une personne extérieure au binôme. Noter ses difficultés avec ses mots et corriger avant de clôturer l’étape ; cet essai humain ne peut pas être remplacé par le contrôle responsive automatisé.
