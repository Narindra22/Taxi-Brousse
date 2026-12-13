<h1>Corbeille</h1>
<p>Éléments désactivés conservés pour protéger l’historique des voyageurs, trajets, départs et réservations. La corbeille n’est pas vidée automatiquement.</p>

<?php if ($flash !== null): ?>
    <p class="<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($items === []): ?>
    <p role="status">La corbeille est vide.</p>
<?php else: ?>
    <div class="table-wrap" role="region" aria-label="Éléments désactivés" tabindex="0">
        <table>
            <thead><tr><th>Type</th><th>Élément</th><th>Détail</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars(\App\Models\Corbeille::label($item['type']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($item['detail'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form class="inline-form" action="/admin/corbeille/<?= rawurlencode($item['type']) ?>/<?= (int) $item['id'] ?>/restaurer" method="post" data-loading>
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit">Restaurer</button>
                            </form>
                            <?php if ($item['type'] !== 'compte' || (int) $item['id'] !== (int) \App\Core\Auth::user()['id']): ?>
                                <form class="inline-form" action="/admin/corbeille/<?= rawurlencode($item['type']) ?>/<?= (int) $item['id'] ?>/supprimer-definitivement" method="post" data-loading data-confirm="Supprimer définitivement cet élément ? Cette action ne peut pas être annulée. Les liens vers les données historiques peuvent bloquer la suppression.">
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
