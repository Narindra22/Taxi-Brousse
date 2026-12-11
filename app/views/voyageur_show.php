<h1>Fiche voyageur</h1>
<?php if (isset($_GET['updated'])): ?><p class="success" role="status">Les informations ont été enregistrées.</p><?php endif; ?>
<dl class="details-list">
    <dt>Nom</dt><dd><?= htmlspecialchars($voyageur['nom'], ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>Prénom</dt><dd><?= htmlspecialchars($voyageur['prenom'], ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>Téléphone</dt><dd><?= htmlspecialchars($voyageur['telephone'], ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>E-mail</dt><dd><?= htmlspecialchars($voyageur['email'] ?? 'Non renseigné', ENT_QUOTES, 'UTF-8') ?></dd>
    <dt>Ajouté le</dt><dd><?= htmlspecialchars($voyageur['cree_le'], ENT_QUOTES, 'UTF-8') ?></dd>
</dl>
<p class="actions-links"><a href="/voyageurs/<?= (int) $voyageur['id'] ?>/modifier">Modifier</a> · <a href="/voyageurs">Retour à la liste</a></p>
