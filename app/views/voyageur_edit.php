<h1>Modifier le voyageur</h1>
<?php foreach ($errors as $error): ?>
    <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>

<form action="/voyageurs/<?= (int) $voyageur['id'] ?>/modifier" method="post" data-loading>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <label for="nom">Nom</label>
    <input id="nom" name="nom" required maxlength="100" value="<?= htmlspecialchars($values['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>" <?= isset($errors['nom']) ? 'aria-describedby="nom_error"' : '' ?>>
    <?php if (isset($errors['nom'])): ?><p id="nom_error" class="error" role="alert"><?= htmlspecialchars($errors['nom'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <label for="prenom">Prénom</label>
    <input id="prenom" name="prenom" required maxlength="100" value="<?= htmlspecialchars($values['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>" <?= isset($errors['prenom']) ? 'aria-describedby="prenom_error"' : '' ?>>
    <?php if (isset($errors['prenom'])): ?><p id="prenom_error" class="error" role="alert"><?= htmlspecialchars($errors['prenom'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <label for="telephone">Téléphone</label>
    <input id="telephone" name="telephone" required maxlength="25" value="<?= htmlspecialchars($values['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" <?= isset($errors['telephone']) ? 'aria-describedby="telephone_error"' : '' ?>>
    <?php if (isset($errors['telephone'])): ?><p id="telephone_error" class="error" role="alert"><?= htmlspecialchars($errors['telephone'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <label for="email">E-mail (facultatif)</label>
    <input id="email" name="email" type="email" maxlength="254" value="<?= htmlspecialchars($values['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" <?= isset($errors['email']) ? 'aria-describedby="email_error"' : '' ?>>
    <?php if (isset($errors['email'])): ?><p id="email_error" class="error" role="alert"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <button type="submit">Enregistrer</button>
    <a href="/voyageurs/<?= (int) $voyageur['id'] ?>">Annuler</a>
</form>
