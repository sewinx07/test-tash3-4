<?php
declare(strict_types=1);

/**
 * Hippocrates — Layout partagé du FRONT OFFICE (style Medilab).
 * CORE : aucun membre ne modifie ce fichier.
 * Variables attendues : $pageTitle, $content, $currentUsername, $currentRole, $csrfToken.
 */
$pageTitle       = $pageTitle ?? 'Hippocrates';
$content         = $content ?? '';
$currentUsername = $currentUsername ?? '';
$currentRole     = $currentRole ?? '';

/** Échappement systématique de toute variable dynamique. */
function hippocrates_e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Marque le lien actif pour les lecteurs d'écran et les styles. */
function hippocrates_current(string $actionName): string
{
    global $action;
    return (($action ?? '') === $actionName) ? ' aria-current="page" class="active"' : '';
}

$loggedIn = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Hippocrates — Plateforme de suivi du bien-être et de mise en relation avec les professionnels de santé.">
    <title><?= hippocrates_e($pageTitle) ?></title>
    <link rel="stylesheet" href="views/layouts/hippocrates.css">
</head>
<body class="front">
    <a class="skip-link" href="#main-content">Aller au contenu principal</a>

    <header class="front-header">
        <div class="shell">
            <a class="brand" href="index.php">
                <span class="brand-mark" aria-hidden="true">H</span>
                <span>Hippocrates</span>
            </a>
            <button type="button" class="nav-toggle" data-nav-toggle
                    aria-controls="front-nav" aria-expanded="false"
                    aria-label="Afficher ou masquer le menu">
                <span class="nav-toggle-icon" aria-hidden="true">&#9776;</span>
                <span>Menu</span>
            </button>
            <nav id="front-nav" class="front-nav" aria-label="Navigation principale">
                <?php if ($loggedIn): ?>
                    <a href="index.php?action=mod1_profile"<?= hippocrates_current('mod1_profile') ?>>Mon profil</a>
                    <a href="index.php?action=mod2_activity"<?= hippocrates_current('mod2_activity') ?>>Activité</a>
                    <a href="index.php?action=mod3_nutrition"<?= hippocrates_current('mod3_nutrition') ?>>Nutrition</a>
                    <a href="index.php?action=mod4_appointments"<?= hippocrates_current('mod4_appointments') ?>>Rendez-vous</a>
                    <a href="index.php?action=mod5_articles"<?= hippocrates_current('mod5_articles') ?>>Articles</a>
                    <a href="index.php?action=mod6_mental"<?= hippocrates_current('mod6_mental') ?>>Bien-être</a>
                    <?php if ($currentRole === 'admin'): ?>
                        <a href="index.php?action=mod1_admin_users"<?= hippocrates_current('mod1_admin_users') ?>>Administration</a>
                    <?php elseif ($currentRole === 'professionnel'): ?>
                        <a href="index.php?action=mod4_manage"<?= hippocrates_current('mod4_manage') ?>>Espace pro</a>
                    <?php endif; ?>
                    <span class="role-pill"><?= hippocrates_e($currentUsername) ?></span>
                    <form class="inline-form" method="post" action="index.php?action=mod1_logout">
                        <input type="hidden" name="csrf_token" value="<?= hippocrates_e($csrfToken) ?>">
                        <button type="submit" class="btn btn-sm btn-outline">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a href="index.php?action=mod1_login"<?= hippocrates_current('mod1_login') ?>>Connexion</a>
                    <a href="index.php?action=mod1_register"<?= hippocrates_current('mod1_register') ?>>Inscription</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main id="main-content" class="shell front-main" tabindex="-1">
        <?= $content ?>
    </main>

    <footer class="front-footer">
        <div class="shell">
            <strong>Hippocrates</strong> — Plateforme de suivi du bien-être &middot; Projet Web Technologies, ESPRIT 2026-2027.
            <br>Votre santé, votre espace, vos données.
        </div>
    </footer>

    <script>
    (function () {
        var toggle = document.querySelector('[data-nav-toggle]');
        var target = toggle ? document.getElementById(toggle.getAttribute('aria-controls')) : null;
        if (!toggle || !target) { return; }

        function setOpen(open) {
            target.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        toggle.addEventListener('click', function () {
            setOpen(!target.classList.contains('is-open'));
        });

        target.addEventListener('click', function (event) {
            var link = event.target.closest ? event.target.closest('a') : null;
            if (link && window.matchMedia('(max-width: 760px)').matches) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && target.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });
    })();
    </script>
</body>
</html>
