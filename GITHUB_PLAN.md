# Hippocrates — Plan de collaboration GitHub

> Projet Web Technologies — ESPRIT 2026-2027
> 6 comptes GitHub · 6 branches · 6 modules · **0 conflit de fusion**

---

## 1. Règle d'or : un membre = une branche = 6 fichiers

Aucun membre ne modifie le core partagé ni un fichier appartenant à un autre membre.

| Périmètre | Fichiers | Propriétaire exclusif |
|---|---|---|
| **CORE (sur `main`)** | `index.php`, `config/database.php`, `config/Security.php`, `views/layouts/*`, `database.sql`, `README.md`, `GITHUB_PLAN.md` | Chef de projet, **avant** la création des branches |
| **Module 1** | `models/UserModel.php`, `models/HealthProfileModel.php`, `controllers/UserSecurityController.php`, `routes/module_1_routes.php`, `views/module_1/auth_and_profile.php`, `views/module_1/admin_users.php` | Adam Dhahri |
| **Module 2** | `models/SportProgramModel.php`, `models/WorkoutSessionModel.php`, `controllers/ActivityController.php`, `routes/module_2_routes.php`, `views/module_2/user_activity.php`, `views/module_2/pro_programs.php` | Taha Gmir |
| **Module 3** | `models/FoodModel.php`, `models/MealModel.php`, `controllers/NutritionController.php`, `routes/module_3_routes.php`, `views/module_3/user_nutrition.php`, `views/module_3/admin_foods.php` | Abderahmen Laroussi |
| **Module 4** | `models/ConsultationSlotModel.php`, `models/AppointmentModel.php`, `controllers/AppointmentController.php`, `routes/module_4_routes.php`, `views/module_4/user_appointments.php`, `views/module_4/manage_appointments.php` | Mohamed Amine Bahrouni |
| **Module 5** | `models/CategoryModel.php`, `models/ArticleModel.php`, `controllers/ArticleController.php`, `routes/module_5_routes.php`, `views/module_5/user_articles.php`, `views/module_5/manage_articles.php` | Yassine Derbel |
| **Module 6** | `models/RelaxationExerciseModel.php`, `models/MoodEntryModel.php`, `controllers/MentalHealthController.php`, `routes/module_6_routes.php`, `views/module_6/user_mental.php`, `views/module_6/admin_exercises.php` | Adem Jlassi |

**Conséquence :** les 36 fichiers sont disjoints. Deux développeurs ne modifient jamais la même ligne, donc `git merge` ne produit aucun conflit.

---

## 2. Initialisation unique sur `main` (chef de projet)

```bash
cd Hippocrates
git init
git checkout -b main
git add index.php config/ database.sql views/layouts/ README.md GITHUB_PLAN.md
git commit -m "chore(core): initialise Hippocrates core (PDO, Security, layouts, schema)"
git remote add origin https://github.com/<COMPTE_CHEF>/Hippocrates.git
git push -u origin main
```

Chaque membre clone ensuite ce dépôt **une seule fois** :

```bash
git clone https://github.com/<COMPTE_CHEF>/Hippocrates.git
cd Hippocrates
git config user.name "Prenom Nom"
git config user.email "prenom.nom@esprit.tn"
```

---

## 3. Tableau de bord GitHub — 24 issues (poids identique)

Chaque membre reçoit **4 issues de poids égal** (taille M, 3 points chacune). Le total est de 24 issues et de 72 points, soit **12 points par membre** : charge parfaitement équilibrée.

Légende commune aux 24 issues :

- **Type :** Feature
- **Priorité :** High
- **Taille :** M (3 points)
- **Dépendance :** core `main` uniquement (jamais une autre branche)
- **Définition de terminé (DoD) commune :** `php -l` passe sur tous les `.php` du module ; aucune requête SQL dans les modèles ; chaque formulaire POST possède un champ `csrf_token` ; toute variable dynamique est échappée avec `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` ; validation JS active sur chaque formulaire.

### MEMBRE 1 — Adam Dhahri — Utilisateurs & sécurité

