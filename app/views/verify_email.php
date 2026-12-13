<h1>Vérifier mon adresse e-mail</h1>
<?php if (!empty($flash)): ?><p class="<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
<?php if (!empty($account['pending_email'])): ?><p>Nouvelle adresse en attente : <?= htmlspecialchars($account['pending_email'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<?php if (empty($account['email_verified_at'])): ?>
<p>Les actions privées sont accessibles après confirmation de l’adresse.</p>
<?php if ($token !== ''): ?><form method="post" action="/verifier-email/confirmer" data-loading><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"><button type="submit">Confirmer mon adresse e-mail</button></form><?php endif; ?>
<form method="post" action="/verifier-email/renvoyer" data-loading><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><button type="submit">Envoyer ou renvoyer le lien</button></form>
<?php endif; ?>
