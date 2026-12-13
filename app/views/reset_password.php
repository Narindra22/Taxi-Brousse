<h1>Réinitialiser le mot de passe</h1>
<?php if ($done): ?><p class="success" role="status">Mot de passe modifié. Vous pouvez maintenant vous connecter.</p><a href="/connexion">Connexion</a>
<?php else: ?>
    <?php foreach ($errors as $error): ?><p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>
    <form method="post" action="/reinitialiser-mot-de-passe" autocomplete="off" data-loading>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
        <label for="password">Nouveau mot de passe (12 caractères minimum)</label><input id="password" name="password" type="password" minlength="12" required autocomplete="new-password">
        <label for="password_confirmation">Confirmer le mot de passe</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" required autocomplete="new-password">
        <button type="submit">Modifier le mot de passe</button>
    </form>
<?php endif; ?>
