<h1>Mot de passe oublié</h1>
<p>Indiquez l’adresse e-mail de votre compte. Le message affiché ne révèle pas si le compte existe.</p>
<?php if ($message): ?><p class="success" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>
<form method="post" action="/mot-de-passe-oublie" data-loading>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <label for="email">Adresse e-mail</label><input id="email" name="email" type="email" maxlength="254" required autocomplete="email">
    <button type="submit">Recevoir un lien</button>
</form>
