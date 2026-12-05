<?php
declare(strict_types=1);

/**
 * Hippocrates — Layout partagé du BACK OFFICE (inspiré d'AdminLTE).
 * CORE : aucun membre ne modifie ce fichier.
 * Variables attendues : $pageTitle, $content, $currentUsername, $currentRole, $csrfToken.
 */
$pageTitle       = $pageTitle ?? 'Administration — Hippocrates';
$content         = $content ?? '';
$currentUsername = $currentUsername ?? '';
$currentRole     = $currentRole ?? '';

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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= hippocrates_e($pageTitle) ?></title>
    <link rel="stylesheet" href="views/layouts/hippocrates.css">
</head>
<body class="admin">
<a class="skip-link" href="#main-content">Aller au contenu principal</a>

<div class="dashboard">
    <aside id="admin-sidebar" class="sidebar">
        <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">H</span> Hippocrates</a>
        <div class="sidebar-group">Administration</div>
        <a href="index.php?action=mod1_admin_users"<?= hippocrates_current('mod1_admin_users') ?>><span class="sidebar-icon" aria-hidden="true">&#128101;</span> Utilisateurs</a>
        <a href="index.php?action=mod3_foods"<?= hippocrates_current('mod3_foods') ?>><span class="sidebar-icon" aria-hidden="true">&#127858;</span> Catalogue aliments</a>
        <a href="index.php?action=mod4_manage"<?= hippocrates_current('mod4_manage') ?>><span class="sidebar-icon" aria-hidden="true">&#128197;</span> Consultations</a>
        <a href="index.php?action=mod5_manage"<?= hippocrates_current('mod5_manage') ?>><span class="sidebar-icon" aria-hidden="true">&#128218;</span> Articles &amp; catégories</a>
        <a href="index.php?action=mod6_exercises"<?= hippocrates_current('mod6_exercises') ?>><span class="sidebar-icon" aria-hidden="true">&#129504;</span> Exercices relaxation</a>
        <div class="sidebar-group">Navigation</div>
        <a href="index.php?action=mod1_profile"<?= hippocrates_current('mod1_profile') ?>><span class="sidebar-icon" aria-hidden="true">&#127968;</span> Front Office</a>
    </aside>

    <div class="content-area">
        <header class="topbar">
            <div class="topbar-heading">
                <button type="button" class="nav-toggle" data-nav-toggle
                        aria-controls="admin-sidebar" aria-expanded="false"
                        aria-label="Afficher ou masquer le menu latéral">
                    <span class="nav-toggle-icon" aria-hidden="true">&#9776;</span>
                </button>
                <h1><?= hippocrates_e($pageTitle) ?></h1>
            </div>
            <div class="user-chip">
                <span class="avatar" aria-hidden="true"><?= hippocrates_e(mb_substr($currentUsername, 0, 1)) ?></span>
                <span class="user-meta">
                    <strong><?= hippocrates_e($currentUsername) ?></strong><br>
                    <span class="role-pill admin">Administrateur</span>
                </span>
                <form class="inline-form" method="post" action="index.php?action=mod1_logout">
                    <input type="hidden" name="csrf_token" value="<?= hippocrates_e($csrfToken) ?>">
                    <button type="submit" class="btn btn-sm btn-outline">Déconnexion</button>
                </form>
            </div>
        </header>

        <main id="main-content" class="page-content" tabindex="-1">
            <?= $content ?>
        </main>

        <footer class="content-footer">Hippocrates &middot; Back Office &middot; ESPRIT 2026-2027</footer>
    </div>
</div>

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
        if (link && window.matchMedia('(max-width: 860px)').matches) {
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
