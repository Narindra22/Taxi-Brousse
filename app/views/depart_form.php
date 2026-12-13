<?php
$isEdit = $departId !== null;
$formAction = $isEdit ? '/departs/' . $departId . '/modifier' : '/departs/nouveau';
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<h1><?= $isEdit ? 'Modifier un départ' : 'Créer un départ' ?></h1>
<?php if ($flash !== null): ?>
    <p class="success" role="status">✓ <?= $escape($flash['message']) ?></p>
<?php endif; ?>

<form action="<?= $escape($formAction) ?>" method="post" data-loading>
    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
    <?php if (!$isEdit && $submissionKey !== null): ?><input type="hidden" name="submission_key" value="<?= $escape($submissionKey) ?>"><?php endif; ?>

    <label for="trajet_id">Trajet</label>
    <select id="trajet_id" name="trajet_id" required <?= isset($errors['trajet_id']) ? 'aria-describedby="trajet_id_error"' : '' ?>>
        <option value="">Choisir un trajet</option>
        <?php foreach ($trajets as $trajet): ?>
            <?php $trajetLabel = $trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee']; ?>
            <option value="<?= (int) $trajet['id'] ?>" <?= $values['trajet_id'] === (string) $trajet['id'] ? 'selected' : '' ?>><?= $escape($trajetLabel) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['trajet_id'])): ?><p id="trajet_id_error" class="error" role="alert"><?= $escape($errors['trajet_id']) ?></p><?php endif; ?>

    <label for="vehicule_id">Véhicule</label>
    <select id="vehicule_id" name="vehicule_id" required <?= isset($errors['vehicule_id']) ? 'aria-describedby="vehicule_id_error"' : '' ?>>
        <option value="">Choisir un véhicule</option>
        <?php foreach ($vehicules as $vehicule): ?>
            <?php $vehiculeLabel = $vehicule['immatriculation'] . ' — ' . trim(($vehicule['marque'] ?? '') . ' ' . ($vehicule['modele'] ?? '')) . ' (' . $vehicule['capacite'] . ' places, ' . $vehicule['statut'] . ')'; ?>
            <option value="<?= (int) $vehicule['id'] ?>" <?= $values['vehicule_id'] === (string) $vehicule['id'] ? 'selected' : '' ?>><?= $escape($vehiculeLabel) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($vehicules === []): ?><p>Aucun véhicule disponible. Ajoutez ou rendez disponible un véhicule avant de programmer un départ.</p><?php endif; ?>
    <?php if (isset($errors['vehicule_id'])): ?><p id="vehicule_id_error" class="error" role="alert"><?= $escape($errors['vehicule_id']) ?></p><?php endif; ?>

    <label for="date_heure_depart">Date et heure de départ</label>
    <input id="date_heure_depart" name="date_heure_depart" type="datetime-local" required value="<?= $escape($values['date_heure_depart']) ?>" <?= isset($errors['date_heure_depart']) ? 'aria-describedby="date_heure_depart_error"' : '' ?>>
    <?php if (isset($errors['date_heure_depart'])): ?><p id="date_heure_depart_error" class="error" role="alert"><?= $escape($errors['date_heure_depart']) ?></p><?php endif; ?>

    <label for="statut">Statut</label>
    <select id="statut" name="statut" required <?= isset($errors['statut']) ? 'aria-describedby="statut_error"' : '' ?>>
        <?php foreach ($statuses as $status): ?>
            <option value="<?= $escape($status) ?>" <?= $values['statut'] === $status ? 'selected' : '' ?>><?= $escape($status) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (isset($errors['statut'])): ?><p id="statut_error" class="error" role="alert"><?= $escape($errors['statut']) ?></p><?php endif; ?>

    <button type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le départ' ?></button>
</form>
