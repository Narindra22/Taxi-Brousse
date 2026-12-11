<h1>Liste des trajets</h1>
<p>Consultez les itinéraires et leurs tarifs.</p>

<?php if ($trajets === []): ?>
    <p>Aucun trajet n'est enregistré pour le moment.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Ville de départ</th>
                    <th>Ville d'arrivée</th>
                    <th>Distance</th>
                    <th>Tarif</th>
                    <th>État</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($trajets as $trajet): ?>
                    <tr>
                        <td><?= htmlspecialchars($trajet['ville_depart'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($trajet['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= $trajet['distance_km'] === null ? 'Non renseignée' : htmlspecialchars((string) $trajet['distance_km'], ENT_QUOTES, 'UTF-8') . ' km' ?></td>
                        <td><?= number_format((int) $trajet['tarif'], 0, ',', ' ') ?> Ar</td>
                        <td><?= (int) $trajet['actif'] === 1 ? 'Actif' : 'Inactif' ?></td>
                        <td><a href="/trajets/<?= (int) $trajet['id'] ?>">Détails</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