| # | Titre | Livrables | Critères d'acceptation |
|---|---|---|---|
| ISSUE-01 | `[M1.1] UML & base de données — Utilisateurs` | Diagramme de classes `UserModel` / `HealthProfileModel`, MCD/M LD des tables `users` et `health_profiles`, vérification des contraintes `UNIQUE`, `FK` et `ENUM`. | Les 2 tableaux sont conformes à `database.sql` ; `user_id` est `UNIQUE` ; suppression en cascade documentée. |
| ISSUE-02 | `[M1.2] MVC — Modèles + UserSecurityController` | 2 modèles data-only + contrôleur Auth/`CRUD` profil et utilisateurs. | `password_hash()` / `password_verify()`, `session_regenerate_id(true)`, `requireRole('admin')`, PDO préparé, validation serveur. |
| ISSUE-03 | `[M1.3] Vue Front Office + validation JS` | `views/module_1/auth_and_profile.php` (login, register, profil santé). | 3 modes via `$viewMode` ; JS sur login/register/profil ; jeton CSRF caché ; style Medilab. |
| ISSUE-04 | `[M1.4] Vue Back Office + test de sécurité` | `views/module_1/admin_users.php` (stats + CRUD table). | Stats card, formulaire création, selects rôle/statut auto-soumis, suppression ; test CSRF + test rôle `user` refusé (403). |

### MEMBRE 2 — Taha Gmir — Activité physique

| # | Titre | Livrables | Critères d'acceptation |
|---|---|---|---|
| ISSUE-05 | `[M2.1] UML & base de données — Activité` | Diagramme `SportProgramModel` / `WorkoutSessionModel`, MLD `sport_programs` + `workout_sessions`. | FK `program_id` en `SET NULL`, index `(user_id, session_date)`, types `ENUM level` validés. |
| ISSUE-06 | `[M2.2] MVC — Modèles + ActivityController` | 2 modèles + contrôleur CRUD séances et programmes. | Totaux minutes/calories calculés serveur ; `requireAuth()` pour les séances ; `requireRole('professionnel')` pour les programmes. |
| ISSUE-07 | `[M2.3] Vue Front Office + validation JS` | `views/module_2/user_activity.php`. | Journal des séances, historique, totaux, date `YYYY-MM-DD` contrôlée côté client ; CSRF ; style Medilab. |
| ISSUE-08 | `[M2.4] Vue Espace Pro + test de sécurité` | `views/module_2/pro_programs.php`. | CRUD programmes complet ; test rôle `user` redirigé ; test injection SQL via `title` neutralisé par requête préparée. |

### MEMBRE 3 — Abderahmen Laroussi — Nutrition

| # | Titre | Livrables | Critères d'acceptation |
|---|---|---|---|
| ISSUE-09 | `[M3.1] UML & base de données — Nutrition` | Diagramme `FoodModel` / `MealModel`, MLD `foods` + `meals`. | `meal_type ENUM`, quantité `DECIMAL`, FK `food_id` en `CASCADE`, index `(user_id, meal_date)`. |
| ISSUE-10 | `[M3.2] MVC — Modèles + NutritionController` | 2 modèles + contrôleur CRUD repas et aliments. | Calcul automatique calories/macros à partir de `quantity/100` ; `requireAuth()` repas ; `requireRole('admin')` catalogue. |
| ISSUE-11 | `[M3.3] Vue Front Office + validation JS` | `views/module_3/user_nutrition.php`. | Tracker quotidien, carte de totaux, validation JS quantité et date ; CSRF ; style Medilab. |
| ISSUE-12 | `[M3.4] Vue Back Office + test de sécurité` | `views/module_3/admin_foods.php`. | CRUD catalogue complet ; test rôle `user` refusé ; test XSS dans `name` échappé. |

### MEMBRE 4 — Mohamed Amine Bahrouni — Rendez-vous

| # | Titre | Livrables | Critères d'acceptation |
|---|---|---|---|
| ISSUE-13 | `[M4.1] UML & base de données — Rendez-vous` | Diagramme `ConsultationSlotModel` / `AppointmentModel`, MLD `consultation_slots` + `appointments`. | FK `slot_id` en `SET NULL`, `status ENUM`, index `(professional_id, slot_date)`. |
| ISSUE-14 | `[M4.2] MVC — Modèles + AppointmentController` | 2 modèles + contrôleur réservation/report/annulation et validation. | Slot passé à `booked` à la réservation et `available` à l'annulation ; garde `requireAnyRole('professionnel','admin')` sur la gestion. |
| ISSUE-15 | `[M4.3] Vue Front Office + validation JS` | `views/module_4/user_appointments.php`. | Formulaire réservation, historique, JS datefuture obligatoire ; CSRF ; style Medilab. |
| ISSUE-16 | `[M4.4] Vue Pro/Admin + test de sécurité` | `views/module_4/manage_appointments.php`. | Layout AdminLTE si admin, Pro sinon ; table de validation statut + notes ; test de dépassement de rôle côté client. |

