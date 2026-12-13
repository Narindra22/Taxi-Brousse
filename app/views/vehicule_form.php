<h1><?= $vehiculeId === null ? 'Ajouter un véhicule' : 'Modifier un véhicule' ?></h1>
<form action="<?= $vehiculeId === null ? '/vehicules/nouveau' : '/vehicules/' . $vehiculeId . '/modifier' ?>" method="post" data-loading>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($vehiculeId === null && $submissionKey !== null): ?><input type="hidden" name="submission_key" value="<?= htmlspecialchars($submissionKey, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>

    <label for="immatriculation">Immatriculation</label>
    <input id="immatriculation" name="immatriculation" required maxlength="20" value="<?= htmlspecialchars($values['immatriculation'], ENT_QUOTES, 'UTF-8') ?>">
    <?php if (isset($errors['immatriculation'])): ?><p class="error" role="alert"><?= htmlspecialchars($errors['immatriculation'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <label for="marque">Marque (facultatif)</label>
    <input id="marque" name="marque" maxlength="100" value="<?= htmlspecialchars($values['marque'], ENT_QUOTES, 'UTF-8') ?>">
    <?php if (isset($errors['marque'])): ?><p class="error" role="alert"><?= htmlspecialchars($errors['marque'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <label for="modele">Modèle (facultatif)</label>
    <input id="modele" name="modele" maxlength="100" value="<?= htmlspecialchars($values['modele'], ENT_QUOTES, 'UTF-8') ?>">
    <?php if (isset($errors['modele'])): ?><p class="error" role="alert"><?= htmlspecialchars($errors['modele'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <label for="capacite">Capacité (places)</label>
    <input id="capacite" name="capacite" type="number" min="1" step="1" required value="<?= htmlspecialchars($values['capacite'], ENT_QUOTES, 'UTF-8') ?>">
    <?php if (isset($errors['capacite'])): ?><p class="error" role="alert"><?= htmlspecialchars($errors['capacite'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <label for="statut">Statut</label>
    <select id="statut" name="statut" required <?= isset($errors['statut']) ? 'aria-describedby="statut_error"' : '' ?>>
        <option value="DISPONIBLE" <?= $values['statut'] === 'DISPONIBLE' ? 'selected' : '' ?>>Disponible</option>
        <option value="EN_MAINTENANCE" <?= $values['statut'] === 'EN_MAINTENANCE' ? 'selected' : '' ?>>En maintenance</option>
        <option value="INACTIF" <?= $values['statut'] === 'INACTIF' ? 'selected' : '' ?>>Inactif</option>
    </select>
    <?php if (isset($errors['statut'])): ?><p id="statut_error" class="error" role="alert"><?= htmlspecialchars($errors['statut'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <button type="submit">Enregistrer</button>
    <a href="<?= htmlspecialchars(\App\Core\Navigation::listUrl('vehicules', '/vehicules'), ENT_QUOTES, 'UTF-8') ?>">Annuler</a>
</form>
