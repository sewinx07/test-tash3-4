<?php
declare(strict_types=1);

/**
 * Tache 3 — Vue de connexion (Front Office).
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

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
        <strong>Veuillez corriger les erreurs suivantes :</strong>
        <ul class="error-list">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="auth-wrap">
    <div class="card auth-card">
        <div class="grid grid-2">
            <div class="auth-hero">
                <div class="icon-badge" aria-hidden="true">&#129504;</div>
                <h1>Santé mentale</h1>
                <p>Suivez votre humeur au quotidien et enregistrez vos exercices d'activité dans un espace personnel.</p>
                <p class="muted">Connectez-vous pour accéder à votre journal ou à l'administration.</p>
                <div style="margin-top:26px;">
                    <span class="badge">Journal d'humeur</span>
                    <span class="badge">Facteurs</span>
                    <span class="badge">Activités</span>
                </div>
            </div>
            <div style="padding:30px;">
                <h2>Connexion</h2>
                <form id="loginForm" method="post" action="index.php?action=mh_login_submit" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <div class="form-grid">
                        <div class="field">
                            <label for="login">E-mail ou nom d'utilisateur</label>
                            <input type="text" id="login" name="login" autocomplete="username" value="<?= h($old['login'] ?? '') ?>" required>
                            <span class="field-error" id="login-error"></span>
                        </div>
                        <div class="field">
                            <label for="password">Mot de passe</label>
                            <input type="password" id="password" name="password" autocomplete="current-password" required>
                            <span class="field-error" id="password-error"></span>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
                    </div>
                </form>
                <div class="divider"></div>
                <p class="muted text-center" style="font-size:.85rem;">
                    Démo utilisateur : <code>user@mental.local</code> / <code>Hippocrates2026!</code><br>
                    Démo administrateur : <code>admin@mental.local</code> / <code>Hippocrates2026!</code>
                </p>
            </div>
        </div>
    </div>
</section>

<script>
    (function () {
        var form = document.getElementById('loginForm');
        if (!form) return;
        form.addEventListener('submit', function (event) {
            var ok = true;
            function setError(id, message) {
                var el = document.getElementById(id);
                if (el) el.textContent = message;
                if (message) ok = false;
            }
            var login = form.elements['login'].value.trim();
            var pass = form.elements['password'].value;
            setError('login-error', login === '' ? 'Veuillez saisir votre identifiant.' : '');
            setError('password-error', pass === '' ? 'Veuillez saisir votre mot de passe.' : '');
            if (!ok) event.preventDefault();
        });
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
