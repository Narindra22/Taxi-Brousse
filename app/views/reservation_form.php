<h1>Créer une réservation</h1>

<?php if ($flash !== null): ?>
    <p class="success" role="status"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($voyageurs === []): ?>
    <p>Aucun voyageur n'est enregistré. Ajoutez-en un avant de créer une réservation.</p>
<?php endif; ?>
<?php if ($departs === []): ?>
    <p>Aucun départ futur programmé avec des places disponibles.</p>
<?php endif; ?>

<form action="/reservations/nouvelle" method="post" data-loading>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

    <label for="voyageur_id">Voyageur</label>
    <select id="voyageur_id" name="voyageur_id" required <?= isset($errors['voyageur_id']) ? 'aria-describedby="voyageur_id_error"' : '' ?>>
        <option value="">Choisir un voyageur</option>
        <?php foreach ($voyageurs as $voyageur): ?>
            <?php $voyageurLabel = $voyageur['prenom'] . ' ' . $voyageur['nom'] . ' — ' . $voyageur['telephone']; ?>
            <option value="<?= (int) $voyageur['id'] ?>" <?= $values['voyageur_id'] === (string) $voyageur['id'] ? 'selected' : '' ?>><?= htmlspecialchars($voyageurLabel, ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['voyageur_id'])): ?><p id="voyageur_id_error" class="error" role="alert"><?= htmlspecialchars($errors['voyageur_id'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <label for="depart_id">Départ programmé</label>
    <select id="depart_id" name="depart_id" required <?= isset($errors['depart_id']) ? 'aria-describedby="depart_id_error"' : '' ?>>
        <option value="">Choisir un départ</option>
        <?php foreach ($departs as $depart): ?>
            <?php
            $vehicule = trim(($depart['marque'] ?? '') . ' ' . ($depart['modele'] ?? ''));
            if ($vehicule !== '') {
                $vehicule .= ' — ';
            }
            $vehicule .= $depart['immatriculation'];
            $label = $depart['ville_depart'] . ' → ' . $depart['ville_arrivee']
                . ' — ' . $depart['date_heure_depart']
                . ' — ' . $vehicule
                . ' — ' . $depart['places_disponibles'] . ' place(s), '
                . number_format((int) $depart['tarif'], 0, ',', ' ') . ' Ar/place';
            ?>
            <option value="<?= (int) $depart['id'] ?>" <?= $values['depart_id'] === (string) $depart['id'] ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['depart_id'])): ?><p id="depart_id_error" class="error" role="alert"><?= htmlspecialchars($errors['depart_id'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <label for="nombre_places">Nombre de places</label>
    <input id="nombre_places" name="nombre_places" type="number" min="1" step="1" required value="<?= htmlspecialchars($values['nombre_places'], ENT_QUOTES, 'UTF-8') ?>" <?= isset($errors['nombre_places']) ? 'aria-describedby="nombre_places_error"' : '' ?>>
    <?php if (isset($errors['nombre_places'])): ?><p id="nombre_places_error" class="error" role="alert"><?= htmlspecialchars($errors['nombre_places'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <button type="submit" <?= $voyageurs === [] || $departs === [] ? 'disabled' : '' ?>>Enregistrer la réservation</button>
</form>
