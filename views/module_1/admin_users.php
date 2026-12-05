<?php
declare(strict_types=1);

/**
 * MODULE 1 — Vue Back Office (style AdminLTE) : administration complète
 * des utilisateurs avec statistiques, création, mise à jour et suppression.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$users   = $users ?? [];
$stats   = $stats ?? ['total' => 0, 'active' => 0, 'admins' => 0, 'professionals' => 0];
$errors  = $errors ?? [];
$old     = $old ?? [];
$success = $success ?? '';

ob_start();
?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= h($success) ?></div>
<?php endif; ?>
<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <strong>Erreurs :</strong>
        <ul class="error-list">
            <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="grid grid-4">
    <div class="stat-card petrol"><div class="stat-label">Utilisateurs</div><div class="stat-value"><?= h($stats['total']) ?></div><span class="stat-icon">&#128101;</span></div>
    <div class="stat-card"><div class="stat-label">Actifs</div><div class="stat-value"><?= h($stats['active']) ?></div><span class="stat-icon">&#9989;</span></div>
    <div class="stat-card anthracite"><div class="stat-label">Administrateurs</div><div class="stat-value"><?= h($stats['admins']) ?></div><span class="stat-icon">&#128274;</span></div>
    <div class="stat-card warning"><div class="stat-label">Professionnels</div><div class="stat-value"><?= h($stats['professionals']) ?></div><span class="stat-icon">&#128136;</span></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><h2>Créer un utilisateur</h2><span class="badge">Back Office</span></div>
        <form id="createUserForm" method="post" action="index.php?action=mod1_admin_users_create" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <div class="form-grid">
                <div class="form-row">
                    <div class="field">
                        <label for="username">Nom d'utilisateur</label>
                        <input type="text" id="username" name="username" value="<?= h($old['username'] ?? '') ?>" required>
                        <span class="field-error" id="cu-username-error"></span>
                    </div>
                    <div class="field">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" value="<?= h($old['email'] ?? '') ?>" required>
                        <span class="field-error" id="cu-email-error"></span>
                    </div>
                </div>
                <div class="field">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" required>
                    <span class="field-error" id="cu-password-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="role">Rôle</label>
                        <select id="role" name="role">
                            <option value="user" <?= ($old['role'] ?? '') === 'user' ? 'selected' : '' ?>>Utilisateur</option>
                            <option value="professionnel" <?= ($old['role'] ?? '') === 'professionnel' ? 'selected' : '' ?>>Professionnel</option>
                            <option value="admin" <?= ($old['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="status">Statut</label>
                        <select id="status" name="status">
                            <option value="active" <?= ($old['status'] ?? '') === 'active' ? 'selected' : '' ?>>Actif</option>
                            <option value="blocked" <?= ($old['status'] ?? '') === 'blocked' ? 'selected' : '' ?>>Bloqué</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Créer l'utilisateur</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>À propos de la sécurité</h2></div>
        <ul>
            <li>Les mots de passe sont hachés avec <code>password_hash()</code>.</li>
            <li>Chaque formulaire POST est protégé par un jeton <code>csrf_token</code>.</li>
            <li>Les rôles <code>user</code>, <code>professionnel</code> et <code>admin</code> sont contrôlés serveur.</li>
            <li>La suppression de votre propre compte est refusée.</li>
        </ul>
        <div class="alert alert-info">
            Tous les comptes de démonstration utilisent le mot de passe <code>Hippocrates2026!</code>.
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>Liste des utilisateurs</h2><span class="badge"><?= h(count($users)) ?> compte(s)</span></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th><th>Utilisateur</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Créé le</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users === []): ?>
                    <tr><td colspan="7" class="text-center muted">Aucun utilisateur.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <?php /** @var UserModel $user */ ?>
                        <tr>
                            <td>#<?= h($user->getId()) ?></td>
                            <td><strong><?= h($user->getUsername()) ?></strong></td>
                            <td><?= h($user->getEmail()) ?></td>
                            <td>
                                <form class="inline-form" method="post" action="index.php?action=mod1_admin_users_update">
                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= h($user->getId()) ?>">
                                    <select name="role" class="badge" onchange="this.form.submit()" aria-label="Rôle de <?= h($user->getUsername()) ?>">
                                        <?php foreach (['user' => 'Utilisateur', 'professionnel' => 'Professionnel', 'admin' => 'Admin'] as $value => $label): ?>
                                            <option value="<?= h($value) ?>" <?= $user->getRole() === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                            </td>
                            <td>
                                    <select name="status" class="badge" onchange="this.form.submit()" aria-label="Statut de <?= h($user->getUsername()) ?>">
                                        <?php foreach (['active' => 'Actif', 'blocked' => 'Bloqué'] as $value => $label): ?>
                                            <option value="<?= h($value) ?>" <?= $user->getStatus() === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td><?= h($user->getCreatedAt() ?? '—') ?></td>
                            <td>
                                <div class="actions">
                                    <form class="inline-form" method="post" action="index.php?action=mod1_admin_users_delete" onsubmit="return confirm('Supprimer définitivement cet utilisateur ?');">
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($user->getId()) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    (function () {
        var form = document.getElementById('createUserForm');
        if (!form) return;
        form.addEventListener('submit', function (event) {
            var ok = true;
            function setError(id, message) {
                var el = document.getElementById(id);
                if (el) el.textContent = message;
                if (message) ok = false;
            }
            var username = form.elements['username'].value.trim();
            var email = form.elements['email'].value.trim();
            var password = form.elements['password'].value;
            setError('cu-username-error', !/^[A-Za-z0-9_]{3,30}$/.test(username) ? 'Nom d\'utilisateur invalide.' : '');
            setError('cu-email-error', !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? 'E-mail invalide.' : '');
            setError('cu-password-error', !/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(password) ? 'Mot de passe trop faible.' : '');
            if (!ok) event.preventDefault();
        });
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_admin.php';
