<?php
declare(strict_types=1);

/**
 * MODULE 6 — Vue Front Office (style Medilab) : suivi humeur/stress quotidien
 * et lecteur guidé des exercices de relaxation.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$moods     = $moods ?? [];
$exercises = $exercises ?? [];
$stats     = $stats ?? ['avg_mood' => 0.0, 'avg_stress' => 0.0, 'count' => 0, 'latest_stress' => 0];
$errors    = $errors ?? [];
$old       = $old ?? [];
$success   = $success ?? '';

/* Une entrée peut être préchargée pour modification via ?edit=identifiant. */
$editId  = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editing = null;
if ($editId > 0) {
    foreach ($moods as $candidate) {
        if ($candidate->getId() === $editId) {
            $editing = $candidate;
            break;
        }
    }
}

$formAction  = $editing !== null ? 'mod6_mood_update' : 'mod6_mood_create';
$dateValue   = $editing !== null ? $editing->getEntryDate() : ($old['entry_date'] ?? date('Y-m-d'));
$moodValue   = $editing !== null ? $editing->getMoodLevel() : ($old['mood_level'] ?? 5);
$stressValue = $editing !== null ? $editing->getStressScore() : ($old['stress_score'] ?? 5);
$exerciseVal = $editing !== null ? $editing->getExerciseId() : ($old['exercise_id'] ?? '');
$noteValue   = $editing !== null ? ($editing->getNote() ?? '') : ($old['note'] ?? '');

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

<div class="card-header">
    <div>
        <h1>Mon bien-être mental</h1>
        <p class="muted">Notez votre humeur et votre stress, puis laissez-vous guider par un exercice de relaxation.</p>
    </div>
    <a class="btn btn-outline" href="index.php?action=mod1_profile">Mon profil santé</a>
</div>

