<?php
declare(strict_types=1);

/**
 * MODULE 5 — Enregistrement des routes Articles & sensibilisation.
 * CORE : fichier chargé automatiquement par index.php (routes/*.php).
 * Ce routeur ne traite que les actions préfixées par « mod5_ ».
 */
if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/ArticleController.php';

switch ($action) {
    /* ------------------ Front Office : blog & lecteur ------------------ */
    case 'mod5_articles':
        Security::requireAuth();
        $pageTitle = 'Articles & sensibilisation — Hippocrates';
        $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;
        $articleId  = isset($_GET['article_id']) ? (int)$_GET['article_id'] : null;
        $searchKeyword = trim((string)($old['article_search'] ?? ''));
        $articles   = ArticleController::publishedArticles($categoryId, $searchKeyword);
        // En FO, le compteur ne doit révéler que les articles publiés.
        $categories = ArticleController::allCategories(true);
        $article    = ($articleId > 0) ? ArticleController::findArticle($articleId) : null;
        $readerMode = $article !== null;
        require __DIR__ . '/../views/module_5/user_articles.php';
        $routeHandled = true;
        break;

    case 'mod5_articles_search':
        ArticleController::searchArticles();
        break;

    /* ------------------ Espace pro / Back Office : gestion ------------------ */
    case 'mod5_manage':
        Security::requireAnyRole('professionnel', 'admin');
        $pageTitle = 'Gestion des articles — Hippocrates';
        // Un professionnel ne voit que ses propres articles, l'admin voit tout.
        $articles  = ArticleController::managedArticles();
        $categories = ArticleController::allCategories();
        $isAdmin   = (($_SESSION['role'] ?? '') === 'admin');
        require __DIR__ . '/../views/module_5/manage_articles.php';
        $routeHandled = true;
        break;

    /* ------------------ POST : articles ------------------ */
    case 'mod5_article_create':
        ArticleController::articleCreate();
        break;

    case 'mod5_article_update':
        ArticleController::articleUpdate();
        break;

    case 'mod5_article_delete':
        ArticleController::articleDelete();
        break;

    case 'mod5_article_status':
        ArticleController::articleStatus();
        break;

    /* ------------------ POST : catégories ------------------ */
    case 'mod5_category_create':
        ArticleController::categoryCreate();
        break;

    case 'mod5_category_update':
        ArticleController::categoryUpdate();
        break;

    case 'mod5_category_delete':
        ArticleController::categoryDelete();
        break;
}
