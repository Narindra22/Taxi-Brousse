<h1>Gestion des véhicules</h1>
<p>Consultez et mettez à jour les véhicules de la flotte.</p>

<?php if ($flash !== null): ?>
    <p class="<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<p><a href="/vehicules/nouveau">Ajouter un véhicule</a></p>
<?php if ($vehicules === []): ?>
    <p role="status">Aucun véhicule n'est enregistré pour le moment. Utilisez « Ajouter un véhicule » pour commencer.</p>
<?php else: ?>
    <div class="table-wrap" role="region" aria-label="Liste des véhicules" tabindex="0">
        <p class="table-scroll-hint">Sur téléphone, faites défiler le tableau horizontalement.</p>
        <table>
            <thead>
                <tr><th>Immatriculation</th><th>Marque</th><th>Modèle</th><th>Capacité</th><th>Statut</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php
                $statusLabels = [
                    'DISPONIBLE' => 'Disponible',
                    'EN_MAINTENANCE' => 'En maintenance',
                    'INACTIF' => 'Inactif',
                ];
                ?>
                <?php foreach ($vehicules as $vehicule): ?>
                    <tr>
                        <td><?= htmlspecialchars($vehicule['immatriculation'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($vehicule['marque'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($vehicule['modele'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $vehicule['capacite'] ?> places</td>
                        <td><?= htmlspecialchars($statusLabels[$vehicule['statut']] ?? $vehicule['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="actions">
                            <a href="/vehicules/<?= (int) $vehicule['id'] ?>/modifier">Modifier</a>
                            <?php if ($vehicule['statut'] !== 'INACTIF'): ?>
                                <form action="/vehicules/<?= (int) $vehicule['id'] ?>/desactiver" method="post" data-loading data-confirm="Désactiver ce véhicule ? Il ne pourra plus être affecté à un départ.">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit">Désactiver</button>
                                </form>
                            <?php elseif ($isAdmin): ?>
                                <form action="/admin/vehicules/<?= (int) $vehicule['id'] ?>/supprimer-definitivement" method="post" data-loading data-confirm="Supprimer définitivement ce véhicule ?">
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