### MEMBRE 5 — Yassine Derbel — Articles & sensibilisation

| # | Titre | Livrables | Critères d'acceptation |
|---|---|---|---|
| ISSUE-17 | `[M5.1] UML & base de données — Articles` | Diagramme `CategoryModel` / `ArticleModel`, MLD `categories` + `articles`. | FK `category_id` `CASCADE`, `status ENUM`, index `(status)` et `(category_id)`. |
| ISSUE-18 | `[M5.2] MVC — Modèles + ArticleController` | 2 modèles + contrôleur lecture filtrée, publication et modération. | Lecteur limité à `status='published'` ; `published_at` renseigné à la publication ; gardes `requireAuth()` / `requireAnyRole()`. |
| ISSUE-19 | `[M5.3] Vue Front Office + validation JS` | `views/module_5/user_articles.php`. | Blog + filtre catégorie (GET) + lecteur `article_id` ; échappement du contenu ; style Medilab. |
| ISSUE-20 | `[M5.4] Vue Pro/Admin + test de sécurité` | `views/module_5/manage_articles.php`. | Publication pro, modération admin, CRUD catégories ; test qu'un pro ne puisse pas publier directement ; CSRF. |

### MEMBRE 6 — Adem Jlassi — Bien-être mental

| # | Titre | Livrables | Critères d'acceptation |
|---|---|---|---|
| ISSUE-21 | `[M6.1] UML & base de données — Bien-être` | Diagramme `RelaxationExerciseModel` / `MoodEntryModel`, MLD `relaxation_exercises` + `mood_entries`. | Échelles 1-10 documentées, FK `exercise_id` `SET NULL`, index `(user_id, entry_date)`. |
| ISSUE-22 | `[M6.2] MVC — Modèles + MentalHealthController` | 2 modèles + contrôleur humeurs et exercices. | Validation 1-10 serveur, statistiques moyennes humeur/stress, `requireRole('admin')` exercices. |
| ISSUE-23 | `[M6.3] Vue Front Office + validation JS` | `views/module_6/user_mental.php`. | Tracker humeur/stress, lecteur de relaxation guidé JS, validation 1-10, CSRF, style Medilab. |
| ISSUE-24 | `[M6.4] Vue Back Office + test de sécurité` | `views/module_6/admin_exercises.php`. | CRUD exercices complet ; test rôle `user` refusé ; test JS contourné côté serveur (MoodEntry > 10 rejeté). |

---

## 4. Commandes terminal exactes — un bloc par compte GitHub

Remplacez `<COMPTE_CHEF>` par le nom d'utilisateur GitHub du dépôt source et `<VOTRE_COMPTE>` par le vôtre. Les chemins de `git add` sont **exhaustifs** : aucun autre fichier ne peut être indexé.

### Compte 1 — Adam Dhahri

```bash
git checkout main
git pull origin main
git checkout -b feature/module-1-users-security

git add models/UserModel.php models/HealthProfileModel.php \
        controllers/UserSecurityController.php \
        routes/module_1_routes.php \
        views/module_1/auth_and_profile.php views/module_1/admin_users.php

git commit -m "feat(module-1): users, security, health profile and admin CRUD"
git push -u origin feature/module-1-users-security
```

### Compte 2 — Taha Gmir

```bash
git checkout main
git pull origin main
git checkout -b feature/module-2-activity

git add models/SportProgramModel.php models/WorkoutSessionModel.php \
        controllers/ActivityController.php \
        routes/module_2_routes.php \
        views/module_2/user_activity.php views/module_2/pro_programs.php

git commit -m "feat(module-2): workout sessions, calorie totals and pro programs"
git push -u origin feature/module-2-activity
```

### Compte 3 — Abderahmen Laroussi

```bash
git checkout main
git pull origin main
git checkout -b feature/module-3-nutrition

git add models/FoodModel.php models/MealModel.php \
        controllers/NutritionController.php \
        routes/module_3_routes.php \
        views/module_3/user_nutrition.php views/module_3/admin_foods.php

git commit -m "feat(module-3): meal tracking, macro calculation and food catalog"
git push -u origin feature/module-3-nutrition
```

### Compte 4 — Mohamed Amine Bahrouni

```bash
git checkout main
git pull origin main
git checkout -b feature/module-4-appointments

git add models/ConsultationSlotModel.php models/AppointmentModel.php \
        controllers/AppointmentController.php \
        routes/module_4_routes.php \
        views/module_4/user_appointments.php views/module_4/manage_appointments.php

git commit -m "feat(module-4): appointment booking and consultation validation"
git push -u origin feature/module-4-appointments
```

