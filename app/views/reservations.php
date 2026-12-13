<h1>Réservations</h1>
<p>Consultez les voyageurs, les départs et les trajets réservés.</p>

<form action="/reservations" method="get" data-debounce-search>
    <?php if ($filters['depart_passe'] === '1'): ?><input type="hidden" name="depart_passe" value="1"><p role="status">Filtre actif : réservations en attente pour un départ déjà passé.</p><?php endif; ?>
    <label for="q">Rechercher un voyageur ou une ville</label>
    <input id="q" name="q" type="search" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, prénom ou ville">

    <label for="statut">Statut</label>
    <select id="statut" name="statut">
        <option value="tous" <?= $filters['statut'] === 'tous' ? 'selected' : '' ?>>Tous les statuts</option>
        <option value="EN_ATTENTE" <?= $filters['statut'] === 'EN_ATTENTE' ? 'selected' : '' ?>>En attente</option>
        <option value="CONFIRMEE" <?= $filters['statut'] === 'CONFIRMEE' ? 'selected' : '' ?>>Confirmée</option>
        <option value="ANNULEE" <?= $filters['statut'] === 'ANNULEE' ? 'selected' : '' ?>>Annulée</option>
    </select>

    <label for="date_debut">Départ à partir du</label>
    <input id="date_debut" name="date_debut" type="date" value="<?= htmlspecialchars($filters['date_debut'], ENT_QUOTES, 'UTF-8') ?>">
    <label for="date_fin">Départ jusqu'au</label>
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
        <option value="date" <?= $filters['sort'] === 'date' ? 'selected' : '' ?>>Date de départ</option>
        <option value="voyageur" <?= $filters['sort'] === 'voyageur' ? 'selected' : '' ?>>Voyageur</option>
        <option value="trajet" <?= $filters['sort'] === 'trajet' ? 'selected' : '' ?>>Trajet</option>
        <option value="montant" <?= $filters['sort'] === 'montant' ? 'selected' : '' ?>>Montant</option>
        <option value="statut" <?= $filters['sort'] === 'statut' ? 'selected' : '' ?>>Statut</option>
    </select>
    <label for="direction">Ordre</label>
    <select id="direction" name="direction">
        <option value="asc" <?= $filters['direction'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
        <option value="desc" <?= $filters['direction'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
    </select>
    <button type="submit">Appliquer</button>
</form>

<?php if ($reservations === []): ?>
    <p role="status">Aucune réservation ne correspond à ces critères. <a href="/reservations">Effacer les filtres</a><?php if ($canCreate): ?> ou <a href="/reservations/nouvelle">créer une réservation</a><?php endif; ?>.</p>
<?php else: ?>
    <div class="table-wrap" role="region" aria-label="Liste des réservations" tabindex="0">
        <p class="table-scroll-hint">Sur téléphone, faites défiler le tableau horizontalement.</p>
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

<?php if ($canCreate): ?><p class="actions-links"><a href="/reservations/nouvelle">Créer une réservation</a></p><?php endif; ?>
