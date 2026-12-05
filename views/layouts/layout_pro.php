<?php
declare(strict_types=1);

/**
 * Hippocrates — Layout partagé de l'ESPACE PROFESSIONNEL (style tableau de bord).
 * CORE : aucun membre ne modifie ce fichier.
 * Variables attendues : $pageTitle, $content, $currentUsername, $currentRole, $csrfToken.
 */
$pageTitle       = $pageTitle ?? 'Espace professionnel — Hippocrates';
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
<body class="pro">
<a class="skip-link" href="#main-content">Aller au contenu principal</a>

<div class="dashboard">
    <aside id="pro-sidebar" class="sidebar pro-sidebar">
        <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">H</span> Hippocrates</a>
        <div class="sidebar-group">Espace professionnel</div>
        <a href="index.php?action=mod2_programs"<?= hippocrates_current('mod2_programs') ?>><span class="sidebar-icon" aria-hidden="true">&#127891;</span> Programmes sportifs</a>
        <a href="index.php?action=mod4_manage"<?= hippocrates_current('mod4_manage') ?>><span class="sidebar-icon" aria-hidden="true">&#128197;</span> Consultations</a>
        <a href="index.php?action=mod5_manage"<?= hippocrates_current('mod5_manage') ?>><span class="sidebar-icon" aria-hidden="true">&#128218;</span> Publications</a>
        <div class="sidebar-group">Espace personnel</div>
        <a href="index.php?action=mod1_profile"<?= hippocrates_current('mod1_profile') ?>><span class="sidebar-icon" aria-hidden="true">&#128100;</span> Mon profil</a>
        <a href="index.php?action=mod6_mental"<?= hippocrates_current('mod6_mental') ?>><span class="sidebar-icon" aria-hidden="true">&#129504;</span> Bien-être</a>
    </aside>

    <div class="content-area">
        <header class="topbar">
            <div class="topbar-heading">
                <button type="button" class="nav-toggle" data-nav-toggle
                        aria-controls="pro-sidebar" aria-expanded="false"
                        aria-label="Afficher ou masquer le menu latéral">
                    <span class="nav-toggle-icon" aria-hidden="true">&#9776;</span>
                </button>
                <h1><?= hippocrates_e($pageTitle) ?></h1>
            </div>
            <div class="user-chip">
                <span class="avatar" aria-hidden="true"><?= hippocrates_e(mb_substr($currentUsername, 0, 1)) ?></span>
                <span class="user-meta">
                    <strong><?= hippocrates_e($currentUsername) ?></strong><br>
                    <span class="role-pill professionnel">Professionnel</span>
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

        <footer class="content-footer">Hippocrates &middot; Espace professionnel &middot; ESPRIT 2026-2027</footer>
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
