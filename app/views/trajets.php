<h1>Liste des trajets</h1>
<p>Consultez les itinéraires et leurs tarifs.</p>

<form action="/trajets" method="get" data-debounce-search>
    <label for="q">Rechercher une ville</label>
    <input id="q" name="q" type="search" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Départ ou arrivée">
    <label for="actif">État</label>
    <select id="actif" name="actif">
        <option value="tous" <?= $filters['actif'] === 'tous' ? 'selected' : '' ?>>Tous les trajets</option>
        <option value="1" <?= $filters['actif'] === '1' ? 'selected' : '' ?>>Actifs</option>
        <option value="0" <?= $filters['actif'] === '0' ? 'selected' : '' ?>>Inactifs</option>
    </select>
    <label for="sort">Trier par</label>
    <select id="sort" name="sort">
        <option value="depart" <?= $filters['sort'] === 'depart' ? 'selected' : '' ?>>Ville de départ</option>
        <option value="arrivee" <?= $filters['sort'] === 'arrivee' ? 'selected' : '' ?>>Ville d'arrivée</option>
        <option value="tarif" <?= $filters['sort'] === 'tarif' ? 'selected' : '' ?>>Tarif</option>
        <option value="distance" <?= $filters['sort'] === 'distance' ? 'selected' : '' ?>>Distance</option>
    </select>
    <label for="direction">Ordre</label>
    <select id="direction" name="direction">
        <option value="asc" <?= $filters['direction'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
        <option value="desc" <?= $filters['direction'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
    </select>
    <button type="submit">Appliquer</button>
</form>

<?php if ($trajets === []): ?>
    <p>Aucun trajet ne correspond à ces critères.</p>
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
