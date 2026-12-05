<?php
declare(strict_types=1);

/**
 * Tache 4 — Layout Front Office (style Medilab du projet source).
 * Variables attendues : $pageTitle, $content, $currentUsername, $currentRole, $csrfToken.
 */
$pageTitle       = $pageTitle ?? 'Hippocrates — G.RV';
$content         = $content ?? '';
$currentUsername = $currentUsername ?? '';
$currentRole     = $currentRole ?? '';

function hippocrates_e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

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
    <meta name="description" content="Hippocrates — Tache 4 : gestion des rendez-vous et des rappels.">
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
                    <a href="index.php?action=grv_front"<?= hippocrates_current('grv_front') ?>>Mes rendez-vous</a>
                    <a href="index.php?action=grv_reminders"<?= hippocrates_current('grv_reminders') ?>>Mes rappels</a>
                    <?php if ($currentRole === 'admin'): ?>
                        <a href="index.php?action=grv_admin"<?= hippocrates_current('grv_admin') ?>>Administration</a>
                    <?php endif; ?>
                    <span class="role-pill"><?= hippocrates_e($currentUsername) ?></span>
                    <form class="inline-form" method="post" action="index.php?action=grv_logout">
                        <input type="hidden" name="csrf_token" value="<?= hippocrates_e($csrfToken) ?>">
                        <button type="submit" class="btn btn-sm btn-outline">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a href="index.php?action=grv_login"<?= hippocrates_current('grv_login') ?>>Connexion</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main id="main-content" class="shell front-main" tabindex="-1">
        <?= $content ?>
    </main>

    <footer class="front-footer">
        <div class="shell">
            <strong>Hippocrates</strong> — Tache 4 : G.RV &middot; Projet Web Technologies, ESPRIT 2026-2027.
            <br>Gestion des rendez-vous et des rappels.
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
