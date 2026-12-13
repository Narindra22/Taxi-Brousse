<h1>Journal d’audit</h1>
<p>Événements récents liés à la sécurité et à la gestion des comptes.</p>
<form method="get" action="/admin/journal">
<label for="action">Action</label><input id="action" name="action" value="<?= htmlspecialchars($filters['action'], ENT_QUOTES, 'UTF-8') ?>">
<label for="user">Utilisateur (ID ou e-mail)</label><input id="user" name="user" value="<?= htmlspecialchars($filters['user'], ENT_QUOTES, 'UTF-8') ?>">
<label for="from">Depuis</label><input id="from" name="from" type="date" value="<?= htmlspecialchars($filters['from'], ENT_QUOTES, 'UTF-8') ?>">
<label for="to">Jusqu’au</label><input id="to" name="to" type="date" value="<?= htmlspecialchars($filters['to'], ENT_QUOTES, 'UTF-8') ?>">
<button type="submit">Filtrer</button></form>
<?php if ($entries === []): ?><p>Aucun événement enregistré.</p><?php else: ?>
<div class="table-wrapper"><table><thead><tr><th>Date</th><th>Compte</th><th>Action</th><th>Cible</th><th>Détails</th></tr></thead><tbody>
<?php foreach ($entries as $entry): ?><tr><td><?= htmlspecialchars($entry['created_at'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars(trim(($entry['prenom'] ?? '') . ' ' . ($entry['nom'] ?? '')) ?: 'Compte supprimé', ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($entry['action'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars(($entry['target_type'] ?? '') . ' #' . ($entry['target_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($entry['details'] ?? '', ENT_QUOTES, 'UTF-8') ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if ($pages > 1): ?><nav aria-label="Pages du journal"><?php for ($p = 1; $p <= $pages; $p++): $params = $filters; $params['page'] = $p; ?><a href="/admin/journal?<?= htmlspecialchars(http_build_query($params), ENT_QUOTES, 'UTF-8') ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a> <?php endfor; ?></nav><?php endif; ?>
<?php endif; ?>
