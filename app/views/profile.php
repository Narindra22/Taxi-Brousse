<h1>Mon profil</h1>
<p>Modifiez les informations de votre compte. Le rôle est géré séparément par l’administrateur.</p>
<?php if (empty(\App\Core\Auth::user()['email_verified_at'])): ?><p class="error" role="status">Adresse e-mail non vérifiée. <a href="/verifier-email">Vérifier l’adresse</a></p><?php endif; ?>

<?php if ($flash !== null): ?>
    <p class="<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>

<section aria-labelledby="profile-title">
    <h2 id="profile-title">Informations personnelles</h2>
    <form action="/profil" method="post" autocomplete="on" data-loading>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <label for="nom">Nom</label>
        <input id="nom" name="nom" required maxlength="100" value="<?= htmlspecialchars($values['nom'], ENT_QUOTES, 'UTF-8') ?>" autocomplete="family-name">

        <label for="prenom">Prénom</label>
        <input id="prenom" name="prenom" required maxlength="100" value="<?= htmlspecialchars($values['prenom'], ENT_QUOTES, 'UTF-8') ?>" autocomplete="given-name">

        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" required maxlength="254" value="<?= htmlspecialchars($values['email'], ENT_QUOTES, 'UTF-8') ?>" autocomplete="email">

        <button type="submit">Enregistrer le profil</button>
    </form>
</section>

<section aria-labelledby="password-title">
    <h2 id="password-title">Changer le mot de passe</h2>
    <form action="/profil/mot-de-passe" method="post" autocomplete="off" data-loading>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <label for="current_password">Mot de passe actuel</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password">

        <label for="new_password">Nouveau mot de passe (12 caractères minimum)</label>
        <input id="new_password" name="new_password" type="password" required minlength="12" autocomplete="new-password">

        <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" autocomplete="new-password">

        <button type="submit">Modifier le mot de passe</button>
    </form>
</section>
