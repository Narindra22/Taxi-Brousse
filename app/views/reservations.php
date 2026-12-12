<h1>Réservations</h1>
<p>Consultez les voyageurs, les départs et les trajets réservés.</p>

<?php if ($reservations === []): ?>
    <p>Aucune réservation n'est enregistrée pour le moment.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Voyageur</th>
                    <th>Trajet</th>
                    <th>Départ</th>
                    <th>Places</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <?php
                    $statusLabels = [
                        'EN_ATTENTE' => 'En attente',
                        'CONFIRMEE' => 'Confirmée',
                        'ANNULEE' => 'Annulée',
                    ];
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($reservation['voyageur_prenom'] . ' ' . $reservation['voyageur_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($reservation['ville_depart'] . ' → ' . $reservation['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($reservation['date_heure_depart'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $reservation['nombre_places'] ?></td>
                        <td><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</td>
                        <td><?= htmlspecialchars($statusLabels[$reservation['statut']] ?? $reservation['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><a href="/reservations/<?= (int) $reservation['id'] ?>">Détails</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<p class="actions-links"><a href="/reservations/nouvelle">Créer une réservation</a></p>
