<h1>Départs</h1>
<p>Recherchez et triez les départs programmés, annulés ou terminés.</p>

<?php if ($flash !== null): ?>
    <p class="<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form action="/departs" method="get" data-debounce-search>
    <?php if ($filters['places_faibles'] === '1'): ?><input type="hidden" name="places_faibles" value="1"><p role="status">Filtre actif : départs programmés avec 2 places disponibles ou moins.</p><?php endif; ?>
    <label for="q">Rechercher une ville</label>
    <input id="q" name="q" type="search" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Départ ou arrivée">

    <label for="statut">Statut</label>
    <select id="statut" name="statut">
        <option value="tous" <?= $filters['statut'] === 'tous' ? 'selected' : '' ?>>Tous les statuts</option>
        <option value="PROGRAMME" <?= $filters['statut'] === 'PROGRAMME' ? 'selected' : '' ?>>Programmé</option>
        <option value="ANNULE" <?= $filters['statut'] === 'ANNULE' ? 'selected' : '' ?>>Annulé</option>
        <option value="TERMINE" <?= $filters['statut'] === 'TERMINE' ? 'selected' : '' ?>>Terminé</option>
    </select>

    <label for="date_debut">À partir du</label>
    <input id="date_debut" name="date_debut" type="date" value="<?= htmlspecialchars($filters['date_debut'], ENT_QUOTES, 'UTF-8') ?>">
    <label for="date_fin">Jusqu'au</label>
    <input id="date_fin" name="date_fin" type="date" value="<?= htmlspecialchars($filters['date_fin'], ENT_QUOTES, 'UTF-8') ?>">

    <label for="trajet_id">Trajet</label>
    <select id="trajet_id" name="trajet_id">
        <option value="0">Tous les trajets</option>
        <?php foreach ($trajets as $trajet): ?>
            <option value="<?= (int) $trajet['id'] ?>" <?= $filters['trajet_id'] === (int) $trajet['id'] ? 'selected' : '' ?>><?= htmlspecialchars($trajet['libelle'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>

    <label for="sort">Trier par</label>
    <select id="sort" name="sort">
        <option value="date" <?= $filters['sort'] === 'date' ? 'selected' : '' ?>>Date</option>
        <option value="depart" <?= $filters['sort'] === 'depart' ? 'selected' : '' ?>>Ville de départ</option>
        <option value="arrivee" <?= $filters['sort'] === 'arrivee' ? 'selected' : '' ?>>Ville d'arrivée</option>
        <option value="statut" <?= $filters['sort'] === 'statut' ? 'selected' : '' ?>>Statut</option>
        <option value="vehicule" <?= $filters['sort'] === 'vehicule' ? 'selected' : '' ?>>Véhicule</option>
    </select>
    <label for="direction">Ordre</label>
    <select id="direction" name="direction">
        <option value="asc" <?= $filters['direction'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
        <option value="desc" <?= $filters['direction'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
    </select>
    <button type="submit">Appliquer</button>
</form>

<?php if ($departs === []): ?>
    <p role="status">Aucun départ ne correspond à ces critères. <a href="/departs">Effacer les filtres</a><?php if ($canManage): ?> ou <a href="/departs/nouveau">programmer un départ</a><?php endif; ?>.</p>
<?php else: ?>
    <?php $currentUser = \App\Core\Auth::user(); ?>
    <div class="table-wrap" role="region" aria-label="Liste des départs" tabindex="0">
        <p class="table-scroll-hint">Sur téléphone, faites défiler le tableau horizontalement.</p>
        <table>
            <thead>
                <tr><th>Date et heure</th><th>Trajet</th><th>Véhicule</th><th>Statut</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($departs as $depart): ?>
                    <?php $vehicle = trim(implode(' — ', array_filter([$depart['marque'], $depart['modele'], $depart['immatriculation']]))); ?>
                    <tr>
                        <td><?= htmlspecialchars($depart['date_heure_depart'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><a href="/trajets/<?= (int) $depart['trajet_id'] ?>"><?= htmlspecialchars($depart['ville_depart'] . ' → ' . $depart['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?></a></td>
                        <td><?= htmlspecialchars($vehicle, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($depart['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="actions">
                            <?php if ($canManage): ?>
                                <a href="/departs/<?= (int) $depart['id'] ?>/modifier">Modifier</a>
                                <?php if ($depart['statut'] === 'PROGRAMME'): ?>
                                    <form action="/departs/<?= (int) $depart['id'] ?>/annuler" method="post" data-loading data-confirm="Annuler ce départ ? Les réservations existantes seront conservées.">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit">Annuler</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($isAdmin && in_array($depart['statut'], ['ANNULE', 'TERMINE'], true)): ?>
                                <form action="/admin/departs/<?= (int) $depart['id'] ?>/supprimer-definitivement" method="post" data-loading data-confirm="Supprimer définitivement ce départ ? Les départs liés à des réservations seront refusés.">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="button-danger" type="submit">Supprimer définitivement</button>
                                </form>
                            <?php endif; ?>
                            <?php if (!$canManage): ?>—<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
