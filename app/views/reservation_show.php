<h1>Fiche réservation #<?= (int) $reservation['id'] ?></h1>

<?php if ($flash !== null): ?>
    <p class="<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="<?= $flash['type'] === 'success' ? 'status' : 'alert' ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<section aria-labelledby="reservation-info-title">
    <h2 id="reservation-info-title">Réservation</h2>
    <?php $statusLabels = ['EN_ATTENTE' => 'En attente', 'CONFIRMEE' => 'Confirmée', 'ANNULEE' => 'Annulée']; ?>
    <dl class="details-list">
        <dt>Statut</dt><dd><?= htmlspecialchars($statusLabels[$reservation['statut']] ?? $reservation['statut'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Nombre de places</dt><dd><?= (int) $reservation['nombre_places'] ?></dd>
        <dt>Montant total</dt><dd><?= number_format((int) $reservation['montant_total'], 0, ',', ' ') ?> Ar</dd>
        <dt>Enregistrée le</dt><dd><?= htmlspecialchars($reservation['cree_le'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Enregistrée par</dt><dd><?= htmlspecialchars($reservation['utilisateur_prenom'] . ' ' . $reservation['utilisateur_nom'], ENT_QUOTES, 'UTF-8') ?></dd>
    </dl>
</section>

<section aria-labelledby="status-history-title">
    <h2 id="status-history-title">Historique des statuts</h2>
    <?php if ($statusHistory === []): ?>
        <p>Aucun changement de statut n’a encore été enregistré.</p>
    <?php else: ?>
        <div class="table-wrap" role="region" aria-label="Historique des statuts de la réservation" tabindex="0">
            <table>
                <thead>
                    <tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th><th>Compte</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($statusHistory as $change): ?>
                        <?php $oldLabel = $statusLabels[$change['old_status']] ?? $change['old_status']; ?>
                        <?php $newLabel = $statusLabels[$change['new_status']] ?? $change['new_status']; ?>
                        <?php $actorName = $change['actor_user_id'] === null
                            ? 'Compte supprimé'
                            : $change['actor_prenom'] . ' ' . $change['actor_nom']; ?>
                        <tr>
                            <td><?= htmlspecialchars($change['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($oldLabel, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($newLabel, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= htmlspecialchars($actorName, ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($change['actor_email'] !== null): ?>
                                    <br><small><?= htmlspecialchars($change['actor_email'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section aria-labelledby="voyageur-title">
    <h2 id="voyageur-title">Voyageur</h2>
    <dl class="details-list">
        <dt>Nom</dt><dd><?= htmlspecialchars($reservation['voyageur_nom'] . ' ' . $reservation['voyageur_prenom'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Téléphone</dt><dd><?= htmlspecialchars($reservation['voyageur_telephone'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>E-mail</dt><dd><?= htmlspecialchars($reservation['voyageur_email'] ?? 'Non renseigné', ENT_QUOTES, 'UTF-8') ?></dd>
    </dl>
</section>

<section aria-labelledby="depart-title">
    <h2 id="depart-title">Départ et trajet</h2>
    <dl class="details-list">
        <dt>Trajet</dt><dd><?= htmlspecialchars($reservation['ville_depart'] . ' → ' . $reservation['ville_arrivee'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Date et heure</dt><dd><?= htmlspecialchars($reservation['date_heure_depart'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Statut du départ</dt><dd><?= htmlspecialchars($reservation['depart_statut'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Distance</dt><dd><?= $reservation['distance_km'] === null ? 'Non renseignée' : htmlspecialchars((string) $reservation['distance_km'], ENT_QUOTES, 'UTF-8') . ' km' ?></dd>
        <dt>Durée estimée</dt><dd><?= $reservation['duree_estimee_minutes'] === null ? 'Non renseignée' : (int) $reservation['duree_estimee_minutes'] . ' min' ?></dd>
        <dt>Tarif par place</dt><dd><?= number_format((int) $reservation['tarif_unitaire'], 0, ',', ' ') ?> Ar</dd>
        <dt>Véhicule</dt><dd><?= htmlspecialchars(trim(implode(' — ', array_filter([$reservation['marque'], $reservation['modele'], $reservation['immatriculation']]))), ENT_QUOTES, 'UTF-8') ?></dd>
    </dl>
</section>

<?php $currentUser = \App\Core\Auth::user(); ?>
<?php
$canCancel = $reservation['statut'] !== 'ANNULEE'
    && (
        ($currentUser['role'] ?? '') === 'GESTIONNAIRE'
        || (
            ($currentUser['role'] ?? '') === 'UTILISATEUR'
            && (int) $reservation['utilisateur_id'] === (int) $currentUser['id']
        )
    );
?>
<?php if (($currentUser['role'] ?? '') === 'GESTIONNAIRE' && $reservation['statut'] === 'EN_ATTENTE'): ?>
    <section aria-labelledby="status-title">
        <h2 id="status-title">Mettre à jour le statut</h2>
        <form action="/reservations/<?= (int) $reservation['id'] ?>/statut" method="post" data-loading>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($reservation['statut'] === 'EN_ATTENTE'): ?>
                <button type="submit" name="statut" value="CONFIRMEE">Confirmer</button>
            <?php endif; ?>
        </form>
    </section>
<?php endif; ?>

<?php if ($canCancel): ?>
    <form action="/reservations/<?= (int) $reservation['id'] ?>/annuler" method="post" data-loading data-confirm="Confirmer l’annulation de cette réservation ? Les places seront libérées.">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Annuler</button>
    </form>
<?php endif; ?>

<p class="actions-links"><a href="<?= htmlspecialchars(\App\Core\Navigation::listUrl('reservations', '/reservations'), ENT_QUOTES, 'UTF-8') ?>">Retour à la liste des réservations</a></p>
