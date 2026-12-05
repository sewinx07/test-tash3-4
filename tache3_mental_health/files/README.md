# Tache 3 — Santé mentale

Application PHP autonome (MVC) regroupant :

- **Journal d'humeur** : date/heure, niveau 1 à 10, facteurs Sommeil / Travail / Relations / Sport / Motivation, note.
- **Exercices d'activité** : titre, type d'activité, durée en minutes.

Chaque entité est reliée à un utilisateur (`user_id`), et les listes utilisent une jointure SQL avec `users` pour afficher le nom de l'utilisateur.

## Prérequis

- PHP 8+ avec `pdo_mysql`
- MySQL 8+ ou MariaDB 10.4+ (colonne générée + contraintes `CHECK`)
- Apache (XAMPP/WAMP) ou `php -S`

## Installation

1. Copier le dossier `tache3_mental_health` dans `C:\xampp\htdocs\` (ou la racine web du serveur).
2. Démarrer Apache et MySQL.
3. Importer `database.sql` dans phpMyAdmin. Le script crée la base `mental_health_db`, les 3 tables et les données de démonstration.
4. Vérifier les identifiants PDO dans `config/database.php` :

```php
$dsn = 'mysql:host=localhost;dbname=mental_health_db;charset=utf8mb4';
self::$pdo = new PDO($dsn, 'root', '', [ /* ... */ ]);
```

5. Ouvrir `http://localhost/tache3_mental_health/index.php`.

## Comptes de démonstration

Mot de passe commun : `Hippocrates2026!`

| Rôle | E-mail | Accès |
|---|---|---|
| Administrateur | `admin@mental.local` | Back Office (toutes les données) |
| Utilisateur | `user@mental.local` | Front Office (ses données) |
| Utilisateur | `user2@mental.local` | Front Office (ses données) |
| Utilisateur | `user3@mental.local` | Front Office (ses données) |

## Structure MVC

```
index.php                  Contrôleur frontal
config/database.php        Singleton PDO
config/Security.php        Rôles + CSRF
models/                    UserModel, MoodEntryModel, ActivityExerciseModel
controllers/               AuthController, MentalHealthController
routes/                    auth_routes.php, mental_health_routes.php
views/layouts/             layout.php (FO), layout_admin.php (BO), CSS
views/mental_health/       Vues FO et BO des deux entités
database.sql               Schéma + données de démonstration
```

## Règles métier

- Niveau d'humeur entre **1 et 10** (PHP + contrainte SQL).
- Date/heure de l'entrée **jamais dans le futur**.
- **Une seule entrée d'humeur par utilisateur et par jour** (vérification PHP + clé unique SQL).
- Durée d'un exercice : **entier positif de 1 à 600 minutes**.
- Type d'activité limité à : marche, course, natation, vélo, yoga, musculation, autre.
- Suppression d'un utilisateur **bloquée** tant qu'il possède des entrées ou des exercices (`ON DELETE RESTRICT`).
- Suppression d'une entrée ou d'un exercice : définitive, sans impact sur l'utilisateur.

## Sécurité

- Sessions sécurisées, expiration après 30 minutes.
- CSRF sur chaque formulaire POST.
- PDO avec requêtes préparées et paramètres nommés uniquement.
- Échappement de toutes les sorties avec `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Aucune requête SQL dans les vues.

## Validation

Chaque formulaire possède :

1. une validation JavaScript avec messages à côté des champs ;
2. une validation PHP équivalente côté serveur ;
3. la conservation des valeurs saisies en cas d'erreur (messages flash en session).

## Remarque SQL

`mood_entries.entry_date` est une colonne générée (`DATE(entry_datetime)`) utilisée par la clé unique `(user_id, entry_date)`. Elle n'est jamais insérée par l'application.
