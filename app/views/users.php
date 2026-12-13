<h1>Comptes utilisateurs</h1>
<p>La création des comptes est réservée à l’administrateur.</p>

<?php if ($flash !== null): ?>
    <p class="<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if (isset($_GET['created'])): ?>
    <p class="success" role="status">Le compte a été créé.</p>
<?php endif; ?>
<?php if (isset($_GET['updated'])): ?>
    <p class="success" role="status">Le compte a été mis à jour.</p>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>

<section aria-labelledby="create-user-title">
    <h2 id="create-user-title">Créer un compte</h2>
    <form action="/admin/utilisateurs" method="post" autocomplete="off" data-loading>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <label for="nom">Nom</label>
        <input id="nom" name="nom" required maxlength="100" value="<?= htmlspecialchars($old['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <label for="prenom">Prénom</label>
        <input id="prenom" name="prenom" required maxlength="100" value="<?= htmlspecialchars($old['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" required maxlength="254" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <label for="password">Mot de passe temporaire (12 caractères minimum)</label>
        <input id="password" name="password" type="password" required minlength="12" autocomplete="new-password">

        <label for="role">Rôle</label>
        <select id="role" name="role" required>
            <option value="">Choisir un rôle</option>
            <?php foreach ($roles as $roleOption): ?>
                <option value="<?= htmlspecialchars($roleOption['nom'], ENT_QUOTES, 'UTF-8') ?>" <?= ($old['role'] ?? '') === $roleOption['nom'] ? 'selected' : '' ?>><?= htmlspecialchars($roleOption['nom'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Créer le compte</button>
    </form>
</section>

<section aria-labelledby="users-list-title">
    <h2 id="users-list-title">Comptes existants</h2>
    <?php if ($users === []): ?>
        <p role="status">Aucun compte enregistré. Utilisez le formulaire ci-dessus pour créer un compte.</p>
    <?php else: ?>
        <div class="table-wrap" role="region" aria-label="Comptes existants" tabindex="0">
            <p class="table-scroll-hint">Sur téléphone, faites défiler le tableau horizontalement.</p>
            <table>
                <thead><tr><th>Nom</th><th>Prénom</th><th>E-mail</th><th>Rôle et état</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($user['prenom'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <form class="inline-form" action="/admin/utilisateurs/<?= (int) $user['id'] ?>/role" method="post" data-loading>
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <label class="visually-hidden" for="role-<?= (int) $user['id'] ?>">Rôle de <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom'], ENT_QUOTES, 'UTF-8') ?></label>
                                    <select id="role-<?= (int) $user['id'] ?>" name="role">
                                        <?php foreach ($roles as $roleOption): ?>
                                            <option value="<?= htmlspecialchars($roleOption['nom'], ENT_QUOTES, 'UTF-8') ?>" <?= $user['role'] === $roleOption['nom'] ? 'selected' : '' ?>><?= htmlspecialchars($roleOption['nom'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit">Modifier le rôle</button>
                                </form>
                                <form class="inline-form" action="/admin/utilisateurs/<?= (int) $user['id'] ?>/etat" method="post" data-loading>
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <span><?= (int) $user['actif'] === 1 ? 'Actif' : 'Inactif' ?></span>
                                    <button type="submit"><?= (int) $user['actif'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                                </form>
                                <?php if ((int) $user['actif'] === 0 && (int) $user['id'] !== (int) \App\Core\Auth::user()['id']): ?>
                                    <form class="inline-form" action="/admin/utilisateurs/<?= (int) $user['id'] ?>/supprimer-definitivement" method="post" data-loading data-confirm="Supprimer définitivement ce compte ? Les comptes liés à des réservations seront refusés.">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="button-danger" type="submit">Supprimer définitivement</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
