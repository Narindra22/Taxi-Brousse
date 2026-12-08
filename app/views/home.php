<h1>Bienvenue sur votre projet Flight</h1>
<p>L'architecture MVC est opérationnelle.</p>

<h2>Utilisateurs d'exemple :</h2>
<ul>
    <?php foreach ($users as $user): ?>
        <li><?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></li>
    <?php endforeach; ?>
</ul>
