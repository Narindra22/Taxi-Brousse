<h1>Gestion des véhicules</h1>
<p>Consultez et mettez à jour les véhicules de la flotte.</p>

<?php if ($flash !== null): ?>
    <p class="<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<p><a href="/vehicules/nouveau">Ajouter un véhicule</a></p>
<?php if ($vehicules === []): ?>
    <p>Aucun véhicule n'est enregistré pour le moment.</p>
<?php else: ?>
    <div class="table-wrap">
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
                        <td><a href="/vehicules/<?= (int) $vehicule['id'] ?>/modifier">Modifier</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