<div class="grid grid-4">
    <div class="stat-card petrol">
        <div class="stat-label">Humeur moyenne</div>
        <div class="stat-value"><?= h($stats['avg_mood']) ?>/10</div>
        <div class="progress-track"><div class="progress-fill" style="width: <?= h((float)$stats['avg_mood'] * 10) ?>%"></div></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Stress moyen</div>
        <div class="stat-value"><?= h($stats['avg_stress']) ?>/10</div>
        <div class="progress-track"><div class="progress-fill" style="width: <?= h((float)$stats['avg_stress'] * 10) ?>%"></div></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Entrées enregistrées</div>
        <div class="stat-value"><?= h($stats['count']) ?></div>
        <span class="stat-icon" aria-hidden="true">&#128203;</span>
    </div>
    <div class="stat-card anthracite">
        <div class="stat-label">Dernier stress</div>
        <div class="stat-value"><?= h($stats['latest_stress']) ?>/10</div>
        <span class="stat-icon" aria-hidden="true">&#128200;</span>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2><?= $editing !== null ? 'Modifier mon entrée' : 'Journal du jour' ?></h2>
            <?php if ($editing !== null): ?>
                <a class="btn btn-sm btn-outline" href="index.php?action=mod6_mental">Nouvelle entrée</a>
            <?php else: ?>
                <span class="badge">1 &agrave; 10</span>
            <?php endif; ?>
        </div>
        <form id="moodForm" method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($editing !== null): ?>
                <input type="hidden" name="id" value="<?= h($editing->getId()) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="entry_date">Date de l'entrée</label>
                    <input type="date" id="entry_date" name="entry_date" value="<?= h($dateValue) ?>" required>
                    <span class="field-error" id="date-error"></span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="mood_level">Humeur (1 &agrave; 10)</label>
                        <input type="number" id="mood_level" name="mood_level" min="1" max="10" step="1" value="<?= h($moodValue) ?>" required>
                        <span class="field-error" id="mood-error"></span>
                    </div>
                    <div class="field">
                        <label for="stress_score">Stress (1 &agrave; 10)</label>
                        <input type="number" id="stress_score" name="stress_score" min="1" max="10" step="1" value="<?= h($stressValue) ?>" required>
                        <span class="field-error" id="stress-error"></span>
                    </div>
                </div>
                <div class="field">
                    <label for="exercise_id">Exercice associé (facultatif)</label>
                    <select id="exercise_id" name="exercise_id">
                        <option value="">Aucun exercice</option>
                        <?php foreach ($exercises as $exercise): ?>
                            <option value="<?= h($exercise->getId()) ?>" <?= (string)$exerciseVal === (string)$exercise->getId() ? 'selected' : '' ?>>
                                <?= h($exercise->getTitle()) ?> &middot; <?= h($exercise->getDuration()) ?> min
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" id="exercise-error"></span>
                </div>
                <div class="field">
                    <label for="note">Note personnelle</label>
                    <textarea id="note" name="note" maxlength="1000" placeholder="Comment vous sentez-vous ? Qu'a changé l'exercice ?"><?= h($noteValue) ?></textarea>
                    <span class="hint">1000 caractères maximum.</span>
                    <span class="field-error" id="note-error"></span>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">
                        <?= $editing !== null ? 'Enregistrer les modifications' : 'Enregistrer mon humeur' ?>
                    </button>
                    <?php if ($editing !== null): ?>
                        <a class="btn btn-outline" href="index.php?action=mod6_mental">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Lecteur de relaxation</h2>
            <span class="badge">Guidage local</span>
        </div>
        <div class="alert alert-info">
            <strong id="playerTitle">Choisissez un exercice</strong>
            <p id="playerDescription" class="article-body">Sélectionnez un exercice ci-dessous, puis appuyez sur « Démarrer » pour suivre le rythme respiratoire affiché.</p>
        </div>
        <div class="text-center" style="padding:18px 0;">
            <div class="stat-label">Phase en cours</div>
            <div id="phaseLabel" style="font-family:var(--heading-font);font-size:1.8rem;color:var(--petrol);">Prêt</div>
            <div id="countdown" style="font-size:2.6rem;font-weight:700;color:var(--health);">--</div>
            <div class="progress-track" style="margin-top:10px;">
                <div id="playerFill" class="progress-fill" style="width: 0%"></div>
            </div>
        </div>
        <div class="btn-row" style="justify-content:center;">
            <button type="button" id="stopRelax" class="btn btn-danger">Arrêter</button>
        </div>
        <div class="divider"></div>
        <?php if ($exercises === []): ?>
            <div class="empty-state">
                <div class="icon-badge" aria-hidden="true">&#129504;</div>
                <p>Aucun exercice de relaxation disponible pour le moment.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($exercises as $exercise): ?>
                    <div style="border:1px solid var(--border);border-radius:8px;padding:14px;">
                        <h3 style="font-size:1.05rem;"><?= h($exercise->getTitle()) ?></h3>
                        <p class="muted" style="font-size:.85rem;">
                            <span class="badge"><?= h($exercise->getType()) ?></span>
                            &middot; <?= h($exercise->getDuration()) ?> min
                        </p>
                        <p class="article-body" style="font-size:.9rem;"><?= h($exercise->getDescription()) ?></p>
                        <button type="button" class="btn btn-sm btn-primary js-start-relax"
                                data-title="<?= h($exercise->getTitle()) ?>"
                                data-type="<?= h($exercise->getType()) ?>"
                                data-duration="<?= h($exercise->getDuration()) ?>"
                                data-description="<?= h($exercise->getDescription()) ?>">Démarrer</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Historique de mon humeur</h2>
        <span class="badge"><?= h(count($moods)) ?> entrée(s)</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th><th>Humeur</th><th>Stress</th><th>Exercice</th><th>Note</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($moods === []): ?>
                    <tr><td colspan="6" class="text-center muted">Aucune entrée pour le moment. Commencez par remplir le journal du jour.</td></tr>
                <?php else: ?>
                    <?php foreach ($moods as $mood): ?>
                        <tr>
                            <td><?= h($mood->getEntryDate()) ?></td>
                            <td>
                                <?= h($mood->getMoodLevel()) ?>/10
                                <div class="progress-track" style="margin-top:4px;max-width:110px;">
                                    <div class="progress-fill" style="width: <?= h($mood->getMoodLevel() * 10) ?>%"></div>
                                </div>
                            </td>
                            <td>
                                <?= h($mood->getStressScore()) ?>/10
                                <div class="progress-track" style="margin-top:4px;max-width:110px;">
                                    <div class="progress-fill" style="width: <?= h($mood->getStressScore() * 10) ?>%"></div>
                                </div>
                            </td>
                            <td><?= h($mood->getExerciseTitle() !== '' ? $mood->getExerciseTitle() : '—') ?></td>
                            <td><?= h($mood->getNote() ?? '—') ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=mod6_mental&amp;edit=<?= h($mood->getId()) ?>">Modifier</a>
                                    <form class="inline-form" method="post" action="index.php?action=mod6_mood_delete" data-validate="delete" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($mood->getId()) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                        <span class="field-error" id="delete-<?= h($mood->getId()) ?>-error"></span>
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
        var form = document.getElementById('moodForm');
        if (!form) return;
        form.addEventListener('submit', function (event) {
            var ok = true;
            function setError(id, message) {
                var el = document.getElementById(id);
                if (el) el.textContent = message;
                if (message) ok = false;
            }
            var entryDate = form.elements['entry_date'].value.trim();
            var mood = form.elements['mood_level'].value.trim();
            var stress = form.elements['stress_score'].value.trim();
            var exercise = form.elements['exercise_id'].value;
            var note = form.elements['note'].value;
            var dateOk = /^\d{4}-\d{2}-\d{2}$/.test(entryDate) && !isNaN(new Date(entryDate + "T00:00:00").getTime());
            setError("date-error", dateOk ? "" : "Choisissez une date valide.");
            setError("mood-error", !/^\d+$/.test(mood) || Number(mood) < 1 || Number(mood) > 10 ? "L'humeur doit etre un entier entre 1 et 10." : "");
            setError("stress-error", !/^\d+$/.test(stress) || Number(stress) < 1 || Number(stress) > 10 ? "Le stress doit etre un entier entre 1 et 10." : "");
            setError("exercise-error", exercise !== "" && !/^\d+$/.test(exercise) ? "Exercice invalide." : "");
            setError("note-error", note.length > 1000 ? "1000 caracteres maximum." : "");
            if (!ok) event.preventDefault();
        });
    })();

    (function () {
        var forms = document.querySelectorAll('form[data-validate="delete"]');
        Array.prototype.forEach.call(forms, function (form) {
            form.addEventListener('submit', function (event) {
                var id = form.elements['id'] ? form.elements['id'].value.trim() : '';
                var errorEl = form.querySelector('.field-error');
                if (!/^\d+$/.test(id) || Number(id) <= 0) {
                    if (errorEl) errorEl.textContent = "Identifiant invalide.";
                    event.preventDefault();
                    return;
                }
                if (!window.confirm("Supprimer definitivement cette entree ?")) {
                    event.preventDefault();
                }
            });
        });
    })();

    (function () {
        var phaseTimer = null;
        var phases = [];
        var phaseIndex = 0;
        var remaining = 0;
        var phaseTotal = 1;
        var label = document.getElementById('phaseLabel');
        var countdown = document.getElementById('countdown');
        var fill = document.getElementById('playerFill');
        var playerTitle = document.getElementById('playerTitle');
        var playerDescription = document.getElementById('playerDescription');

        function render() {
            if (label) label.textContent = phases.length ? phases[phaseIndex].name : "Pret";
            if (countdown) countdown.textContent = phases.length ? String(remaining) : "--";
            if (fill) fill.style.width = (phases.length ? Math.round(remaining / phaseTotal * 100) : 0) + "%";
        }
        function stop() {
            if (phaseTimer !== null) { clearInterval(phaseTimer); phaseTimer = null; }
            phases = [];
            phaseIndex = 0;
            remaining = 0;
            phaseTotal = 1;
            render();
        }
        function tick() {
            remaining -= 1;
            if (remaining <= 0) {
                phaseIndex = (phaseIndex + 1) % phases.length;
                phaseTotal = phases[phaseIndex].secs;
                remaining = phaseTotal;
            }
            render();
        }
        var buttons = document.querySelectorAll('.js-start-relax');
        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', function () {
                stop();
                if (playerTitle) playerTitle.textContent = button.dataset.title || "Exercice";
                if (playerDescription) playerDescription.textContent = button.dataset.description || "";
                phases = button.dataset.type === "breathing"
                    ? [{name: "Inspirez", secs: 4}, {name: "Retenez", secs: 2}, {name: "Expirez", secs: 6}]
                    : [{name: "Inspirez", secs: 4}, {name: "Retenez", secs: 4}, {name: "Expirez", secs: 4}];
                phaseIndex = 0;
                phaseTotal = phases[0].secs;
                remaining = phaseTotal;
                render();
                phaseTimer = setInterval(tick, 1000);
            });
        });
        var stopButton = document.getElementById('stopRelax');
        if (stopButton) stopButton.addEventListener('click', stop);
        render();
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
