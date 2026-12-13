<!DOCTYPE html>
<html lang="<?= \App\Core\Locale::language() === 'mg' ? 'mg' : 'fr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Taxi-Brousse Manager', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css?v=5">
</head>
<body>
    <main class="container">
        <nav class="navigation" aria-label="Navigation principale">
            <a class="brand" href="/">
                <span class="brand-mark" aria-hidden="true">TB</span>
                <span>Taxi-Brousse</span>
            </a>
            <a href="/trajets"><?= htmlspecialchars(\App\Core\Locale::text('routes'), ENT_QUOTES, 'UTF-8') ?></a>
            <a href="/departs"><?= htmlspecialchars(\App\Core\Locale::text('departures'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php $currentUser = \App\Core\Auth::user(); ?>
            <?php if ($currentUser !== null): ?>
                <a href="/voyageurs"><?= htmlspecialchars(\App\Core\Locale::text('travelers'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php if (in_array($currentUser['role'], ['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'], true)): ?><a href="/reservations"><?= htmlspecialchars(\App\Core\Locale::text('reservations'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
                <span><?= htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom'] . ' — ' . $currentUser['role'], ENT_QUOTES, 'UTF-8') ?></span>
                <a href="/profil"><?= htmlspecialchars(\App\Core\Locale::text('profile'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php if (empty($currentUser['email_verified_at'])): ?><a href="/verifier-email">Vérifier l’e-mail</a><?php endif; ?>
                <?php if (in_array($currentUser['role'], ['GESTIONNAIRE', 'ADMINISTRATEUR'], true)): ?><a href="/tableau-de-bord"><?= htmlspecialchars(\App\Core\Locale::text('dashboard'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
                <a href="/reservations/nouvelle">Nouvelle réservation</a>
                <?php if (in_array($currentUser['role'], ['GESTIONNAIRE', 'ADMINISTRATEUR'], true)): ?><a href="/vehicules"><?= htmlspecialchars(\App\Core\Locale::text('vehicles'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
                <?php if (in_array($currentUser['role'], ['GESTIONNAIRE', 'ADMINISTRATEUR'], true)): ?><a href="/trajets/nouveau"><?= htmlspecialchars(\App\Core\Locale::text('new_route'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
                <?php if (in_array($currentUser['role'], ['GESTIONNAIRE', 'ADMINISTRATEUR'], true)): ?><a href="/departs/nouveau"><?= htmlspecialchars(\App\Core\Locale::text('new_departure'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
                <?php if ($currentUser['role'] === 'ADMINISTRATEUR'): ?><a href="/admin/utilisateurs"><?= htmlspecialchars(\App\Core\Locale::text('accounts'), ENT_QUOTES, 'UTF-8') ?></a><a href="/admin/corbeille"><?= htmlspecialchars(\App\Core\Locale::text('trash'), ENT_QUOTES, 'UTF-8') ?></a><a href="/admin/journal"><?= htmlspecialchars(\App\Core\Locale::text('audit'), ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
                <form class="logout-form" action="/deconnexion" method="post" data-loading>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Core\Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit"><?= htmlspecialchars(\App\Core\Locale::text('logout'), ENT_QUOTES, 'UTF-8') ?></button>
                </form>
            <?php else: ?>
                <a href="/connexion"><?= htmlspecialchars(\App\Core\Locale::text('login'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
        </nav>
        <p id="connection-status" class="network-status" role="status" aria-live="polite">Vérification de la connexion…</p>
        <?php
        $currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $breadcrumb = [];
        $section = null;
        $currentPage = null;
        if (preg_match('~^/trajets(?:/(nouveau|[0-9]+(?:/modifier)?))?$~', $currentPath, $match)) {
            $section = ['label' => 'Trajets', 'key' => 'trajets', 'fallback' => '/trajets'];
            $currentPage = empty($match[1]) ? 'Liste des trajets' : ($match[1] === 'nouveau' ? 'Nouveau trajet' : (str_ends_with($match[1], '/modifier') ? 'Modifier un trajet' : 'Fiche du trajet'));
        } elseif (preg_match('~^/departs(?:/(nouveau|[0-9]+(?:/modifier)?))?$~', $currentPath, $match)) {
            $section = ['label' => 'Départs', 'key' => 'departs', 'fallback' => '/departs'];
            $currentPage = empty($match[1]) ? 'Liste des départs' : ($match[1] === 'nouveau' ? 'Nouveau départ' : 'Modifier un départ');
        } elseif (preg_match('~^/vehicules(?:/(nouveau|[0-9]+(?:/modifier)?))?$~', $currentPath, $match)) {
            $section = ['label' => 'Véhicules', 'key' => 'vehicules', 'fallback' => '/vehicules'];
            $currentPage = empty($match[1]) ? 'Liste des véhicules' : ($match[1] === 'nouveau' ? 'Nouveau véhicule' : 'Modifier un véhicule');
        } elseif (preg_match('~^/voyageurs(?:/([0-9]+)(/modifier)?)?$~', $currentPath, $match)) {
            $section = ['label' => 'Voyageurs', 'key' => 'voyageurs', 'fallback' => '/voyageurs'];
            $currentPage = empty($match[1]) ? 'Liste des voyageurs' : (!empty($match[2]) ? 'Modifier un voyageur' : 'Fiche voyageur');
        } elseif (preg_match('~^/reservations(?:/(nouvelle|[0-9]+))?$~', $currentPath, $match)) {
            $section = ['label' => 'Réservations', 'key' => 'reservations', 'fallback' => '/reservations'];
            $currentPage = empty($match[1]) ? 'Liste des réservations' : ($match[1] === 'nouvelle' ? 'Nouvelle réservation' : 'Fiche réservation');
        } elseif ($currentPath === '/admin/utilisateurs') {
            $section = ['label' => 'Comptes', 'key' => 'comptes', 'fallback' => '/admin/utilisateurs'];
            $currentPage = 'Gestion des comptes';
        } elseif ($currentPath === '/admin/corbeille') {
            $currentPage = 'Corbeille';
        } elseif ($currentPath === '/profil') {
            $currentPage = 'Mon profil';
        } elseif ($currentPath === '/tableau-de-bord') {
            $currentPage = 'Tableau de bord';
        }
        if ($currentPage !== null) {
            $breadcrumb[] = ['label' => 'Accueil', 'url' => '/'];
            if ($section !== null && !str_starts_with($currentPage, 'Liste des')) {
                $breadcrumb[] = [
                    'label' => $section['label'],
                    'url' => \App\Core\Navigation::listUrl($section['key'], $section['fallback']),
                ];
            }
            $breadcrumb[] = ['label' => $currentPage, 'url' => null];
        }
        ?>
        <?php if ($breadcrumb !== []): ?>
            <nav class="breadcrumbs" aria-label="Fil d’Ariane">
                <ol>
                    <?php foreach ($breadcrumb as $index => $crumb): ?>
                        <li>
                            <?php if ($crumb['url'] !== null && $index !== array_key_last($breadcrumb)): ?>
                                <a href="<?= htmlspecialchars($crumb['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($crumb['label'], ENT_QUOTES, 'UTF-8') ?></a>
                            <?php else: ?>
                                <span aria-current="page"><?= htmlspecialchars($crumb['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </nav>
        <?php endif; ?>
        <?= $body_content ?? '' ?>
    </main>
    <script src="/assets/js/app.js?v=14"></script>
</body>
</html>
