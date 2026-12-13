<h1><?= htmlspecialchars(\App\Core\Locale::text('dashboard'), ENT_QUOTES, 'UTF-8') ?></h1>
<p><?= htmlspecialchars(\App\Core\Locale::text('dashboard_intro'), ENT_QUOTES, 'UTF-8') ?></p>

<section aria-labelledby="dashboard-alerts-title">
    <h2 id="dashboard-alerts-title"><?= htmlspecialchars(\App\Core\Locale::text('dashboard_alerts'), ENT_QUOTES, 'UTF-8') ?></h2>
    <?php if (!$alertsEnabled): ?>
        <p role="status">Les alertes sont désactivées dans vos préférences.</p>
    <?php elseif ($lowSeatDepartures === [] && $pendingPastDepartures === []): ?>
        <p role="status">Aucune alerte pour le moment.</p>
    <?php else: ?>
        <?php if ($lowSeatDepartures !== []): ?>
            <h3>⚠️ <?= htmlspecialchars(\App\Core\Locale::text('low_seats'), ENT_QUOTES, 'UTF-8') ?></h3>
            <ul>
                <?php foreach ($lowSeatDepartures as $alert): ?>
                    <li>Départ <?= htmlspecialchars($alert['ville_depart'] . ' → ' . $alert['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?> le <?= htmlspecialchars($alert['date_heure_depart'], ENT_QUOTES, 'UTF-8') ?> : <?= (int) $alert['places_disponibles'] ?> place(s) restante(s). <a href="/departs?places_faibles=1&amp;statut=PROGRAMME">Voir les départs concernés</a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if ($pendingPastDepartures !== []): ?>
            <h3>⏳ <?= htmlspecialchars(\App\Core\Locale::text('pending_past'), ENT_QUOTES, 'UTF-8') ?></h3>
            <ul>
                <?php foreach ($pendingPastDepartures as $alert): ?>
                    <li>Réservation #<?= (int) $alert['id'] ?> — <?= htmlspecialchars($alert['voyageur_prenom'] . ' ' . $alert['voyageur_nom'], ENT_QUOTES, 'UTF-8') ?>, départ <?= htmlspecialchars($alert['ville_depart'] . ' → ' . $alert['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?> le <?= htmlspecialchars($alert['date_heure_depart'], ENT_QUOTES, 'UTF-8') ?>. <a href="/reservations?depart_passe=1&amp;statut=EN_ATTENTE">Voir les réservations à traiter</a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php foreach ($errors as $error): ?>
    <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>

<form action="/tableau-de-bord" method="get" class="dashboard-filters">
    <div>
        <label for="date_debut"><?= htmlspecialchars(\App\Core\Locale::text('from'), ENT_QUOTES, 'UTF-8') ?></label>
        <input id="date_debut" name="date_debut" type="date" required value="<?= htmlspecialchars($dateDebut, ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <div>
        <label for="date_fin"><?= htmlspecialchars(\App\Core\Locale::text('to'), ENT_QUOTES, 'UTF-8') ?></label>
        <input id="date_fin" name="date_fin" type="date" required value="<?= htmlspecialchars($dateFin, ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <button type="submit"><?= htmlspecialchars(\App\Core\Locale::text('show_period'), ENT_QUOTES, 'UTF-8') ?></button>
</form>

<section class="dashboard-metrics" aria-label="Indicateurs de la période">
    <article class="metric-card">
        <h2><?= htmlspecialchars(\App\Core\Locale::text('departures_today'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="metric-value"><?= (int) $departuresToday ?></p>
        <a href="/departs?date_debut=<?= rawurlencode($today) ?>&amp;date_fin=<?= rawurlencode($today) ?>&amp;statut=PROGRAMME&amp;sort=date&amp;direction=asc"><?= htmlspecialchars(\App\Core\Locale::text('see_departures'), ENT_QUOTES, 'UTF-8') ?></a>
    </article>
    <article class="metric-card">
        <h2><?= htmlspecialchars(\App\Core\Locale::text('confirmed_revenue'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="metric-value"><?= number_format($summary['revenus_confirmes'], 0, ',', ' ') ?> Ar</p>
        <?php if ($canViewReservations): ?>
            <a href="/reservations?statut=CONFIRMEE&amp;date_debut=<?= rawurlencode($dateDebut) ?>&amp;date_fin=<?= rawurlencode($dateFin) ?>&amp;sort=date&amp;direction=desc"><?= htmlspecialchars(\App\Core\Locale::text('compare_confirmed'), ENT_QUOTES, 'UTF-8') ?></a>
        <?php else: ?>
            <p><?= htmlspecialchars(\App\Core\Locale::text('departures_compare_manager'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </article>
    <article class="metric-card">
        <h2><?= htmlspecialchars(\App\Core\Locale::text('pending_reservations'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="metric-value"><?= (int) $summary['reservations_en_attente'] ?></p>
        <?php if ($canViewReservations): ?>
            <a href="/reservations?statut=EN_ATTENTE&amp;date_debut=<?= rawurlencode($dateDebut) ?>&amp;date_fin=<?= rawurlencode($dateFin) ?>&amp;sort=date&amp;direction=desc"><?= htmlspecialchars(\App\Core\Locale::text('see_pending'), ENT_QUOTES, 'UTF-8') ?></a>
        <?php else: ?>
            <p><?= htmlspecialchars(\App\Core\Locale::text('departures_compare_manager'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </article>
</section>

<section aria-labelledby="chart-title">
    <h2 id="chart-title"><?= htmlspecialchars(\App\Core\Locale::text('confirmed_by_day'), ENT_QUOTES, 'UTF-8') ?></h2>
    <p><?= htmlspecialchars(\App\Core\Locale::text('confirmed_by_departure'), ENT_QUOTES, 'UTF-8') ?></p>
    <?php if ($summary['reservations_confirmees'] === 0): ?>
        <p><?= htmlspecialchars(\App\Core\Locale::text('no_confirmed_period'), ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <div class="dashboard-chart-wrap">
        <svg class="dashboard-chart" viewBox="0 0 <?= (int) $plot['width'] ?> <?= (int) $plot['height'] ?>" role="img" aria-labelledby="chart-title chart-description">
            <desc id="chart-description">Chaque barre représente le nombre de réservations confirmées pour une date de départ entre le <?= htmlspecialchars($dateDebut, ENT_QUOTES, 'UTF-8') ?> et le <?= htmlspecialchars($dateFin, ENT_QUOTES, 'UTF-8') ?>.</desc>
            <?php foreach (array_unique([0, (int) ceil($maxValue / 2), $maxValue]) as $tick): ?>
                <?php $y = $plot['top'] + (($maxValue - $tick) / $maxValue) * ($plot['height'] - $plot['top'] - $plot['bottom']); ?>
                <line x1="<?= (int) $plot['left'] ?>" y1="<?= number_format($y, 2, '.', '') ?>" x2="<?= (int) ($plot['width'] - $plot['right']) ?>" y2="<?= number_format($y, 2, '.', '') ?>" class="chart-gridline"></line>
                <text x="<?= (int) ($plot['left'] - 10) ?>" y="<?= number_format($y + 4, 2, '.', '') ?>" text-anchor="end" class="chart-axis-label"><?= (int) $tick ?></text>
            <?php endforeach; ?>
            <?php foreach ($bars as $bar): ?>
                <rect x="<?= number_format($bar['x'], 2, '.', '') ?>" y="<?= number_format($bar['y'], 2, '.', '') ?>" width="<?= number_format($bar['width'], 2, '.', '') ?>" height="<?= number_format($bar['height'], 2, '.', '') ?>" rx="2" class="chart-bar">
                    <title><?= htmlspecialchars($bar['date'], ENT_QUOTES, 'UTF-8') ?> : <?= (int) $bar['total'] ?> réservation(s) confirmée(s)</title>
                </rect>
            <?php endforeach; ?>
            <?php foreach ($labels as $label): ?>
                <text x="<?= number_format($label['x'], 2, '.', '') ?>" y="<?= (int) ($plot['height'] - 12) ?>" text-anchor="middle" class="chart-axis-label"><?= htmlspecialchars(substr($label['date'], 5), ENT_QUOTES, 'UTF-8') ?></text>
            <?php endforeach; ?>
        </svg>
    </div>
    <div class="table-wrap" role="region" aria-label="Réservations confirmées par jour" tabindex="0">
        <p class="table-scroll-hint">Sur téléphone, faites défiler le tableau horizontalement.</p>
        <table>
            <thead><tr><th><?= htmlspecialchars(\App\Core\Locale::text('departure_date'), ENT_QUOTES, 'UTF-8') ?></th><th><?= htmlspecialchars(\App\Core\Locale::text('confirmed_reservations'), ENT_QUOTES, 'UTF-8') ?></th></tr></thead>
            <tbody>
                <?php foreach ($series as $point): ?>
                    <tr><td><?= htmlspecialchars($point['date'], ENT_QUOTES, 'UTF-8') ?></td><td><?= (int) $point['total'] ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
