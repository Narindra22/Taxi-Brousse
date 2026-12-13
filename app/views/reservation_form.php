<?php
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<h1>Créer une réservation</h1>

<?php if ($flash !== null): ?>
    <p class="<?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></p>
<?php endif; ?>

<form action="/reservations/nouvelle" method="post" data-loading>
    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
    <input type="hidden" name="submission_key" value="<?= $escape($submissionKey) ?>">

    <label for="voyageur_id">Voyageur</label>
    <select id="voyageur_id" name="voyageur_id" required <?= isset($errors['voyageur_id']) ? 'aria-describedby="voyageur_id_error"' : '' ?>>
        <option value="">Choisir un voyageur</option>
        <?php foreach ($voyageurs as $voyageur): ?>
            <option value="<?= (int) $voyageur['id'] ?>" <?= $values['voyageur_id'] === (string) $voyageur['id'] ? 'selected' : '' ?>><?= $escape($voyageur['prenom'] . ' ' . $voyageur['nom'] . ' — ' . $voyageur['telephone']) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($errors !== [] && $voyageurs === []): ?><p class="error" role="alert">Ajoutez un voyageur avant de créer une réservation.</p><?php endif; ?>
    <?php if (isset($errors['voyageur_id'])): ?><p id="voyageur_id_error" class="error" role="alert"><?= $escape($errors['voyageur_id']) ?></p><?php endif; ?>

    <label for="depart_id">Départ programmé</label>
    <select id="depart_id" name="depart_id" required <?= isset($errors['depart_id']) ? 'aria-describedby="depart_id_error"' : '' ?>>
        <option value="">Choisir un départ</option>
        <?php foreach ($departs as $depart): ?>
            <?php $vehicle = trim(implode(' ', array_filter([$depart['marque'], $depart['modele'], $depart['immatriculation']]))); ?>
            <?php $label = $depart['ville_depart'] . ' → ' . $depart['ville_arrivee'] . ' — ' . $depart['date_heure_depart'] . ' — ' . $vehicle . ' — ' . $depart['places_disponibles'] . ' places disponibles'; ?>
            <option value="<?= (int) $depart['id'] ?>" <?= $values['depart_id'] === (string) $depart['id'] ? 'selected' : '' ?>><?= $escape($label) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($departs === []): ?><p class="error" role="status">Aucun départ réservable n’est disponible pour le moment.</p><?php endif; ?>
    <?php if (isset($errors['depart_id'])): ?><p id="depart_id_error" class="error" role="alert"><?= $escape($errors['depart_id']) ?></p><?php endif; ?>

    <label for="nombre_places">Nombre de places</label>
    <input id="nombre_places" name="nombre_places" type="number" min="1" step="1" required value="<?= $escape($values['nombre_places']) ?>" <?= isset($errors['nombre_places']) ? 'aria-describedby="nombre_places_error"' : '' ?>>
    <?php if (isset($errors['nombre_places'])): ?><p id="nombre_places_error" class="error" role="alert"><?= $escape($errors['nombre_places']) ?></p><?php endif; ?>
    <?php if (isset($errors['submission'])): ?><p class="error" role="alert"><?= $escape($errors['submission']) ?></p><?php endif; ?>

    <button type="submit">Enregistrer la réservation</button>
</form>
