<h1>Fiche voyageur</h1>
<?php if ((int) ($voyageur['actif'] ?? 1) === 0): ?><p class="error" role="status">Ce voyageur est désactivé.</p><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><p class="success" role="status">Les informations ont été enregistrées.</p><?php endif; ?>
<dl class="details-list">
    <dt>Nom</dt><dd><?= htmlspecialchars($voyageur['nom'], ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>Prénom</dt><dd><?= htmlspecialchars($voyageur['prenom'], ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>Téléphone</dt><dd><?= htmlspecialchars($voyageur['telephone'], ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>E-mail</dt><dd><?= htmlspecialchars($voyageur['email'] ?? 'Non renseigné', ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>Ajouté le</dt><dd><?= htmlspecialchars($voyageur['cree_le'], ENT_QUOTES, 'UTF-8') ?></dd>
</dl>
<p class="actions-links"><?php if ((int) ($voyageur['actif'] ?? 1) === 1): ?><a href="/voyageurs/<?= (int) $voyageur['id'] ?>/modifier">Modifier</a> · <?php endif; ?><a href="<?= htmlspecialchars(\App\Core\Navigation::listUrl('voyageurs', '/voyageurs' . (!empty($isAdmin) ? '?inactifs=1' : '')), ENT_QUOTES, 'UTF-8') ?>">Retour à la liste</a></p>
