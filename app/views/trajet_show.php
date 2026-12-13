<h1>Fiche du trajet</h1>
<dl class="details-list">
    <dt>Ville de départ</dt><dd><?= htmlspecialchars($trajet['ville_depart'], ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>Ville d'arrivée</dt><dd><?= htmlspecialchars($trajet['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>Distance</dt><dd><?= $trajet['distance_km'] === null ? 'Non renseignée' : htmlspecialchars((string) $trajet['distance_km'], ENT_QUOTES, 'UTF-8') . ' km' ?></dd>
    <dt>Durée estimée</dt><dd><?= $trajet['duree_estimee_minutes'] === null ? 'Non renseignée' : (int) $trajet['duree_estimee_minutes'] . ' min' ?></dd>
    <dt>Tarif</dt><dd><?= number_format((int) $trajet['tarif'], 0, ',', ' ') ?> Ar</dd>
    <dt>État</dt><dd><?= (int) $trajet['actif'] === 1 ? 'Actif' : 'Inactif' ?></dd>
</dl>

<section aria-labelledby="departs-title">
    <h2 id="departs-title">Départs associés</h2>
    <?php if ($departs === []): ?>
        <p>Aucun départ n'est encore programmé pour ce trajet.</p>
    <?php else: ?>
        <div class="table-wrap" role="region" aria-label="Départs associés à ce trajet" tabindex="0">
            <p class="table-scroll-hint">Sur téléphone, faites défiler le tableau horizontalement.</p>
            <table>
                <thead>
                    <tr><th>Date</th><th>Heure</th><th>Véhicule</th><th>Statut</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($departs as $depart): ?>
                        <?php
                        $vehicule = array_filter([
                            $depart['marque'],
                            $depart['modele'],
                            $depart['immatriculation'],
                        ], static fn ($value): bool => $value !== null && $value !== '');
                        $statuts = [
                            'PROGRAMME' => 'Programmé',
                            'ANNULE' => 'Annulé',
                            'TERMINE' => 'Terminé',
                        ];
                        ?>
                        <tr>
                            <td><?= htmlspecialchars(substr($depart['date_heure_depart'], 0, 10), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(substr($depart['date_heure_depart'], 11, 5), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(implode(' — ', $vehicule), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($statuts[$depart['statut']] ?? $depart['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<p class="actions-links"><a href="<?= htmlspecialchars(\App\Core\Navigation::listUrl('trajets', '/trajets'), ENT_QUOTES, 'UTF-8') ?>">Retour à la liste des trajets</a></p>
