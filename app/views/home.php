<h1>Gestion des voyageurs</h1>
<p>Ajoutez un voyageur et retrouvez-le dans la liste enregistrée dans SQLite.</p>

<?php if ($flash !== null): ?>
    <p class="<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<section aria-labelledby="form-title">
    <h2 id="form-title">Ajouter un voyageur</h2>
    <form action="/voyageurs" method="post" data-loading>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="submission_key" value="<?= htmlspecialchars($submissionKey, ENT_QUOTES, 'UTF-8') ?>">
        <label for="nom">Nom</label>
        <input id="nom" name="nom" required maxlength="100" value="<?= htmlspecialchars($old['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>" <?= isset($errors['nom']) ? 'aria-describedby="nom_error"' : '' ?>>
        <?php if (isset($errors['nom'])): ?><p id="nom_error" class="error" role="alert"><?= htmlspecialchars($errors['nom'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <label for="prenom">Prénom</label>
        <input id="prenom" name="prenom" required maxlength="100" value="<?= htmlspecialchars($old['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>" <?= isset($errors['prenom']) ? 'aria-describedby="prenom_error"' : '' ?>>
        <?php if (isset($errors['prenom'])): ?><p id="prenom_error" class="error" role="alert"><?= htmlspecialchars($errors['prenom'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <label for="telephone">Téléphone</label>
        <input id="telephone" name="telephone" required maxlength="25" value="<?= htmlspecialchars($old['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" <?= isset($errors['telephone']) ? 'aria-describedby="telephone_error"' : '' ?>>
        <?php if (isset($errors['telephone'])): ?><p id="telephone_error" class="error" role="alert"><?= htmlspecialchars($errors['telephone'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <label for="email">E-mail (facultatif)</label>
        <input id="email" name="email" type="email" maxlength="254" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" <?= isset($errors['email']) ? 'aria-describedby="email_error"' : '' ?>>
        <?php if (isset($errors['email'])): ?><p id="email_error" class="error" role="alert"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <button type="submit">Ajouter le voyageur</button>
    </form>
</section>

<section aria-labelledby="list-title">
    <h2 id="list-title">Voyageurs enregistrés (<?= $total ?>)</h2>
    <?php if ($isAdmin): ?>
        <p><a href="<?= $includeInactive ? '/voyageurs' : '/voyageurs?inactifs=1' ?>"><?= $includeInactive ? 'Masquer les voyageurs désactivés' : 'Afficher aussi les voyageurs désactivés' ?></a></p>
    <?php endif; ?>
    <form action="/voyageurs" method="get" data-debounce-search>
        <label for="q">Rechercher un voyageur</label>
        <input id="q" name="q" type="search" value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, prénom, téléphone ou e-mail">
        <?php if ($includeInactive): ?><input type="hidden" name="inactifs" value="1"><?php endif; ?>
        <button type="submit">Rechercher</button>
    </form>
    <?php if ($voyageurs === []): ?>
        <p role="status">Aucun voyageur ne correspond à cette recherche. <a href="/voyageurs">Effacer la recherche</a> ou ajoutez un voyageur avec le formulaire ci-dessus.</p>
    <?php else: ?>
        <div class="table-wrap" role="region" aria-label="Liste des voyageurs et actions" tabindex="0">
            <p class="table-scroll-hint">Sur téléphone, faites défiler le tableau horizontalement.</p>
            <table>
                <thead><tr><th>Nom</th><th>Prénom</th><th>Téléphone</th><th>E-mail</th><?php if ($isAdmin): ?><th>État</th><?php endif; ?><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($voyageurs as $voyageur): ?>
                        <tr>
                            <td><?= htmlspecialchars($voyageur['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($voyageur['prenom'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($voyageur['telephone'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($voyageur['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <?php if ($isAdmin): ?><td><?= (int) $voyageur['actif'] === 1 ? 'Actif' : 'Désactivé' ?></td><?php endif; ?>
                            <td class="actions">
                                <a href="/voyageurs/<?= (int) $voyageur['id'] ?>">Détail</a>
                                <?php if ((int) $voyageur['actif'] === 1): ?>
                                    <a href="/voyageurs/<?= (int) $voyageur['id'] ?>/modifier">Modifier</a>
                                    <form action="/voyageurs/<?= (int) $voyageur['id'] ?>/supprimer" method="post" data-loading data-confirm="Désactiver ce voyageur ?">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="button-danger" type="submit">Désactiver</button>
                                    </form>
                                <?php elseif ($isAdmin): ?>
                                    <form action="/admin/voyageurs/<?= (int) $voyageur['id'] ?>/reactiver" method="post" data-loading>
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit">Réactiver</button>
                                    </form>
                                    <form action="/admin/voyageurs/<?= (int) $voyageur['id'] ?>/supprimer-definitivement" method="post" data-loading data-confirm="Supprimer définitivement ce voyageur ? Cette action est irréversible.">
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
    <?php if ($pages > 1): ?>
        <?php $searchParameter = ($search ?? '') === '' ? '' : '&q=' . rawurlencode($search); ?>
        <?php $inactiveParameter = $includeInactive ? '&inactifs=1' : ''; ?>
        <nav class="pagination" aria-label="Pagination des voyageurs">
            <?php if ($page > 1): ?><a href="/voyageurs?page=<?= $page - 1 ?><?= $searchParameter ?><?= $inactiveParameter ?>">Précédent</a><?php endif; ?>
            <span>Page <?= $page ?> sur <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="/voyageurs?page=<?= $page + 1 ?><?= $searchParameter ?><?= $inactiveParameter ?>">Suivant</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
