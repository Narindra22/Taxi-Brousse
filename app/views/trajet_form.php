<?php
$isEdit = $trajetId !== null;
$formAction = $isEdit ? '/trajets/' . $trajetId . '/modifier' : '/trajets/nouveau';
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<h1><?= $isEdit ? 'Modifier un trajet' : 'Créer un trajet' ?></h1>
<?php if ($flash !== null): ?>
    <p class="<?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></p>
<?php endif; ?>

<form action="<?= $escape($formAction) ?>" method="post" data-loading>
    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
    <?php if (!$isEdit && $submissionKey !== null): ?><input type="hidden" name="submission_key" value="<?= $escape($submissionKey) ?>"><?php endif; ?>

    <label for="ville_depart">Ville de départ</label>
    <input id="ville_depart" name="ville_depart" required maxlength="100" value="<?= $escape($values['ville_depart']) ?>" <?= isset($errors['ville_depart']) ? 'aria-describedby="ville_depart_error"' : '' ?>>
    <?php if (isset($errors['ville_depart'])): ?><p id="ville_depart_error" class="error" role="alert"><?= $escape($errors['ville_depart']) ?></p><?php endif; ?>

    <label for="ville_arrivee">Ville d’arrivée</label>
    <input id="ville_arrivee" name="ville_arrivee" required maxlength="100" value="<?= $escape($values['ville_arrivee']) ?>" <?= isset($errors['ville_arrivee']) ? 'aria-describedby="ville_arrivee_error"' : '' ?>>
    <?php if (isset($errors['ville_arrivee'])): ?><p id="ville_arrivee_error" class="error" role="alert"><?= $escape($errors['ville_arrivee']) ?></p><?php endif; ?>

    <label for="distance_km">Distance en kilomètres (facultative)</label>
    <input id="distance_km" name="distance_km" type="number" min="0" step="any" value="<?= $escape($values['distance_km']) ?>" <?= isset($errors['distance_km']) ? 'aria-describedby="distance_km_error"' : '' ?>>
    <?php if (isset($errors['distance_km'])): ?><p id="distance_km_error" class="error" role="alert"><?= $escape($errors['distance_km']) ?></p><?php endif; ?>

    <label for="duree_estimee_minutes">Durée estimée en minutes (facultative)</label>
    <input id="duree_estimee_minutes" name="duree_estimee_minutes" type="number" min="1" step="1" value="<?= $escape($values['duree_estimee_minutes']) ?>" <?= isset($errors['duree_estimee_minutes']) ? 'aria-describedby="duree_estimee_minutes_error"' : '' ?>>
    <?php if (isset($errors['duree_estimee_minutes'])): ?><p id="duree_estimee_minutes_error" class="error" role="alert"><?= $escape($errors['duree_estimee_minutes']) ?></p><?php endif; ?>

    <label for="tarif">Tarif par place (ariary)</label>
    <input id="tarif" name="tarif" type="number" min="0" step="1" required value="<?= $escape($values['tarif']) ?>" <?= isset($errors['tarif']) ? 'aria-describedby="tarif_error"' : '' ?>>
    <?php if (isset($errors['tarif'])): ?><p id="tarif_error" class="error" role="alert"><?= $escape($errors['tarif']) ?></p><?php endif; ?>

    <label><input type="checkbox" name="actif" value="1" <?= $values['actif'] === '1' ? 'checked' : '' ?>> Trajet actif et disponible à la réservation</label>

    <button type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le trajet' ?></button>
</form>
