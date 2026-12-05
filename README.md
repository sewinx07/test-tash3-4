# Hippocrates

**Plateforme web de suivi du bien-être et de mise en relation avec les professionnels de santé**
**Web platform for wellbeing tracking and connection with healthcare professionals**

> Projet de technologies web — ESPRIT, promotion 2026-2027
> PHP 8+ · MVC · PDO · MySQL · JavaScript · CSS

---

## Sommaire / Table of contents

1. [Présentation / Overview](#1-présentation--overview)
2. [Équipe et modules / Team and modules](#2-équipe-et-modules--team-and-modules)
3. [Architecture MVC](#3-architecture-mvc)
4. [Sécurité / Security](#4-sécurité--security)
5. [Installation](#5-installation)
6. [Comptes de démonstration / Demo accounts](#6-comptes-de-démonstration--demo-accounts)
7. [Scénarios de validation / Validation scenarios](#7-scénarios-de-validation--validation-scenarios)
8. [Workflow GitHub](#8-workflow-github)
9. [Schéma de la base / Database schema](#9-schéma-de-la-base--database-schema)
10. [English quick reference](#10-english-quick-reference)

---

## 1. Présentation / Overview

**FR.** Hippocrates est une application web qui accompagne chaque utilisateur dans le suivi de son bien-être : activité physique, nutrition, rendez-vous avec des professionnels de santé, articles de sensibilisation et santé mentale. Elle propose trois espaces distincts : un **Front Office** (utilisateurs, style Medilab), un **Espace Professionnel** (professionnels de santé) et un **Back Office** (administrateurs, style AdminLTE).

**EN.** Hippocrates is a web application that helps users track their wellbeing: physical activity, nutrition, appointments with healthcare professionals, awareness articles and mental health. It provides three distinct spaces: a **Front Office** (users, Medilab style), a **Professional Space** (healthcare professionals) and a **Back Office** (administrators, AdminLTE style).

### Fonctionnalités / Features

| Module | Domaine | Front Office | Pro / Admin |
|---|---|---|---|
| 1 | Utilisateurs & sécurité | Inscription, connexion, profil santé CRUD | Administration complète des comptes et rôles |
| 2 | Activité physique | Journal des séances, totaux minutes/calories | CRUD des programmes sportifs |
| 3 | Nutrition | Tracker quotidien, calcul automatique des macros | CRUD du catalogue alimentaire |
| 4 | Rendez-vous | Réservation, report, annulation | Validation des consultations et gestion des créneaux |
| 5 | Articles & sensibilisation | Blog filtrable et lecteur d'articles | Publication et modération, CRUD catégories |
| 6 | Bien-être mental | Suivi humeur/stress, guide de relaxation | CRUD des exercices de relaxation |

---

## 2. Équipe et modules / Team and modules

Chaque membre a reçu **exactement la même charge** : 2 modèles, 1 contrôleur, 1 routeur et 2 vues, soit 6 fichiers exclusifs et 4 issues de poids identique.

| # | Membre | Module | Branche GitHub |
|---|---|---|---|
| 1 | Adam Dhahri | Gestion des utilisateurs & sécurité | `feature/module-1-users-security` |
| 2 | Taha Gmir | Activité physique | `feature/module-2-activity` |
| 3 | Abderahmen Laroussi | Nutrition | `feature/module-3-nutrition` |
| 4 | Mohamed Amine Bahrouni | Rendez-vous | `feature/module-4-appointments` |
| 5 | Yassine Derbel | Articles et sensibilisation | `feature/module-5-articles` |
| 6 | Adem Jlassi | Bien-être mental | `feature/module-6-mental-health` |

Le plan de collaboration complet (24 issues et commandes git) se trouve dans [`GITHUB_PLAN.md`](GITHUB_PLAN.md).

---

## 3. Architecture MVC

### 3.1 Arborescence

```
Hippocrates/
├── index.php                      Contrôleur frontal — CORE (jamais édité par les membres)
├── database.sql                   Schéma complet (12 tables) + données de démonstration
├── README.md                      Documentation FR/EN
├── GITHUB_PLAN.md                 24 issues + commandes git des 6 comptes
├── config/
│   ├── database.php               Singleton PDO — CORE
│   └── Security.php               RBAC + CSRF partagés — CORE
├── models/                        12 entités data-only (2 par module)
│   ├── UserModel.php              [M1]
│   ├── HealthProfileModel.php     [M1]
│   ├── SportProgramModel.php      [M2]
│   ├── WorkoutSessionModel.php    [M2]
│   ├── FoodModel.php              [M3]
│   ├── MealModel.php              [M3]
│   ├── ConsultationSlotModel.php  [M4]
│   ├── AppointmentModel.php       [M4]
│   ├── CategoryModel.php          [M5]
│   ├── ArticleModel.php           [M5]
│   ├── RelaxationExerciseModel.php[M6]
│   └── MoodEntryModel.php         [M6]
├── controllers/                   6 contrôleurs (1 par module)
│   ├── UserSecurityController.php [M1] (étend Security)
│   ├── ActivityController.php     [M2]
│   ├── NutritionController.php    [M3]
│   ├── AppointmentController.php  [M4]
│   ├── ArticleController.php      [M5]
│   └── MentalHealthController.php [M6]
├── routes/                        6 routeurs auto-chargés par index.php
│   ├── module_1_routes.php        mod1_*
│   ├── module_2_routes.php        mod2_*
│   ├── module_3_routes.php        mod3_*
│   ├── module_4_routes.php        mod4_*
│   ├── module_5_routes.php        mod5_*
│   └── module_6_routes.php        mod6_*
└── views/
    ├── layouts/                   Coquilles partagées — CORE
    │   ├── hippocrates.css              Palette Hippocrates + typographies Cambria/Calibri
    │   ├── layout.php             Front Office (Medilab)
    │   ├── layout_pro.php         Espace Professionnel
    │   └── layout_admin.php       Back Office (AdminLTE)
    ├── module_1/                  auth_and_profile.php · admin_users.php
    ├── module_2/                  user_activity.php · pro_programs.php
    ├── module_3/                  user_nutrition.php · admin_foods.php
    ├── module_4/                  user_appointments.php · manage_appointments.php
    ├── module_5/                  user_articles.php · manage_articles.php
    └── module_6/                  user_mental.php · admin_exercises.php
```

### 3.2 Rôle des couches

- **Modèles** (`models/*.php`) : propriétés `private` typées, constructeur vide, getters/setters et `fromArray(array $row): self`. **Zéro SQL, zéro logique métier.**
- **Contrôleurs** (`controllers/*.php`) : requêtes PDO préparées, validation serveur, `password_hash()` / `password_verify()`, vérification CSRF et gardes `Security::requireRole()`.
- **Routeurs** (`routes/module_X_routes.php`) : associent chaque action `modX_*` à une méthode du contrôleur et à une vue. Chaque routeur pose `if ($routeHandled) { return; }` pour garantir qu'une seule action est traitée.
- **Vues** (`views/module_X/*.php`) : construction du HTML dans `ob_start()` / `ob_get_clean()`, puis inclusion d'un layout partagé. Chaque sortie dynamique passe par `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **Core partagé** : `config/database.php`, `config/Security.php`, `index.php`, `views/layouts/*` et `database.sql` sont initialisés une fois sur `main` et ne sont jamais modifiés par les membres.

### 3.3 Cycle d'une requête

```
Navigateur
   │  GET index.php?action=mod3_nutrition
   ▼
index.php  → session sécurisée + en-têtes + extraction des messages flash
   │
   ├─ require config/database.php + config/Security.php
   ├─ foreach (glob('routes/*.php')) : inclusion des 6 routeurs
   │        └─ module_3_routes.php reconnaît "mod3_nutrition"
   │              ├─ Security::requireAuth()
   │              ├─ NutritionController::myMeals() / dailyTotals() / allFoods()
   │              └─ require views/module_3/user_nutrition.php
   │                    ├─ ob_start() → HTML
   │                    └─ require views/layouts/layout.php → document complet
   └─ $routeHandled = true → fin
```

**Palette Hippocrates :** `#0B3C49` Bleu pétrole · `#1B998B` Vert santé · `#E8F5F2` Vert menthe · `#1F2D3D` Anthracite.
**Typographie :** titres `Cambria`, corps `Calibri`.

---

## 4. Sécurité / Security

| Protection | Implémentation |
|---|---|
| **Sessions sécurisées** | `session.use_strict_mode=1`, `session.cookie_httponly=1`, `session.cookie_samesite=Lax` configurés **avant** `session_start()`. |
| **Expiration** | 30 minutes d'inactivité (`1800` s) : la session est vidée et détruite puis recréée. |
| **En-têtes HTTP** | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Content-Security-Policy`. |
| **CSRF** | Jeton aléatoire de 32 octets dans `$_SESSION['csrf_token']`, champ caché `csrf_token` dans **chaque** formulaire POST, vérifié par `hash_equals()` via `Security::verifyCsrfToken()`. |
| **Injection SQL** | 100 % de requêtes préparées avec marqueurs nommés et `PDO::ATTR_EMULATE_PREPARES => false`. |
| **XSS** | `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` sur toute variable dynamique dans les vues et les layouts. |
| **Mots de passe** | `password_hash()` à l'inscription, `password_verify()` à la connexion, jamais stockés en clair. |
| **Fixation de session** | `session_regenerate_id(true)` après connexion et inscription. |
| **Contrôle d'accès** | `Security::requireAuth()`, `requireRole()` et `requireAnyRole()` côté serveur : un simple masquage d'un bouton ne protège rien. |
| **Validation** | Validation JavaScript pour l'expérience utilisateur **et** validation PHP redondante côté serveur. |
| **Comptes bloqués** | Un compte `status='blocked'` ne peut pas se connecter. |

> **Note pédagogique :** la CSP autorise `'unsafe-inline'` pour les scripts afin que la validation JavaScript des formulaires reste lisible dans le code des vues. En production, ces scripts seraient déplacés dans un fichier `.js` externe et la CSP durcie.

---

## 5. Installation

### 5.1 Prérequis

- XAMPP (Apache + PHP 8+ + MySQL/MariaDB) ou WAMP/LAMP équivalent.
- Extension PHP `pdo_mysql` activée.
- Navigateur moderne avec JavaScript activé.

### 5.2 Étapes

1. Copier le dossier `Hippocrates` dans `C:\xampp\htdocs\` (ou le répertoire web de votre serveur).
2. Démarrer **Apache** et **MySQL** depuis le panneau de contrôle XAMPP.
3. Ouvrir **phpMyAdmin** (`http://localhost/phpmyadmin`) puis importer `database.sql` :
   - Onglet **Importer** → choisir `database.sql` → **Exécuter**.
   - La base `hippocrates_db` et ses 12 tables sont créées avec les données de démonstration.
4. Vérifier les identifiants PDO dans `config/database.php` :

```php
$dsn = 'mysql:host=localhost;dbname=hippocrates_db;charset=utf8mb4';
self::$pdo = new PDO($dsn, 'root', '', [ /* ... */ ]);
```

5. Ouvrir `http://localhost/Hippocrates/index.php` dans le navigateur.
6. Se connecter avec l'un des comptes de démonstration ci-dessous.

### 5.3 Configuration de la base (si nécessaire)

Si votre MySQL utilise un autre utilisateur ou mot de passe, modifiez **uniquement** `config/database.php` (fichier core). Aucun autre fichier ne contient d'identifiants de connexion.

### 5.4 Vérification rapide

```bash
# Vérification de la syntaxe de tous les fichiers PHP
C:\xampp\php\php.exe -l index.php
for %f in (config\*.php controllers\*.php models\*.php routes\*.php views\module_*\*.php views\layouts\*.php) do @C:\xampp\php\php.exe -l "%f"
```

---

## 6. Comptes de démonstration / Demo accounts

Tous les comptes utilisent le mot de passe **`Hippocrates2026!`**.

| Rôle | E-mail | Identifiant | Redirection après connexion |
|---|---|---|---|
| Administrateur | `admin@hippocrates.com` | `admin` | `mod1_admin_users` (Back Office) |
| Professionnel | `pro@hippocrates.com` | `dr_sophie` | `mod4_manage` (Espace Pro) |
| Professionnel | `pro2@hippocrates.com` | `dr_karim` | `mod4_manage` (Espace Pro) |
| Utilisateur | `user@hippocrates.com` | `sophie_m` | `mod1_profile` (Front Office) |
| Utilisateur | `user2@hippocrates.com` | `karim_b` | `mod1_profile` (Front Office) |
| Utilisateur | `user3@hippocrates.com` | `ines_t` | `mod1_profile` (Front Office) |

Promouvoir un compte depuis phpMyAdmin (onglet SQL) :

```sql
UPDATE users SET role = 'admin'         WHERE email = 'user@hippocrates.com';
UPDATE users SET role = 'professionnel' WHERE email = 'user2@hippocrates.com';
UPDATE users SET status = 'active'      WHERE id = 4;
```

---

## 7. Scénarios de validation / Validation scenarios

### 7.1 Sécurité (transverse)

| # | Action | Résultat attendu |
|---|---|---|
| T1 | Soumettre un formulaire après avoir supprimé le champ `csrf_token` dans les outils de développement | Erreur **403** « Jeton CSRF invalide ou expiré ». |
| T2 | Ouvrir `index.php?action=mod1_admin_users` avec `user@hippocrates.com` | Erreur **403** : accès refusé. |
| T3 | Saisir `<script>alert(1)</script>` dans un champ texte (ex. titre d'article) | Le texte est affiché tel quel, aucune fenêtre JavaScript. |
| T4 | Laisser la session inactive plus de 30 minutes puis rafraîchir | Redirection vers `mod1_login`. |
| T5 | Noter l'identifiant de session avant et après la connexion | L'identifiant change (`session_regenerate_id`). |

### 7.2 Module 1 — Utilisateurs & sécurité

1. Créer un compte via `mod1_register` avec un mot de passe faible → le JS puis le PHP affichent une erreur.
2. Créer un compte valide → connexion automatique et redirection vers `mod1_profile`.
3. Renseigner âge/poids/taille/notes puis enregistrer → l'aperçu et l'IMC se mettent à jour.
4. Se connecter en admin → créer un utilisateur `professionnel`, changer son statut en `blocked`, puis vérifier qu'il ne peut plus se connecter.

### 7.3 Module 2 — Activité physique

1. En tant qu'utilisateur, ajouter une séance (date, durée 30, calories 180) → la ligne apparaît dans l'historique et les totaux augmentent.
2. Saisir une date invalide → le JS bloque l'envoi ; contourner le JS → le PHP rejette également.
3. En tant que professionnel, créer un programme puis l'assigner à un utilisateur.

### 7.4 Module 3 — Nutrition

1. Ajouter un repas avec `100 g` de riz complet (111 kcal/100 g) → le total calories affiche 111.
2. Modifier la quantité à `200 g` → le total passe à 222 ; les macros sont recalculées.
3. En admin, ajouter un aliment puis le supprimer → vérifier l'intégrité des repas liés.

### 7.5 Module 4 — Rendez-vous

1. Réserver un créneau `available` → le créneau passe à `booked` et le rendez-vous apparaît en `pending`.
2. Annuler le rendez-vous → le créneau redevient `available`.
3. Tenter de réserver une date passée → rejet JS puis rejet serveur.
4. En tant que pro/admin, confirmer le rendez-vous et ajouter des notes de suivi.

### 7.6 Module 5 — Articles

1. Filtrer le blog par catégorie → seuls les articles `published` de cette catégorie s'affichent.
2. Ouvrir un article via `article_id` → le lecteur affiche le contenu intégral échappé.
3. En tant que professionnel, créer un article en `pending` → il n'apparaît pas dans le blog.
4. En admin, passer l'article en `published` → `published_at` est renseigné et l'article apparaît.

### 7.7 Module 6 — Bien-être mental

1. Saisir une humeur `11` → le JS bloque ; contourner le JS → le PHP refuse (échelle 1-10).
2. Ajouter une entrée quotidienne → les statistiques moyennes humeur/stress se mettent à jour.
3. Lancer le guide de respiration depuis le lecteur de relaxation → le minuteur démarre/s'arrête.
4. En admin, créer/modifier/supprimer un exercice de relaxation.

---

## 8. Workflow GitHub

Le dépôt est organisé en une branche `main` (core partagé) et six branches de fonctionnalités, une par membre. Chaque membre ne commite **que ses 6 fichiers**.

```bash
# Exemple pour le membre 3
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

Les 24 issues prêtes à copier, les blocs de commandes des 6 comptes et l'ordre de fusion se trouvent dans [`GITHUB_PLAN.md`](GITHUB_PLAN.md). Comme les fichiers sont strictement disjoints, les fusions se font dans n'importe quel ordre sans conflit.

### Règles pour les membres

1. Ne jamais modifier `index.php`, `config/*`, `views/layouts/*`, `database.sql` ou un fichier d'un autre module.
2. Ne jamais créer de routeur en dehors de `routes/module_X_routes.php`.
3. Toute nouvelle action doit être préfixée par `modX_` pour être reconnue par le routeur du module.
4. Toute sortie dynamique est échappée ; tout formulaire POST contient le jeton CSRF.
5. Vérifier la syntaxe avec `php -l` avant de committer.

---

## 9. Schéma de la base / Database schema

`database.sql` définit la base `hippocrates_db` et **12 tables** avec clés étrangères et index :

| # | Table | Module | Rôle |
|---|---|---|---|
| 1 | `users` | partagé | Comptes, rôles (`user`, `professionnel`, `admin`), statut |
| 2 | `health_profiles` | M1 | Profil santé (1:1 avec `users`) |
| 3 | `sport_programs` | M2 | Programmes sportifs des professionnels |
| 4 | `workout_sessions` | M2 | Séances d'entraînement des utilisateurs |
| 5 | `foods` | M3 | Catalogue alimentaire (valeurs pour 100 g) |
| 6 | `meals` | M3 | Repas quotidiens (quantité en grammes) |
| 7 | `consultation_slots` | M4 | Créneaux de consultation disponibles |
| 8 | `appointments` | M4 | Rendez-vous et suivi |
| 9 | `categories` | M5 | Catégories d'articles |
| 10 | `articles` | M5 | Articles et modération |
| 11 | `relaxation_exercises` | M6 | Exercices de relaxation |
| 12 | `mood_entries` | M6 | Humeur et stress quotidiens (échelle 1-10) |

---

## 10. English quick reference

- **Stack:** PHP 8+, MySQL, PDO, vanilla JavaScript, CSS.
- **Architecture:** single front controller (`index.php`), MVC per module, 6 auto-loaded route files (`routes/module_*_routes.php`).
- **Roles:** `user` (Front Office), `professionnel` (Professional Space), `admin` (Back Office).
- **Security:** secure session settings before `session_start()`, 30-minute idle timeout, CSRF tokens with `hash_equals()`, prepared statements, `password_hash()`/`password_verify()`, `session_regenerate_id()`, `htmlspecialchars()` escaping, role guards, HTTP security headers.
- **Demo login:** `user@hippocrates.com` / `Hippocrates2026!` (also `pro@hippocrates.com` and `admin@hippocrates.com`).
- **Install:** copy into `htdocs`, start Apache + MySQL, import `database.sql`, open `http://localhost/Hippocrates/index.php`.
- **Collaboration:** 6 disjoint 6-file workloads, 24 equal-weight issues, 6 branches, conflict-free merges. See `GITHUB_PLAN.md`.

---

**Hippocrates — Votre santé, votre espace, vos données.**
