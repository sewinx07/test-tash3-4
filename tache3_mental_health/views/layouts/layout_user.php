<?php
declare(strict_types=1);

/**
 * Tache 3 — Layout Front Office utilisateur.
 * Miroir du layout Back Office : barre latérale fixe à gauche, topbar,
 * zone de contenu et pied de page. La navigation ne contient que les liens
 * accessibles au rôle « user » (aucun lien d'administration).
 * Variables attendues : $pageTitle, $content, $currentUsername, $currentRole, $csrfToken.
 */
$pageTitle       = $pageTitle ?? 'Mon espace — Hippocrates';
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

$roleLabel = $currentRole === 'admin' ? 'Administrateur' : 'Utilisateur';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Hippocrates — Tache 3 : journal d'humeur et exercices d'activité.">
    <title><?= hippocrates_e($pageTitle) ?></title>
    <link rel="stylesheet" href="views/layouts/hippocrates.css">
</head>
<body class="user">
<a class="skip-link" href="#main-content">Aller au contenu principal</a>

<div class="dashboard">
    <aside id="user-sidebar" class="sidebar" aria-label="Navigation de l'espace personnel">
        <a class="brand" href="index.php?action=mh_front"><span class="brand-mark" aria-hidden="true">H</span> Hippocrates</a>
        <div class="sidebar-group">Mon espace</div>
        <a href="index.php?action=mh_front"<?= hippocrates_current('mh_front') ?>><span class="sidebar-icon" aria-hidden="true">&#128203;</span> Journal d'humeur</a>
        <a href="index.php?action=mh_front_exercises"<?= hippocrates_current('mh_front_exercises') ?>><span class="sidebar-icon" aria-hidden="true">&#127939;</span> Exercices d'activité</a>
        <div class="sidebar-group">Navigation</div>
        <a href="index.php?action=mh_front"><span class="sidebar-icon" aria-hidden="true">&#127968;</span> Accueil</a>
    </aside>

    <div class="content-area">
        <header class="topbar">
            <div class="topbar-heading">
                <button type="button" class="nav-toggle" data-nav-toggle
                        aria-controls="user-sidebar" aria-expanded="false"
                        aria-label="Afficher ou masquer le menu latéral">
                    <span class="nav-toggle-icon" aria-hidden="true">&#9776;</span>
                </button>
                <h1><?= hippocrates_e($pageTitle) ?></h1>
            </div>
            <div class="user-chip">
                <span class="avatar" aria-hidden="true"><?= hippocrates_e(mb_substr($currentUsername, 0, 1)) ?></span>
                <span class="user-meta">
                    <strong><?= hippocrates_e($currentUsername) ?></strong><br>
                    <span class="role-pill"><?= hippocrates_e($roleLabel) ?></span>
                </span>
                <form class="inline-form" method="post" action="index.php?action=mh_logout">
                    <input type="hidden" name="csrf_token" value="<?= hippocrates_e($csrfToken) ?>">
                    <button type="submit" class="btn btn-sm btn-outline">Déconnexion</button>
                </form>
            </div>
        </header>

        <main id="main-content" class="page-content" tabindex="-1">
            <?= $content ?>
        </main>

        <footer class="content-footer">Hippocrates &middot; Tache 3 : Santé mentale &middot; Espace personnel</footer>
    </div>
</div>

<div class="reminder-overlay" id="reminderOverlay" hidden>
    <div class="reminder-dialog" id="reminderDialog" role="dialog" aria-modal="true"
         aria-labelledby="reminderTitle" aria-describedby="reminderHelp" tabindex="-1">
        <div class="reminder-head">
            <div>
                <h2 id="reminderTitle">Rappels à venir</h2>
                <p id="reminderHelp" class="muted">Actions planifiées dans les 15 prochaines minutes ou déjà en retard.</p>
            </div>
            <button type="button" class="reminder-close" data-reminder-close aria-label="Fermer les rappels">&times;</button>
        </div>
        <div class="reminder-list" id="reminderList"></div>
        <div class="reminder-foot">
            <button type="button" class="btn btn-outline" data-reminder-close>Fermer</button>
        </div>
    </div>
</div>
<div class="reminder-toast" id="reminderToast" role="status" aria-live="polite" hidden></div>

