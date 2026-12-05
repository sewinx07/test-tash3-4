# Tache 4 — G.RV (Gestion des Rendez-vous)

Application PHP autonome (MVC) regroupant :

- **Rendez-vous (R.V)** : filtre, plats, raison, notes, date/heure de début, lieu.
- **Rappels** : R.V associé, filtre, date/heure du rappel, fréquence, statut.

Chaque entité est reliée à un utilisateur (`user_id`). Les listes utilisent une
jointure SQL : `appointments JOIN users`, et
`reminders JOIN appointments JOIN users`.

## Prérequis

- PHP 8+ avec `pdo_mysql`
- MySQL 8+ ou MariaDB 10.4+ (clés étrangères, `CHECK`, `ENUM`)
- Apache (XAMPP/WAMP) ou `php -S`

## Installation

1. Copier le dossier `tache4_grv` dans `C:\xampp\htdocs\` (ou la racine web du serveur).
2. Démarrer Apache et MySQL.
3. Importer `database.sql` dans phpMyAdmin. Le script crée la base `grv_db`, les 3 tables et les données de démonstration.
4. Vérifier les identifiants PDO dans `config/database.php` :

```php
$dsn = 'mysql:host=localhost;dbname=grv_db;charset=utf8mb4';
self::$pdo = new PDO($dsn, 'root', '', [ /* ... */ ]);
```

5. Ouvrir `http://localhost/tache4_grv/index.php`.

## Comptes de démonstration

Mot de passe commun : `Hippocrates2026!`

| Rôle | E-mail | Accès |
|---|---|---|
| Administrateur | `admin@grv.local` | Back Office (tous les R.V et rappels) |
| Utilisateur | `user@grv.local` | Front Office (ses R.V et rappels) |
| Utilisateur | `user2@grv.local` | Front Office (ses R.V et rappels) |
| Utilisateur | `user3@grv.local` | Front Office (ses R.V et rappels) |

## Structure MVC

```
index.php                  Contrôleur frontal
config/database.php        Singleton PDO
config/Security.php        Rôles + CSRF
models/                    UserModel, AppointmentModel, ReminderModel
controllers/               AuthController, GrvController
routes/                    auth_routes.php, grv_routes.php
views/layouts/             layout.php (FO), layout_admin.php (BO), CSS
views/grv/                 Vues FO et BO des deux entités
database.sql               Schéma + données de démonstration
```

## Règles métier

- La date de début d'un **nouveau R.V** ne peut pas être dans le passé.
  En modification, un R.V historique peut être conservé tel quel ; toute
  nouvelle date doit rester future.
- **Aucun doublon** `(user_id, start_datetime)` : vérification PHP + clé unique SQL.
- Le rappel doit être **strictement antérieur** au début du R.V associé.
- Fréquence autorisée : `once` (Ponctuel), `daily` (Quotidien), `weekly` (Hebdomadaire).
- Statut autorisé : `active` (Active), `disabled` (Désactivée).
- L'utilisateur d'un rappel est **déduit du R.V** : aucune incohérence possible.
- Suppression d'un R.V : ses rappels sont supprimés en cascade (`ON DELETE CASCADE`),
  et l'interface affiche le nombre de rappels concernés avant confirmation.
- Suppression d'un utilisateur **bloquée** tant qu'il possède des R.V ou des rappels
  (`ON DELETE RESTRICT`).

## Sécurité

- Sessions sécurisées, expiration après 30 minutes.
- CSRF sur chaque formulaire POST.
- PDO avec requêtes préparées et paramètres nommés uniquement.
- Échappement de toutes les sorties avec `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Aucune requête SQL dans les vues.
- Contrôle de propriété en Front Office : un utilisateur ne peut modifier que
  ses propres R.V et rappels (clause `AND user_id = :uid`).

## Validation

Chaque formulaire possède :

1. une validation JavaScript avec messages à côté des champs ;
2. une validation PHP équivalente côté serveur ;
3. la conservation des valeurs saisies en cas d'erreur (messages flash en session).

## Remarques sur les champs

- `filtre` : catégorie ou tag du R.V / du rappel (texte libre, obligatoire, 1 à 100 caractères).
- `plats` : préférence alimentaire liée au R.V (texte libre, optionnel, 255 caractères max).
- `reminders.remind_at` : date/heure de déclenchement du rappel ; pour une fréquence
  quotidienne ou hebdomadaire, elle sert de première occurrence.
