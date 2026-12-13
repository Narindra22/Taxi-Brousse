<h1>Liste des trajets</h1>
<p>Consultez les itinéraires et leurs tarifs.</p>

<?php if ($flash !== null): ?>
    <p class="<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form action="/trajets" method="get" data-debounce-search>
    <label for="q">Rechercher une ville</label>
    <input id="q" name="q" type="search" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Départ ou arrivée">
    <?php if ($canManage): ?>
        <label for="actif">État</label>
        <select id="actif" name="actif">
            <option value="tous" <?= $filters['actif'] === 'tous' ? 'selected' : '' ?>>Tous les trajets</option>
            <option value="1" <?= $filters['actif'] === '1' ? 'selected' : '' ?>>Actifs</option>
            <option value="0" <?= $filters['actif'] === '0' ? 'selected' : '' ?>>Désactivés</option>
        </select>
    <?php else: ?>
        <input type="hidden" name="actif" value="1">
    <?php endif; ?>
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
    <p role="status">Aucun trajet ne correspond à ces critères. <a href="/trajets">Effacer les filtres</a><?php if ($canManage): ?> ou <a href="/trajets/nouveau">créer un trajet</a><?php endif; ?>.</p>
<?php else: ?>
    <div class="table-wrap" role="region" aria-label="Liste des trajets" tabindex="0">
        <p class="table-scroll-hint">Sur téléphone, faites défiler le tableau horizontalement.</p>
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
                        <td class="actions">
                            <a href="/trajets/<?= (int) $trajet['id'] ?>">Détails</a>
                            <?php if ($canManage): ?>
                                <a href="/trajets/<?= (int) $trajet['id'] ?>/modifier">Modifier</a>
                                <form action="/trajets/<?= (int) $trajet['id'] ?>/etat" method="post" data-loading>
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="actif" value="<?= (int) $trajet['actif'] === 1 ? '0' : '1' ?>">
                                    <button type="submit"><?= (int) $trajet['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?></button>
                                </form>
                            <?php endif; ?>
                            <?php if ($isAdmin && (int) $trajet['actif'] === 0): ?>
                                <form action="/admin/trajets/<?= (int) $trajet['id'] ?>/supprimer-definitivement" method="post" data-loading data-confirm="Supprimer définitivement ce trajet ?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="button-danger" type="submit">Supprimer définitivement</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