<script>
(function () {
    var overlay  = document.getElementById('reminderOverlay');
    var dialog   = document.getElementById('reminderDialog');
    var list     = document.getElementById('reminderList');
    var toast    = document.getElementById('reminderToast');
    if (!overlay || !dialog || !list || !toast) { return; }

    var dueUrl   = 'index.php?action=mh_reminders_due';
    var ackUrl   = 'index.php?action=mh_reminder_state';
    var csrf     = <?= json_encode($csrfToken ?? '', JSON_UNESCAPED_UNICODE) ?>;
    var pollMs   = 45000;
    var busy     = false;
    var lastFocus = null;
    var toastTimer = null;

    function focusableNodes() {
        return Array.prototype.filter.call(
            dialog.querySelectorAll('a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])'),
            function (el) { return el.offsetParent !== null; }
        );
    }

    function open() {
        if (!overlay.hidden) { return; }
        lastFocus = document.activeElement;
        overlay.hidden = false;
        document.body.classList.add('reminder-open');
        var nodes = focusableNodes();
        (nodes.length ? nodes[0] : dialog).focus();
    }

    function close() {
        if (overlay.hidden) { return; }
        overlay.hidden = true;
        document.body.classList.remove('reminder-open');
        if (lastFocus && typeof lastFocus.focus === 'function') { lastFocus.focus(); }
    }

    function showToast(message, isError) {
        toast.textContent = message;
        toast.classList.toggle('is-error', !!isError);
        toast.hidden = false;
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () { toast.hidden = true; }, 4200);
    }

    function formatDate(item) {
        try {
            return new Intl.DateTimeFormat('fr-FR', {
                weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit'
            }).format(new Date(item.datetime_iso));
        } catch (error) {
            return item.datetime;
        }
    }

    function makeButton(label, className, handler) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = label;
        button.addEventListener('click', handler);
        return button;
    }

    function render(items) {
        list.innerHTML = '';
        items.forEach(function (item) {
            var card = document.createElement('article');
            card.className = 'reminder-item' + (item.overdue ? ' is-overdue' : '');
            card.setAttribute('data-reminder-id', String(item.id));

            var heading = document.createElement('h3');
            heading.textContent = item.title;
            card.appendChild(heading);

            var meta = document.createElement('p');
            meta.className = 'reminder-meta';
            var typeBadge = document.createElement('span');
            typeBadge.className = 'badge';
            typeBadge.textContent = item.type_label;
            meta.appendChild(typeBadge);
            var status = document.createElement('span');
            status.className = 'reminder-status' + (item.overdue ? ' overdue' : '');
            status.textContent = (item.overdue ? 'En retard — ' : 'Prévu ') + formatDate(item);
            meta.appendChild(status);
            card.appendChild(meta);

            var description = document.createElement('p');
            description.className = 'muted';
            description.textContent = item.description;
            card.appendChild(description);

            var actions = document.createElement('div');
            actions.className = 'reminder-actions';

            var link = document.createElement('a');
            link.className = 'btn btn-sm btn-outline';
            link.href = item.url;
            link.textContent = 'Voir l\'élément';
            actions.appendChild(link);

            actions.appendChild(makeButton('OK / Vu', 'btn btn-sm btn-primary', function () {
                sendAction(item, 'dismiss', 0, card);
            }));

            var snoozeGroup = document.createElement('div');
            snoozeGroup.className = 'reminder-snooze';
            var snoozeLabel = document.createElement('span');
            snoozeLabel.className = 'muted';
            snoozeLabel.textContent = 'Rappeler plus tard :';
            snoozeGroup.appendChild(snoozeLabel);
            [5, 10, 30].forEach(function (minutes) {
                snoozeGroup.appendChild(makeButton(minutes + ' min', 'btn btn-sm btn-outline', function () {
                    sendAction(item, 'snooze', minutes, card);
                }));
            });
            actions.appendChild(snoozeGroup);
            card.appendChild(actions);

            list.appendChild(card);
        });
    }

    function sendAction(item, action, minutes, card) {
        if (busy) { return; }
        busy = true;
        Array.prototype.forEach.call(card.querySelectorAll('button'), function (button) { button.disabled = true; });

        var body = new URLSearchParams();
        body.set('csrf_token', csrf);
        body.set('id', String(item.id));
        body.set('action', action);
        body.set('minutes', String(minutes));

        fetch(ackUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'Accept': 'application/json' },
            body: body.toString()
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data.ok) { throw new Error(data.message || 'Réponse invalide.'); }
                return data;
            });
        }).then(function () {
            card.remove();
            if (action === 'snooze') {
                showToast('Rappel reporté de ' + minutes + ' minutes.');
            } else {
                showToast('Rappel marqué comme vu.');
            }
            if (list.children.length === 0) { close(); }
        }).catch(function () {
            Array.prototype.forEach.call(card.querySelectorAll('button'), function (button) { button.disabled = false; });
            showToast('Impossible d\'enregistrer votre choix. Réessayez.', true);
        }).finally(function () {
            busy = false;
        });
    }

    function check() {
        if (busy) { return; }
        fetch(dueUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, cache: 'no-store' })
            .then(function (response) {
                if (response.status === 401) { return null; }
                return response.ok ? response.json() : null;
            })
            .then(function (data) {
                if (!data || !Array.isArray(data.items) || data.items.length === 0) { return; }
                if (overlay.hidden) {
                    render(data.items);
                    open();
                }
            })
            .catch(function () { /* le rappel ne doit jamais bloquer la page */ });
    }

    document.addEventListener('keydown', function (event) {
        if (overlay.hidden) { return; }
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }
        if (event.key !== 'Tab') { return; }
        var nodes = focusableNodes();
        if (nodes.length === 0) { return; }
        var first = nodes[0];
        var last  = nodes[nodes.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    Array.prototype.forEach.call(document.querySelectorAll('[data-reminder-close]'), function (button) {
        button.addEventListener('click', close);
    });
    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) { close(); }
    });
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) { check(); }
    });

    window.setInterval(check, pollMs);
    check();
})();
</script>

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
