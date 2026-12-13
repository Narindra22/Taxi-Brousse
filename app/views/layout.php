<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Taxi-Brousse Manager', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
</head>
<body>
    <main class="container">
        <nav class="navigation" aria-label="Navigation principale">
            <a href="/">Taxi-Brousse</a>
            <a href="/trajets">Trajets</a>
            <a href="/departs">Départs</a>
            <?php $currentUser = \App\Core\Auth::user(); ?>
            <?php if ($currentUser !== null): ?>
                <a href="/voyageurs">Voyageurs</a>
                <?php if (in_array($currentUser['role'], ['UTILISATEUR', 'GESTIONNAIRE'], true)): ?><a href="/reservations">Réservations</a><?php endif; ?>
                <span><?= htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom'] . ' — ' . $currentUser['role'], ENT_QUOTES, 'UTF-8') ?></span>
                <a href="/profil">Mon profil</a>
                <?php if (in_array($currentUser['role'], ['GESTIONNAIRE', 'ADMINISTRATEUR'], true)): ?><a href="/tableau-de-bord">Tableau de bord</a><?php endif; ?>
                <a href="/reservations/nouvelle">Nouvelle réservation</a>
                <?php if (in_array($currentUser['role'], ['GESTIONNAIRE', 'ADMINISTRATEUR'], true)): ?><a href="/vehicules">Véhicules</a><?php endif; ?>
                <?php if (in_array($currentUser['role'], ['GESTIONNAIRE', 'ADMINISTRATEUR'], true)): ?><a href="/trajets/nouveau">Nouveau trajet</a><?php endif; ?>
                <?php if (in_array($currentUser['role'], ['GESTIONNAIRE', 'ADMINISTRATEUR'], true)): ?><a href="/departs/nouveau">Nouveau départ</a><?php endif; ?>
                <?php if ($currentUser['role'] === 'ADMINISTRATEUR'): ?><a href="/admin/utilisateurs">Comptes</a><?php endif; ?>
                <form class="logout-form" action="/deconnexion" method="post" data-loading>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Core\Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit">Déconnexion</button>
                </form>
            <?php else: ?>
                <a href="/connexion">Connexion</a>
            <?php endif; ?>
        </nav>
        <?= $body_content ?? '' ?>
    </main>
    <script src="/assets/js/app.js?v=6"></script>
</body>
</html>
