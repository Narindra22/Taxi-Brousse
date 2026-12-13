<h1>Tableau de bord</h1>
<p>Activité des départs et réservations selon la date de départ.</p>

<?php foreach ($errors as $error): ?>
    <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>

<form action="/tableau-de-bord" method="get" class="dashboard-filters">
    <div>
        <label for="date_debut">Du</label>
        <input id="date_debut" name="date_debut" type="date" required value="<?= htmlspecialchars($dateDebut, ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <div>
        <label for="date_fin">Au</label>
        <input id="date_fin" name="date_fin" type="date" required value="<?= htmlspecialchars($dateFin, ENT_QUOTES, 'UTF-8') ?>">
    </div>
    <button type="submit">Afficher la période</button>
</form>

<section class="dashboard-metrics" aria-label="Indicateurs de la période">
    <article class="metric-card">
        <h2>Départs aujourd’hui</h2>
        <p class="metric-value"><?= (int) $departuresToday ?></p>
        <a href="/departs?date_debut=<?= rawurlencode($today) ?>&amp;date_fin=<?= rawurlencode($today) ?>&amp;statut=PROGRAMME&amp;sort=date&amp;direction=asc">Voir les départs programmés</a>
    </article>
    <article class="metric-card">
        <h2>Revenus confirmés</h2>
        <p class="metric-value"><?= number_format($summary['revenus_confirmes'], 0, ',', ' ') ?> Ar</p>
        <?php if ($canViewReservations): ?>
            <a href="/reservations?statut=CONFIRMEE&amp;date_debut=<?= rawurlencode($dateDebut) ?>&amp;date_fin=<?= rawurlencode($dateFin) ?>&amp;sort=date&amp;direction=desc">Comparer avec les réservations confirmées</a>
        <?php else: ?>
            <p>Liste de comparaison accessible au gestionnaire.</p>
        <?php endif; ?>
    </article>
    <article class="metric-card">
        <h2>Réservations en attente</h2>
        <p class="metric-value"><?= (int) $summary['reservations_en_attente'] ?></p>
        <?php if ($canViewReservations): ?>
            <a href="/reservations?statut=EN_ATTENTE&amp;date_debut=<?= rawurlencode($dateDebut) ?>&amp;date_fin=<?= rawurlencode($dateFin) ?>&amp;sort=date&amp;direction=desc">Voir les réservations en attente</a>
        <?php else: ?>
            <p>Liste de comparaison accessible au gestionnaire.</p>
        <?php endif; ?>
    </article>
</section>

<section aria-labelledby="chart-title">
    <h2 id="chart-title">Réservations confirmées par jour</h2>
    <p>Nombre de réservations confirmées, regroupées par date de départ.</p>
    <?php if ($summary['reservations_confirmees'] === 0): ?>
        <p>Aucune réservation confirmée sur cette période.</p>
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
            <thead><tr><th>Date de départ</th><th>Réservations confirmées</th></tr></thead>
            <tbody>
                <?php foreach ($series as $point): ?>
                    <tr><td><?= htmlspecialchars($point['date'], ENT_QUOTES, 'UTF-8') ?></td><td><?= (int) $point['total'] ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
