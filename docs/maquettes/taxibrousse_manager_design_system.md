---
name: "TAXIBROUSSE MANAGER"
description: "Système de design clair et structuré pour la gestion et la réservation de transport en taxi-brousse à Madagascar."
---

## Overview

**TAXIBROUSSE MANAGER** adopte une esthétique moderne, lumineuse et rigoureuse, inspirée des voyages sur les routes de Madagascar : un bleu océan profond pour la fiabilité et l'ancrage institutionnel, un turquoise côtier pour les actions de parcours et de réservation, un fond blanc cassé chaleureux évoquant la lumière des Hautes Terres, et des accents orange latérite réservés aux alertes d'urgence ou points d'attention clés.

L'interface privilégie la lisibilité immédiate, la hiérarchie claire des actions principales et une ergonomie sans friction sur ordinateur comme sur mobile. Chaque rôle utilisateur (Visiteur, Utilisateur, Gestionnaire, Administrateur) évolue dans un cadre visuel unifié et sans ambiguïté.

## Colors

La palette repose sur des rôles sémantiques contrastés sur fond blanc cassé (`#FBF9F6`) avec des surfaces blanches (`#FFFFFF`) pour les cartes et formulaires, et des gris chauds subtils pour la hiérarchie des conteneurs.

- **Primary (Bleu profond `#002540` / `#0C3B5E`)** : Navigation, titres structurants, actions principales d'administration et d'authentification.
- **Secondary (Turquoise `#00696C`)** : Actions de recherche, réservation de trajets et états actifs de parcours.
- **Accent Orange (`#C85307` / `#FFEDE6`)** : Indicateurs de places limitées, badges d'attention et accents visuels ponctuels.
- **États sémantiques** : Succès (`#137333`), Avertissement (`#B06000`), Erreur (`#BA1A1A`) utilisés exclusivement pour les retours de validation, statuts de réservation et états de compte.

```yaml
colors:
  accent-orange: "#C85307"
  on-accent-orange: "#070707"
  accent-orange-container: "#FFEDE6"
  on-accent-orange-container: "#7B2F00"
  success: "#137333"
  on-success: "#FFFFFF"
  success-container: "#E6F4EA"
  on-success-container: "#0D5425"
  warning: "#B06000"
  on-warning: "#FFFFFF"
  warning-container: "#FEF7E0"
  on-warning-container: "#7A4100"
  light:
    primary: "#002540"
    on-primary: "#FFFFFF"
    primary-container: "#0C3B5E"
    on-primary-container: "#FFFFFF"
    secondary: "#00696C"
    on-secondary: "#FFFFFF"
    secondary-container: "#E0F7F7"
    on-secondary-container: "#004F51"
    tertiary: "#A14000"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#FFDBCC"
    on-tertiary-container: "#571F00"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#FBF9F6"
    on-background: "#1B1C1A"
    surface: "#FBF9F6"
    surface-dim: "#DBDAD7"
    surface-bright: "#FFFFFF"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F5F3F0"
    surface-container: "#EFEEEB"
    surface-container-high: "#EAE8E5"
    surface-container-highest: "#E4E2DF"
    on-surface: "#1B1C1A"
    surface-variant: "#DEE3EB"
    on-surface-variant: "#42474E"
    outline: "#72777F"
    outline-variant: "#C2C7CF"
    inverse-surface: "#30312F"
    inverse-on-surface: "#F2F0ED"
    inverse-primary: "#A4CAF4"
```

## Typography

La typographie associe **Alata** pour les titres et repères visuels forts, **Instrument Sans** pour les libellés, formulaires et tableaux haute lisibilité, et **Red Hat Mono** pour les codes de réservation, immatriculations et horaires tabulaires.

```yaml
typography:
  display-lg:
    fontFamily: "Alata"
    fontSize: 40px
    fontWeight: 400
    lineHeight: 48px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Alata"
    fontSize: 28px
    fontWeight: 400
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Alata"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 40px
    letterSpacing: -0.25px
  headline-lg-mobile:
    fontFamily: "Alata"
    fontSize: 24px
    fontWeight: 400
    lineHeight: 30px
    letterSpacing: 0px
  headline-md:
    fontFamily: "Alata"
    fontSize: 24px
    fontWeight: 400
    lineHeight: 32px
    letterSpacing: 0px
  title-lg:
    fontFamily: "Instrument Sans"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: 0px
  title-md:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-sm:
    fontFamily: "Instrument Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  mono-md:
    fontFamily: "Red Hat Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

La mise en page s'appuie sur une grille fluide centrée (`max-width: 1280px` sur ordinateur) avec des marges généreuses (`24px` sur ordinateur, `16px` sur mobile) et une échelle d'espacement stricte multiple de `4px` / `8px`. Sur mobile, les grilles multi-colonnes se replient en colonne unique et les tableaux restent consultables sans chevauchement grâce aux conteneurs défilants ou cartes adaptatives.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 24px
```

## Elevation & Depth

La hiérarchie visuelle repose sur des **couches tonales** (`surface` blanc cassé vers `surface-container-lowest` blanc pur pour les cartes) complétées par des bordures discrètes (`outline-variant`) et des ombres ambiantes très légères sur les panneaux principaux et modales. Aucun effet de flou ou de transparence glassmorphique n'est utilisé afin de garantir une netteté maximale sur tout écran.

## Shapes

Les rayons d'arrondi restent modérés et fonctionnels : `8px` par défaut pour les champs de formulaire et boutons, `12px` pour les cartes et conteneurs de tableaux, et `9999px` pour les badges de statut et pilules de rôle.

```yaml
rounded:
  sm: 4px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Les transitions sont rapides et fonctionnelles : `120ms` pour les changements d'état des boutons et champs, `220ms` pour l'ouverture de panneaux ou bannières de retour. Aucune animation décorative en boucle.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
```

## Voice & Content Strategy

- **Ton** : Clair, courtois, direct et professionnel, en français standard adapté au transport interurbain malgache.
- **Capitalisation** : Casse de phrase (*Sentence case*) pour les titres, libellés de boutons et en-têtes de colonnes.
- **Terminologie** : Utiliser systématiquement *Trajet*, *Départ*, *Voyageur*, *Réservation*, *Véhicule*, *Coopérative* et *Places disponibles*.
- **Actions** : Verbes d'action explicites (*Rechercher un départ*, *Réserver*, *Se connecter*, *Ajouter le voyageur*, *Enregistrer*).
- **Formats** : Tarifs en Ariary (`Ar`, séparateur d'espace insécable, ex. `25 000 Ar`), dates au format `JJ/MM/AAAA`, heures au format `HH:MM`, téléphones malgaches (`034 XX XXX XX`, `032 XX XXX XX`, `033 XX XXX XX`).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Alert** → `@components/alert.html` — `alert-info`
- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
