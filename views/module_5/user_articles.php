<?php
declare(strict_types=1);

/**
 * MODULE 5 — Vue Front Office (style Medilab) : blog santé & lecteur d'articles.
 * Une seule vue gère la liste filtrable et la lecture d'un article publié.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$articles   = $articles ?? [];
$categories = $categories ?? [];
$categoryId = $categoryId ?? null;
$article    = $article ?? null;
$readerMode = $readerMode ?? false;
$errors     = $errors ?? [];
$old        = $old ?? [];
$success    = $success ?? '';
$searchKeyword = $searchKeyword ?? '';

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

<?php if ($readerMode && $article !== null): ?>
    <!-- ------------------ Lecteur d'article ------------------ -->
    <section>
        <div class="card-header">
            <div>
                <h1><?= h($article->getTitle()) ?></h1>
                <p class="muted" style="margin-top:8px;">
                    <span class="badge"><?= h($article->getCategoryName()) ?></span>
                    &middot; Par <strong><?= h($article->getAuthorName()) ?></strong>
                    &middot; Publié le <?= h($article->getPublishedAt() ?? $article->getCreatedAt() ?? '—') ?>
                </p>
            </div>
            <a class="btn btn-outline" href="index.php?action=mod5_articles">&larr; Tous les articles</a>
        </div>

        <div class="card">
            <div class="article-body"><?= h($article->getContent()) ?></div>
            <div class="divider"></div>
            <div class="btn-row">
                <a class="btn btn-primary" href="index.php?action=mod5_articles">Retour au blog</a>
                <a class="btn btn-outline" href="index.php?action=mod5_articles&amp;category_id=<?= h($article->getCategoryId()) ?>">
                    Autres articles : <?= h($article->getCategoryName()) ?>
                </a>
            </div>
        </div>
    </section>
<?php else: ?>
    <!-- ------------------ Liste des articles publiés ------------------ -->
    <section>
        <div class="card-header">
            <div>
                <h1>Articles &amp; sensibilisation</h1>
                <p class="muted">Découvrez les conseils et contenus de nos professionnels de santé.</p>
            </div>
            <span class="badge"><?= h(count($articles)) ?> article(s)</span>
        </div>

        <div class="card">
            <form id="articleSearchForm" method="post" action="index.php?action=mod5_articles_search" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <div class="form-row">
                    <div class="field">
                        <label for="keyword">Rechercher un article</label>
                        <input type="text" id="keyword" name="keyword" minlength="2" maxlength="100"
                               placeholder="Mot-clé (titre ou contenu)" value="<?= h($searchKeyword) ?>">
                        <span class="field-error" id="keyword-error"></span>
                    </div>
                    <div class="field" style="justify-content:flex-end;">
                        <button type="submit" class="btn btn-primary">Rechercher</button>
                        <?php if ($searchKeyword !== ''): ?>
                            <a class="btn btn-outline" href="index.php?action=mod5_articles">Effacer le filtre</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="btn-row" aria-label="Filtrer par catégorie">
                <a class="btn btn-sm <?= ($categoryId === null || $categoryId <= 0) ? 'btn-primary' : 'btn-outline' ?>"
                   href="index.php?action=mod5_articles">Toutes les catégories</a>
                <?php foreach ($categories as $category): ?>
                    <?php /** @var CategoryModel $category */ ?>
                    <a class="btn btn-sm <?= $categoryId === $category->getId() ? 'btn-primary' : 'btn-outline' ?>"
                       href="index.php?action=mod5_articles&amp;category_id=<?= h($category->getId()) ?>">
                        <?= h($category->getName()) ?>
                        <span class="badge"><?= h($category->getArticleCount()) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($articles === []): ?>
            <div class="card empty-state">
                <div class="icon-badge" aria-hidden="true">&#128218;</div>
                <p>Aucun article publié pour le moment dans cette catégorie.</p>
                <a class="btn btn-outline" href="index.php?action=mod5_articles">Voir tous les articles</a>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($articles as $item): ?>
                    <?php /** @var ArticleModel $item */ ?>
                    <article class="card">
                        <div class="card-header">
                            <span class="badge"><?= h($item->getCategoryName()) ?></span>
                            <span class="muted" style="font-size:.8rem;"><?= h($item->getPublishedAt() ?? $item->getCreatedAt() ?? '—') ?></span>
                        </div>
                        <h2><?= h($item->getTitle()) ?></h2>
                        <p class="muted">
                            <?= h(mb_substr($item->getContent(), 0, 160)) ?><?= mb_strlen($item->getContent()) > 160 ? '&hellip;' : '' ?>
                        </p>
                        <p class="muted" style="font-size:.85rem;">Par <strong><?= h($item->getAuthorName()) ?></strong></p>
                        <a class="btn btn-primary btn-sm"
                           href="index.php?action=mod5_articles&amp;article_id=<?= h($item->getId()) ?>">Lire l'article</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<script>
    (function () {
        var form = document.getElementById('articleSearchForm');
        if (!form) return;
        form.addEventListener('submit', function (event) {
            var keyword = form.elements['keyword'].value.trim();
            var error = document.getElementById('keyword-error');
            var message = keyword.length < 2 || keyword.length > 100
                ? 'Saisissez entre 2 et 100 caractères.' : '';
            if (error) error.textContent = message;
            if (message) event.preventDefault();
        });
    })();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
