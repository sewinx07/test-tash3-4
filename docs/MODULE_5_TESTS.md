# Module 5 — Checklist de tests manuels

**Périmètre :** Articles & sensibilisation (`categories` + `articles`), Front Office, Espace professionnel et Back Office.

---

## 0. Préparation

- [ ] Base importée depuis `database.sql` **ou** migration appliquée sur une base existante :
      `migrations/2026_11_30_module5_constraints.sql`.
- [ ] Avant la migration, vérifier qu'aucun titre d'article n'est dupliqué :
      ```sql
      SELECT title, COUNT(*) AS total
      FROM articles
      GROUP BY title
      HAVING total > 1;
      ```
      Supprimer/renommer les doublons avant d'ajouter l'index `UNIQUE`.
- [ ] Comptes de démonstration disponibles (mot de passe : `Hippocrates2026!`) :
      - Admin : `admin@hippocrates.com`
      - Professionnel 1 : `pro@hippocrates.com`
      - Professionnel 2 : `pro2@hippocrates.com`
      - Utilisateur : `user@hippocrates.com`
- [ ] Serveur Apache + MySQL démarrés (XAMPP).

---

## 1. Front Office — lecture et filtrage

URL : `index.php?action=mod5_articles` (connecté avec `user@hippocrates.com`).

| # | Action | Résultat attendu |
|---|--------|------------------|
| FO-1 | Ouvrir la page | Seuls les articles `published` sont listés. |
| FO-2 | Cliquer sur une catégorie | La liste est filtrée sur cette catégorie. |
| FO-3 | Lire le badge d'une catégorie | Le compteur ne compte **que** les articles publiés. |
| FO-4 | Rechercher un mot-clé (2 à 100 caractères) | Les résultats restent limités aux articles publiés. |
| FO-5 | Rechercher un mot-clé de 1 caractère | Message d'erreur, aucun résultat affiché. |
| FO-6 | Ouvrir un article publié | Le lecteur affiche l'article, sa catégorie et son auteur. |
| FO-7 | Forcer l'URL avec l'id d'un article `draft`, `pending` ou `rejected` | Aucun article affiché (le lecteur public refuse les statuts non publiés). |
| FO-8 | Vérifier les échappements | Les caractères `<`, `>`, `"` d'un titre/contenu sont affichés en texte, jamais interprétés. |

---

## 2. Espace professionnel — CRUD articles

URL : `index.php?action=mod5_manage` (connecté avec `pro@hippocrates.com`).

### 2.1 Lecture et isolation

| # | Action | Résultat attendu |
|---|--------|------------------|
| PRO-1 | Ouvrir la page | Le titre du tableau indique **« Mes articles »**. |
| PRO-2 | Comparer avec `pro2@hippocrates.com` | Chaque professionnel ne voit que ses propres articles. |
| PRO-3 | Tenter de modifier l'article d'un autre pro (id forgé dans le formulaire) | Message « Article introuvable ou modification non autorisée. » |
| PRO-4 | Tenter de supprimer l'article d'un autre pro (id forgé) | Message « Suppression impossible : article introuvable ou non autorisé. » |

### 2.2 Création

| # | Action | Résultat attendu |
|---|--------|------------------|
| PRO-5 | Créer un article avec un titre de 5 à 200 caractères, une catégorie et un contenu ≥ 20 caractères, statut **Brouillon** | Article créé, visible dans « Mes articles », absente du blog FO. |
| PRO-6 | Créer un article avec le statut **En attente de validation** | Article créé en `pending`, absent du blog FO. |
| PRO-7 | Titre de 4 caractères | Erreur JS immédiate **et** erreur PHP si le JS est contourné. |
| PRO-8 | Contenu de 19 caractères | Erreur JS immédiate **et** erreur PHP si le JS est contourné. |
| PRO-9 | Aucune catégorie sélectionnée | Erreur « Veuillez sélectionner une catégorie valide. » |
| PRO-10 | Catégorie inexistante (valeur forgée) | Erreur « La catégorie sélectionnée n'existe pas. » |
| PRO-11 | Créer deux articles avec le **même titre** (casse différente incluse) | Erreur « Un article portant ce titre existe déjà. » |
| PRO-12 | Forcer le statut `published` via les outils du navigateur | Erreur « Seul un administrateur peut publier ou rejeter un article. » |
| PRO-13 | Forcer le statut `rejected` via les outils du navigateur | Même erreur ; l'article n'est pas créé. |
| PRO-14 | Après une erreur, vérifier le formulaire | Les valeurs saisies (titre, contenu, catégorie, statut) sont conservées. |

### 2.3 Modification

