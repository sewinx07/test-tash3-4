<?php
declare(strict_types=1);

/**
 * MODULE 1 — Vue Front Office : authentification (login / register)
 * et gestion du profil santé. Style Medilab.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$viewMode = $viewMode ?? 'login';
$errors   = $errors ?? [];
$old      = $old ?? [];
$success  = $success ?? '';
$profile  = $profile ?? null;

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

<?php if ($viewMode === 'login'): ?>
    <section class="auth-wrap">
        <div class="card auth-card">
            <div class="grid grid-2">
                <div class="auth-hero">
                    <div class="icon-badge" aria-hidden="true">&#10022;</div>
                    <h1>Bienvenue sur Hippocrates</h1>
                    <p>Votre espace de suivi du bien-être et de mise en relation avec les professionnels de santé.</p>
                    <p class="muted">Connectez-vous pour accéder à votre tableau de bord personnalisé.</p>
                    <div style="margin-top:26px;">
                        <span class="badge">Activité physique</span>
                        <span class="badge">Nutrition</span>
                        <span class="badge">Rendez-vous</span>
                        <span class="badge">Santé mentale</span>
                    </div>
                </div>
                <div style="padding:30px;">
                    <h2>Connexion</h2>
                    <form id="loginForm" method="post" action="index.php?action=mod1_login" novalidate>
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
                    <p class="text-center">Pas encore de compte ? <a href="index.php?action=mod1_register">Créer un compte</a></p>
                    <p class="muted text-center" style="font-size:.82rem;">
                        Démo : <code>user@hippocrates.com</code> / <code>Hippocrates2026!</code><br>
                        Pro : <code>pro@hippocrates.com</code> &middot; Admin : <code>admin@hippocrates.com</code>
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

<?php elseif ($viewMode === 'register'): ?>
    <section class="auth-wrap">
        <div class="card auth-card" style="max-width:720px;">
            <div class="auth-tabs">
                <a href="index.php?action=mod1_login">Connexion</a>
                <a href="index.php?action=mod1_register" class="active">Inscription</a>
            </div>
            <h1>Créer votre compte Hippocrates</h1>
            <p class="muted">Quelques informations suffisent pour commencer votre suivi.</p>
            <form id="registerForm" method="post" action="index.php?action=mod1_register" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <div class="form-grid">
                    <div class="form-row">
                        <div class="field">
                            <label for="username">Nom d'utilisateur</label>
                            <input type="text" id="username" name="username" value="<?= h($old['username'] ?? '') ?>" required>
                            <span class="field-error" id="username-error"></span>
                        </div>
                        <div class="field">
                            <label for="email">Adresse e-mail</label>
                            <input type="email" id="email" name="email" value="<?= h($old['email'] ?? '') ?>" required>
                            <span class="field-error" id="email-error"></span>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="field">
                            <label for="password">Mot de passe</label>
                            <input type="password" id="password" name="password" required>
                            <span class="hint">8 caractères minimum, une majuscule, une minuscule et un chiffre.</span>
                            <span class="field-error" id="password-error"></span>
                        </div>
                        <div class="field">
                            <label for="confirm_password">Confirmer le mot de passe</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                            <span class="field-error" id="confirm-error"></span>
                        </div>
                    </div>
                    <div class="btn-row">
                        <button type="submit" class="btn btn-primary">Créer mon compte</button>
                        <a class="btn btn-outline" href="index.php?action=mod1_login">Annuler</a>
                    </div>
                </div>
            </form>
        </div>
    </section>
    <script>
        (function () {
            var form = document.getElementById('registerForm');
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
                var confirm = form.elements['confirm_password'].value;
                setError('username-error', !/^[A-Za-z0-9_]{3,30}$/.test(username) ? '3 à 30 caractères alphanumériques ou tirets bas.' : '');
                setError('email-error', !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? 'Adresse e-mail invalide.' : '');
                setError('password-error', !/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(password) ? 'Mot de passe trop faible.' : '');
                setError('confirm-error', password !== confirm ? 'Les mots de passe ne correspondent pas.' : '');
                if (!ok) event.preventDefault();
            });
        })();
    </script>

<?php else: ?>
    <section>
        <div class="card-header">
            <div>
                <h1>Mon profil santé</h1>
                <p class="muted">Ces informations aident les professionnels à mieux vous accompagner.</p>
            </div>
            <a class="btn btn-outline" href="index.php?action=home">Tableau de bord</a>
        </div>

        <div class="grid grid-2">
            <div class="card">
                <h2><?= $profile === null ? 'Créer mon profil' : 'Modifier mon profil' ?></h2>
                <form id="profileForm" method="post" action="index.php?action=mod1_profile_save" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <div class="form-grid">
                        <div class="form-row">
                            <div class="field">
                                <label for="age">Âge</label>
                                <input type="number" id="age" name="age" min="1" max="120" value="<?= h($profile?->getAge() ?? ($old['age'] ?? '')) ?>">
                                <span class="field-error" id="age-error"></span>
                            </div>
                            <div class="field">
                                <label for="weight">Poids (kg)</label>
                                <input type="number" id="weight" name="weight" step="0.01" min="20" max="400" value="<?= h($profile?->getWeight() ?? ($old['weight'] ?? '')) ?>">
                                <span class="field-error" id="weight-error"></span>
                            </div>
                        </div>
                        <div class="field">
                            <label for="height">Taille (cm)</label>
                            <input type="number" id="height" name="height" step="0.01" min="80" max="250" value="<?= h($profile?->getHeight() ?? ($old['height'] ?? '')) ?>">
                            <span class="field-error" id="height-error"></span>
                        </div>
                        <div class="field">
                            <label for="medical_notes">Notes médicales</label>
                            <textarea id="medical_notes" name="medical_notes" maxlength="1000" placeholder="Antécédents, traitements, objectifs..."><?= h($profile?->getMedicalNotes() ?? ($old['medical_notes'] ?? '')) ?></textarea>
                            <span class="field-error" id="notes-error"></span>
                        </div>
                        <div class="btn-row">
                            <button type="submit" class="btn btn-primary">Enregistrer le profil</button>
                            <?php if ($profile !== null): ?>
                                <button type="submit" form="profileDeleteForm" class="btn btn-danger" onclick="return confirm('Supprimer définitivement votre profil santé ?');">Supprimer</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
                <?php if ($profile !== null): ?>
                    <form id="profileDeleteForm" method="post" action="index.php?action=mod1_profile_delete" style="display:none;">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    </form>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2>Aperçu</h2>
                <?php if ($profile === null): ?>
                    <div class="empty-state">
                        <div class="icon-badge" aria-hidden="true">&#128203;</div>
                        <p>Aucun profil santé renseigné pour le moment.</p>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <tbody>
                            <tr><th>Âge</th><td><?= h($profile->getAge() ?? '—') ?> ans</td></tr>
                            <tr><th>Poids</th><td><?= h($profile->getWeight() ?? '—') ?> kg</td></tr>
                            <tr><th>Taille</th><td><?= h($profile->getHeight() ?? '—') ?> cm</td></tr>
                            <tr><th>IMC</th><td>
                                <?php
                                $w = $profile->getWeight();
                                $ht = $profile->getHeight();
                                if ($w !== null && $ht !== null && $ht > 0) {
                                    echo h(round($w / (($ht / 100) * ($ht / 100)), 1));
                                } else {
                                    echo '—';
                                }
                                ?>
                            </td></tr>
                            <tr><th>Dernière mise à jour</th><td><?= h($profile->getUpdatedAt() ?? '—') ?></td></tr>
                        </tbody>
                    </table>
                    <div class="divider"></div>
                    <h3>Notes médicales</h3>
                    <p class="article-body"><?= h($profile->getMedicalNotes() ?? 'Aucune note.') ?></p>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <script>
        (function () {
            var form = document.getElementById('profileForm');
            if (!form) return;
            form.addEventListener('submit', function (event) {
                var ok = true;
                function setError(id, message) {
                    var el = document.getElementById(id);
                    if (el) el.textContent = message;
                    if (message) ok = false;
                }
                var age = form.elements['age'].value.trim();
                var weight = form.elements['weight'].value.trim();
                var height = form.elements['height'].value.trim();
                var notes = form.elements['medical_notes'].value;
                setError('age-error', age && (isNaN(age) || age < 1 || age > 120) ? 'Âge entre 1 et 120.' : '');
                setError('weight-error', weight && (isNaN(weight) || weight < 20 || weight > 400) ? 'Poids entre 20 et 400 kg.' : '');
                setError('height-error', height && (isNaN(height) || height < 80 || height > 250) ? 'Taille entre 80 et 250 cm.' : '');
                setError('notes-error', notes.length > 1000 ? '1000 caractères maximum.' : '');
                if (!ok) event.preventDefault();
            });
        })();
    </script>
<?php endif; ?>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
