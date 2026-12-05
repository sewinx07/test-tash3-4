<?php
declare(strict_types=1);

/**
 * MODULE 5 — Vue de gestion (Espace pro / Back Office).
 * Une seule vue pour les deux rôles : le layout est choisi selon $isAdmin.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$articles   = $articles ?? [];
$categories = $categories ?? [];
$isAdmin    = $isAdmin ?? false;
$errors     = $errors ?? [];
$old        = $old ?? [];
$success    = $success ?? '';

$allStatuses = [
    'draft'     => 'Brouillon',
    'pending'   => 'En attente',
    'published' => 'Publié',
    'rejected'  => 'Rejeté',
];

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

<?php if (!$isAdmin): ?>
    <div class="alert alert-info">
        Espace professionnel : vous pouvez rédiger et modifier vos propres articles et les soumettre
        en attente de validation. La publication et les catégories sont gérées par l'administrateur.
        La modification d'un article déjà publié le renvoie en attente de validation.
    </div>
<?php endif; ?>

<!-- ------------------ Formulaire de rédaction / édition ------------------ -->
<div class="card">
    <div class="card-header">
        <h2 id="articleFormTitle">Rédiger un article</h2>
        <span class="badge"><?= $isAdmin ? 'Back Office' : 'Espace pro' ?></span>
    </div>
    <form id="articleForm" method="post" action="index.php?action=mod5_article_create" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <input type="hidden" name="id" id="article_id" value="<?= h($old['id'] ?? '') ?>">
        <div class="form-grid">
            <div class="form-row">
                <div class="field">
                    <label for="article_title">Titre</label>
                    <input type="text" id="article_title" name="title" maxlength="200"
                           value="<?= h($old['title'] ?? '') ?>" required>
                    <span class="field-error" id="article-title-error"></span>
                </div>
                <div class="field">
                    <label for="article_category">Catégorie</label>
                    <select id="article_category" name="category_id" required>
                        <option value="">— Choisir une catégorie —</option>
                        <?php foreach ($categories as $category): ?>
                            <?php /** @var CategoryModel $category */ ?>
                            <option value="<?= h($category->getId()) ?>"
                                <?= (string)($old['category_id'] ?? '') === (string)$category->getId() ? 'selected' : '' ?>>
                                <?= h($category->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" id="article-category-error"></span>
                </div>
            </div>
            <div class="field">
                <label for="article_content">Contenu</label>
                <textarea id="article_content" name="content" rows="8" required><?= h($old['content'] ?? '') ?></textarea>
                <span class="hint">20 caractères minimum. Les retours à la ligne sont conservés à l'affichage.</span>
                <span class="field-error" id="article-content-error"></span>
            </div>
            <div class="field">
                <label for="article_status">Statut</label>
                <select id="article_status" name="status">
                    <?php if ($isAdmin): ?>
                        <?php foreach ($allStatuses as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= ($old['status'] ?? 'pending') === $value ? 'selected' : '' ?>>
                                <?= h($label) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="draft" <?= ($old['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Brouillon</option>
                        <option value="pending" <?= ($old['status'] ?? 'pending') === 'pending' ? 'selected' : '' ?>>En attente de validation</option>
                    <?php endif; ?>
                </select>
                <span class="field-error" id="article-status-error"></span>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary" id="articleSubmit">Enregistrer l'article</button>
                <button type="button" class="btn btn-outline" id="resetArticleForm">Réinitialiser</button>
            </div>
        </div>
    </form>
</div>

<!-- ------------------ Tableau de tous les articles ------------------ -->
<div class="card">
    <div class="card-header">
        <h2><?= $isAdmin ? 'Tous les articles' : 'Mes articles' ?></h2>
        <span class="badge"><?= h(count($articles)) ?> article(s)</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th><th>Titre</th><th>Catégorie</th><th>Auteur</th>
                    <th>Statut</th><th>Créé le</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($articles === []): ?>
                    <tr><td colspan="7" class="text-center muted">Aucun article.</td></tr>
                <?php else: ?>
                    <?php foreach ($articles as $item): ?>
                        <?php /** @var ArticleModel $item */ ?>
                        <tr>
                            <td>#<?= h($item->getId()) ?></td>
                            <td><strong><?= h($item->getTitle()) ?></strong></td>
                            <td><?= h($item->getCategoryName()) ?></td>
                            <td><?= h($item->getAuthorName()) ?></td>
                            <td>
                                <form class="inline-form" method="post"
                                      action="index.php?action=mod5_article_status" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= h($item->getId()) ?>">
                                    <select name="status" class="badge" onchange="this.form.submit()"
                                            aria-label="Statut de <?= h($item->getTitle()) ?>">
                                        <?php foreach ($allStatuses as $value => $label): ?>
                                            <option value="<?= h($value) ?>"
                                                <?= $item->getStatus() === $value ? 'selected' : '' ?>
                                                <?= (!$isAdmin && !in_array($value, ['draft', 'pending'], true)) ? 'disabled' : '' ?>>
                                                <?= h($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td><?= h($item->getCreatedAt() ?? '—') ?></td>
                            <td>
                                <div class="actions">
                                    <button type="button" class="btn btn-sm btn-outline btn-edit-article"
                                            data-id="<?= h($item->getId()) ?>"
                                            data-title="<?= h($item->getTitle()) ?>"
                                            data-category="<?= h($item->getCategoryId()) ?>"
                                            data-content="<?= h($item->getContent()) ?>"
                                            data-status="<?= h($item->getStatus()) ?>">Modifier</button>
                                    <form class="inline-form" method="post"
                                          action="index.php?action=mod5_article_delete" novalidate
                                          onsubmit="return confirm('Supprimer définitivement cet article ?');">
                                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= h($item->getId()) ?>">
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

<!-- ------------------ Catégories ------------------ -->
<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2>Nouvelle catégorie</h2>
            <?php if (!$isAdmin): ?><span class="badge">Administrateurs</span><?php endif; ?>
        </div>
        <?php if ($isAdmin): ?>
            <form id="categoryForm" method="post" action="index.php?action=mod5_category_create" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="cat_name">Nom</label>
                        <input type="text" id="cat_name" name="name" maxlength="100"
                               value="<?= h($old['name'] ?? '') ?>" required>
                        <span class="field-error" id="cat-name-error"></span>
                    </div>
                    <div class="field">
                        <label for="cat_description">Description</label>
                        <textarea id="cat_description" name="description" maxlength="255"><?= h($old['description'] ?? '') ?></textarea>
                        <span class="field-error" id="cat-description-error"></span>
                    </div>
                    <button type="submit" class="btn btn-primary">Créer la catégorie</button>
                </div>
            </form>
        <?php else: ?>
            <p class="muted">La création de catégories est réservée aux administrateurs.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Catégories</h2>
            <span class="badge"><?= h(count($categories)) ?></span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Nom</th><th>Description</th><th>Articles</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if ($categories === []): ?>
                        <tr><td colspan="5" class="text-center muted">Aucune catégorie.</td></tr>
                    <?php else: ?>
                        <?php foreach ($categories as $category): ?>
                            <?php /** @var CategoryModel $category */ ?>
                            <tr>
                                <td>#<?= h($category->getId()) ?></td>
                                <td><strong><?= h($category->getName()) ?></strong></td>
                                <td><?= h($category->getDescription() ?? '—') ?></td>
                                <td><span class="badge"><?= h($category->getArticleCount()) ?></span></td>
                                <td>
                                    <?php if ($isAdmin): ?>
                                        <div class="actions">
                                            <form class="inline-form category-update-form" method="post"
                                                  action="index.php?action=mod5_category_update" novalidate
                                                  data-name-error="catupd-<?= h($category->getId()) ?>-name-error"
                                                  data-description-error="catupd-<?= h($category->getId()) ?>-description-error">
                                                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                                <input type="hidden" name="id" value="<?= h($category->getId()) ?>">
                                                <input type="text" name="name" maxlength="100"
                                                       value="<?= h($category->getName()) ?>"
                                                       aria-label="Nom de la catégorie" style="max-width:140px;">
                                                <input type="text" name="description" maxlength="255"
                                                       value="<?= h($category->getDescription() ?? '') ?>"
                                                       aria-label="Description de la catégorie" style="max-width:150px;">
                                                <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                                                <span class="field-error" id="catupd-<?= h($category->getId()) ?>-name-error"></span>
                                                <span class="field-error" id="catupd-<?= h($category->getId()) ?>-description-error"></span>
                                            </form>
                                            <?php if ($category->getArticleCount() === 0): ?>
                                                <form class="inline-form" method="post"
                                                      action="index.php?action=mod5_category_delete" novalidate
                                                      onsubmit="return confirm('Supprimer cette catégorie ?');">
                                                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                                    <input type="hidden" name="id" value="<?= h($category->getId()) ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                                </form>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-danger" disabled
                                                        title="Suppression impossible : cette catégorie contient des articles.">
                                                    Supprimer
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="muted">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function () {
        function setError(id, message) {
            var el = document.getElementById(id);
            if (el) el.textContent = message;
            return message === '';
        }

        /* Compte les caractères comme mb_strlen() côté PHP (points de code Unicode). */
        function charCount(value) {
            return Array.from(value).length;
        }

        /* ---------- Formulaire article (création / édition) ---------- */
        var articleForm = document.getElementById('articleForm');
        if (articleForm) {
            articleForm.addEventListener('submit', function (event) {
                var ok = true;
                var title = articleForm.elements['title'].value.trim();
                var category = articleForm.elements['category_id'].value;
                var content = articleForm.elements['content'].value.trim();
                if (!setError('article-title-error', charCount(title) < 5 || charCount(title) > 200 ? 'Le titre doit contenir entre 5 et 200 caractères.' : '')) ok = false;
                if (!setError('article-category-error', category === '' || isNaN(Number(category)) || Number(category) <= 0 ? 'Veuillez choisir une catégorie.' : '')) ok = false;
                if (!setError('article-content-error', charCount(content) < 20 ? 'Le contenu doit contenir au moins 20 caractères.' : '')) ok = false;
                if (!ok) event.preventDefault();
            });

            /* Pré-remplissage du formulaire lors d'un clic sur « Modifier ». */
            document.querySelectorAll('.btn-edit-article').forEach(function (button) {
                button.addEventListener('click', function () {
                    articleForm.action = 'index.php?action=mod5_article_update';
                    document.getElementById('article_id').value = button.dataset.id;
                    document.getElementById('article_title').value = button.dataset.title;
                    document.getElementById('article_category').value = button.dataset.category;
                    document.getElementById('article_content').value = button.dataset.content;
                    var statusSelect = document.getElementById('article_status');
                    if (statusSelect) {
                        // Un professionnel ne peut pas publier : un article déjà publié
                        // repasse en attente de validation lors de sa modification.
                        var wanted = statusSelect.querySelector('option[value="' + button.dataset.status + '"]');
                        statusSelect.value = wanted ? button.dataset.status : 'pending';
                    }
                    document.getElementById('articleFormTitle').textContent = 'Modifier l\'article #' + button.dataset.id;
                    document.getElementById('articleSubmit').textContent = 'Enregistrer les modifications';
                    document.getElementById('resetArticleForm').style.display = '';
                    articleForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            });

            var resetButton = document.getElementById('resetArticleForm');
            if (resetButton) {
                resetButton.addEventListener('click', function () {
                    articleForm.reset();
                    articleForm.action = 'index.php?action=mod5_article_create';
                    document.getElementById('article_id').value = '';
                    document.getElementById('articleFormTitle').textContent = 'Rédiger un article';
                    document.getElementById('articleSubmit').textContent = 'Enregistrer l\'article';
                    resetButton.style.display = 'none';
                });
            }
        }

        /* ---------- Formulaire catégorie ---------- */
        var categoryForm = document.getElementById('categoryForm');
        if (categoryForm) {
            categoryForm.addEventListener('submit', function (event) {
                var ok = true;
                var name = categoryForm.elements['name'].value.trim();
                var description = categoryForm.elements['description'].value;
                if (!setError('cat-name-error', charCount(name) < 2 || charCount(name) > 100 ? 'Le nom doit contenir entre 2 et 100 caractères.' : '')) ok = false;
                if (!setError('cat-description-error', charCount(description) > 255 ? '255 caractères maximum.' : '')) ok = false;
                if (!ok) event.preventDefault();
            });
        }

        /* ---------- Mises à jour de catégorie (tableau) ---------- */
        document.querySelectorAll('.category-update-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var ok = true;
                var name = form.elements['name'].value.trim();
                var description = form.elements['description'].value;
                if (!setError(form.dataset.nameError, charCount(name) < 2 || charCount(name) > 100 ? 'Nom invalide (2-100).' : '')) ok = false;
                if (!setError(form.dataset.descriptionError, charCount(description) > 255 ? '255 caractères maximum.' : '')) ok = false;
                if (!ok) event.preventDefault();
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
if (!empty($isAdmin)) {
    require dirname(__DIR__) . '/layouts/layout_admin.php';
} else {
    require dirname(__DIR__) . '/layouts/layout_pro.php';
}