| # | Action | Résultat attendu |
|---|--------|------------------|
| PRO-15 | Cliquer sur « Modifier » pour un de ses articles | Le formulaire est pré-rempli et l'action devient `mod5_article_update`. |
| PRO-16 | Modifier le titre/contenu/catégorie et enregistrer | Les changements sont persistés, le message de succès s'affiche. |
| PRO-17 | Modifier un article en gardant son propre titre | Aucune erreur d'unicité (l'article courant est exclu du contrôle). |
| PRO-18 | Renommer un article avec le titre d'un autre article | Erreur d'unicité, aucune modification en base. |
| PRO-19 | Modifier un article `published` (créé par l'admin) | L'article repasse en `pending` et `published_at` devient `NULL`. |
| PRO-20 | Vérifier le statut proposé lors de l'édition | Un pro ne voit que **Brouillon** et **En attente** ; pas de publication. |

### 2.4 Suppression

| # | Action | Résultat attendu |
|---|--------|------------------|
| PRO-21 | Supprimer un de ses articles après confirmation | L'article disparaît de la liste et du blog s'il était publié. |
| PRO-22 | Annuler la confirmation | Aucune suppression. |
| PRO-23 | Soumettre le formulaire de suppression sans jeton CSRF | HTTP 403 « Jeton CSRF invalide ou expiré. » |

---

## 3. Back Office — articles et catégories

URL : `index.php?action=mod5_manage` (connecté avec `admin@hippocrates.com`).

### 3.1 Articles

| # | Action | Résultat attendu |
|---|--------|------------------|
| BO-1 | Ouvrir la page | Le titre indique **« Tous les articles »** et tous les auteurs sont visibles. |
| BO-2 | Créer un article avec le statut **Publié** | `published_at` est renseigné (`NOW()`) et l'article apparaît immédiatement dans le blog FO. |
| BO-3 | Passer un article `pending` en `published` via la liste | `published_at` est renseigné, l'article apparaît dans le blog. |
| BO-4 | Passer un article `published` en `rejected` | `published_at` devient `NULL`, l'article disparaît du blog. |
| BO-5 | Repasser cet article en `published` | Un nouvel horodatage `published_at` est généré. |
| BO-6 | Modifier un article publié en gardant `published` | `published_at` est conservé (pas de réécriture). |
| BO-7 | Modifier le titre d'un article avec un titre existant | Erreur d'unicité, aucune modification. |
| BO-8 | Supprimer un article | L'article est supprimé, la liste et le blog sont à jour. |

### 3.2 Catégories

| # | Action | Résultat attendu |
|---|--------|------------------|
| BO-9 | Créer une catégorie avec un nom de 2 à 100 caractères | Catégorie créée, visible dans le tableau et dans les filtres FO. |
| BO-10 | Créer une catégorie avec un nom déjà utilisé (casse différente incluse) | Erreur « Ce nom de catégorie existe déjà. » |
| BO-11 | Créer une catégorie avec un nom de 1 caractère | Erreur JS et erreur PHP. |
| BO-12 | Description > 255 caractères | Erreur JS et erreur PHP. |
| BO-13 | Modifier le nom d'une catégorie | Mise à jour persistée, les articles restent rattachés. |
| BO-14 | Modifier une catégorie en utilisant le nom d'une autre | Erreur d'unicité. |
| BO-15 | Supprimer une catégorie **vide** | Suppression réussie. |
| BO-16 | Supprimer une catégorie **contenant des articles** depuis l'interface | Bouton « Supprimer » désactivé avec une infobulle explicative. |
| BO-17 | Forcer le POST `mod5_category_delete` sur une catégorie non vide | Message « Suppression impossible : cette catégorie contient encore des articles. » |
| BO-18 | Vérifier la contrainte SQL (facultatif) | La base refuse aussi la suppression (`ON DELETE RESTRICT`). |

---

## 4. Vérifications SQL

À exécuter dans phpMyAdmin pour confirmer les règles :

```sql
-- 1. Unicité des titres (doit renvoyer 0 ligne)
SELECT title, COUNT(*) AS total
FROM articles
GROUP BY title
HAVING total > 1;

-- 2. published_at cohérent avec le statut (doit renvoyer 0 ligne)
SELECT id, title, status, published_at
FROM articles
WHERE (status = 'published' AND published_at IS NULL)
   OR (status <> 'published' AND published_at IS NOT NULL);

-- 3. Compteur FO : articles publiés par catégorie
SELECT c.name, COUNT(a.id) AS published_articles
FROM categories c
LEFT JOIN articles a
       ON a.category_id = c.id
      AND a.status = 'published'
GROUP BY c.id, c.name
ORDER BY c.name;

-- 4. Contraintes présentes
SHOW CREATE TABLE articles;
```

---

## 5. Critères de validation

- [ ] Tous les tests FO, PRO et BO passent.
- [ ] Aucune erreur PHP/PDO visible dans les logs Apache.
- [ ] Les messages d'erreur sont affichés avec échappement HTML.
- [ ] Les règles sont appliquées **côté serveur**, même si le JavaScript est désactivé ou contourné.
- [ ] Le dépôt Git est propre (`git status`) et les commits de l'étape sont présents.