### Compte 5 — Yassine Derbel

```bash
git checkout main
git pull origin main
git checkout -b feature/module-5-articles

git add models/CategoryModel.php models/ArticleModel.php \
        controllers/ArticleController.php \
        routes/module_5_routes.php \
        views/module_5/user_articles.php views/module_5/manage_articles.php

git commit -m "feat(module-5): health blog, publishing and moderation"
git push -u origin feature/module-5-articles
```

### Compte 6 — Adem Jlassi

```bash
git checkout main
git pull origin main
git checkout -b feature/module-6-mental-health

git add models/RelaxationExerciseModel.php models/MoodEntryModel.php \
        controllers/MentalHealthController.php \
        routes/module_6_routes.php \
        views/module_6/user_mental.php views/module_6/admin_exercises.php

git commit -m "feat(module-6): mood tracking and relaxation exercises"
git push -u origin feature/module-6-mental-health
```

---

## 5. Pull Requests et fusion sans conflit

1. Chaque membre ouvre une PR vers `main` avec le titre de son issue groupée (ex. `feat(module-3): nutrition`).
2. Description de la PR à copier :

```markdown
## Modules livrés
- Modèles : 2 entités data-only (aucune requête SQL)
- Contrôleur : CRUD complet, PDO préparé, CSRF, validation serveur, gardes de rôle
- Routeur : `routes/module_X_routes.php` (chargement automatique par index.php)
- Vues : 1 Front Office Medilab + 1 Back/Pro Office AdminLTE

## Vérifications
- [ ] `php -l` OK sur les 6 fichiers
- [ ] Aucun fichier du core partagé modifié
- [ ] Aucun fichier d'un autre module modifié
- [ ] CSRF + `htmlspecialchars` + validation JS présents
```

3. Le chef de projet fusionne les 6 PR **dans n'importe quel ordre** :

```bash
git checkout main
git pull origin main
git merge --no-ff feature/module-1-users-security -m "merge: module 1"
git merge --no-ff feature/module-2-activity         -m "merge: module 2"
git merge --no-ff feature/module-3-nutrition        -m "merge: module 3"
git merge --no-ff feature/module-4-appointments     -m "merge: module 4"
git merge --no-ff feature/module-5-articles         -m "merge: module 5"
git merge --no-ff feature/module-6-mental-health    -m "merge: module 6"
git push origin main
```

## 6. Règles de non-conflit (à relire avant chaque commit)

- ✅ Ne modifier **que** ses 6 fichiers (voir tableau §1).
- ✅ Ne jamais éditer `index.php` : les routeurs sont chargés automatiquement via `glob('routes/*.php')`.
- ✅ Ne jamais éditer `config/Security.php` : `Security::requireRole()`, `requireAuth()` et les helpers CSRF sont partagés.
- ✅ Ne jamais éditer `views/layouts/*` ni `database.sql`.
- ✅ Ne jamais toucher un fichier dont le nom contient le numéro d'un autre module.
- ✅ Une seule branche par membre, un seul commit de fonctionnalité par membre.
- ✅ En cas de besoin d'une nouvelle table, écrire la demande dans l'issue du chef de projet, **pas** dans `database.sql`.

## 7. Planning de validation final (après les 6 fusions)

| Ordre | Test | Résultat attendu |
|---|---|---|
| 1 | Importer `database.sql` dans phpMyAdmin | Base `hippocrates_db` créée, 12 tables, 6 comptes de démonstration |
| 2 | Se connecter avec `user@hippocrates.com` / `Hippocrates2026!` | Redirection vers `mod1_profile` |
| 3 | Se connecter avec `pro@hippocrates.com` / `Hippocrates2026!` | Redirection vers `mod4_manage` |
| 4 | Se connecter avec `admin@hippocrates.com` / `Hippocrates2026!` | Redirection vers `mod1_admin_users` |
| 5 | Soumettre un POST sans `csrf_token` | Erreur 403 « Jeton CSRF invalide ou expiré » |
| 6 | Accéder à `mod1_admin_users` avec un compte `user` | Erreur 403 |
| 7 | Parcourir les 6 modules depuis la navigation | Chaque écran s'affiche sans erreur PHP |
| 8 | Laisser la session inactive 31 minutes puis rafraîchir | Déconnexion automatique vers `mod1_login` |
