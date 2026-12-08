<h1>Gestion des voyageurs</h1>
<p>Ajoutez un voyageur et retrouvez-le dans la liste enregistrée dans SQLite.</p>

<?php if (isset($_GET['created'])): ?>
    <p class="success" role="status">Le voyageur a été ajouté.</p>
<?php endif; ?>

<section aria-labelledby="form-title">
    <h2 id="form-title">Ajouter un voyageur</h2>
    <form action="/voyageurs" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <label for="nom">Nom</label>
        <input id="nom" name="nom" required maxlength="100" value="<?= htmlspecialchars($old['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($errors['nom'])): ?><p class="error"><?= htmlspecialchars($errors['nom'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <label for="prenom">Prénom</label>
        <input id="prenom" name="prenom" required maxlength="100" value="<?= htmlspecialchars($old['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($errors['prenom'])): ?><p class="error"><?= htmlspecialchars($errors['prenom'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <label for="telephone">Téléphone</label>
        <input id="telephone" name="telephone" required maxlength="25" value="<?= htmlspecialchars($old['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($errors['telephone'])): ?><p class="error"><?= htmlspecialchars($errors['telephone'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <label for="email">E-mail (facultatif)</label>
        <input id="email" name="email" type="email" maxlength="254" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($errors['email'])): ?><p class="error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <button type="submit">Ajouter le voyageur</button>
    </form>
</section>

<section aria-labelledby="list-title">
    <h2 id="list-title">Voyageurs enregistrés (<?= count($voyageurs) ?>)</h2>
    <?php if ($voyageurs === []): ?>
        <p>Aucun voyageur enregistré pour le moment.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nom</th><th>Prénom</th><th>Téléphone</th><th>E-mail</th></tr></thead>
                <tbody>
                    <?php foreach ($voyageurs as $voyageur): ?>
                        <tr>
                            <td><?= htmlspecialchars($voyageur['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($voyageur['prenom'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($voyageur['telephone'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($voyageur['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
