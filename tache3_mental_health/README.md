# Tache 3 — Santé mentale

Application PHP autonome (MVC) regroupant :

- **Journal d'humeur** : date/heure, niveau 1 à 10, facteurs Sommeil / Travail / Relations / Sport / Motivation, note.
- **Exercices d'activité** : titre, type d'activité, durée en minutes, date/heure planifiée facultative.

Chaque entité est reliée à un utilisateur (`user_id`), et les listes utilisent une jointure SQL avec `users` pour afficher le nom de l'utilisateur.

L'application ajoute également :

- un **espace utilisateur** avec barre latérale fixe (identique au back office, liens réservés au front office) ;
- une **recherche d'exercices** par titre et par type d'activité, combinable, insensible à la casse ;
- des **notifications e-mail/SMS** à l'utilisateur et aux administrateurs lors de chaque ajout ;
- des **rappels in-app** pour les actions planifiées (fenêtre de 15 minutes + éléments en retard), avec « OK / Vu » et « Rappeler plus tard ».

## Prérequis

- PHP 8+ avec `pdo_mysql` (et `openssl` pour SMTP STARTTLS)
- MySQL 8+ ou MariaDB 10.4+ (colonne générée + contraintes `CHECK`)
- Apache (XAMPP/WAMP) ou `php -S`
- Un serveur SMTP et/ou une passerelle SMS HTTP pour les notifications (facultatif en développement)

## Installation

1. Copier le dossier `tache3_mental_health` dans `C:\xampp\htdocs\` (ou la racine web du serveur).
2. Démarrer Apache et MySQL.
3. Créer le fichier `.env` à partir de l'exemple :

   ```bash
   cp .env.example .env
   ```

   Puis renseigner les identifiants MySQL et, si besoin, les paramètres SMTP/SMS.
   `.env` est ignoré par Git : aucun secret n'est versionné.

4. Importer `database.sql` dans phpMyAdmin. Le script crée la base `mental_health_db`, toutes les tables (utilisateurs, humeur, exercices, notifications, rappels) et les données de démonstration.

   Sur une base **déjà existante**, appliquer uniquement les migrations :

   ```bash
   mysql -u root mental_health_db < migrations/001_notifications_up.sql
   mysql -u root mental_health_db < migrations/002_reminders_up.sql
   ```

   Chaque migration possède un script `*_down.sql` qui annule ses changements
   (tables et colonnes ajoutées uniquement, sans perte de données métier).

5. Ouvrir `http://localhost/tache3_mental_health/index.php`.

### Configuration de la base

`config/database.php` lit désormais les variables d'environnement :

| Variable | Défaut |
|---|---|
| `DB_HOST` | `localhost` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `mental_health_db` |
| `DB_USER` | `root` |
| `DB_PASS` | *(vide)* |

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
index.php                     Contrôleur frontal
config/env.php                Chargement du fichier .env
config/database.php           Singleton PDO (variables d'environnement)
config/Security.php           Rôles + CSRF
models/                       UserModel, MoodEntryModel, ActivityExerciseModel
controllers/                  AuthController, MentalHealthController
routes/                       auth_routes.php, mental_health_routes.php
services/                     NotificationService + canaux e-mail/SMS
views/layouts/                layout.php, layout_user.php (FO), layout_admin.php (BO), CSS
views/mental_health/          Vues FO et BO des deux entités
migrations/                   Migrations réversibles (up/down)
bin/                          Scripts planifiés (scan + pré-alertes)
tests/                        Lanceur de tests PHP autonome
database.sql                  Schéma + données de démonstration
```

## Fonctionnalités

### Espace utilisateur

Toutes les pages du front office utilisent `views/layouts/layout_user.php` :
barre latérale fixe, navigation réservée aux pages utilisateur (journal d'humeur,
exercices), bouton burger sur mobile, fermeture au clavier, lien de déconnexion.
Aucun lien d'administration n'est exposé.

### Recherche d'exercices

Sur « Mes exercices d'activité », le formulaire accepte :

- `q` : recherche partielle sur le titre (insensible à la casse, `LIKE` échappé) ;
- `type` : filtre par type d'activité ;
- les deux paramètres sont combinables et conservés après soumission.

Les requêtes sont préparées et paramétrées. Une recherche sans résultat affiche
« Aucun résultat » sans perdre les critères saisis.

### Notifications e-mail / SMS

À chaque création d'entrée d'humeur ou d'exercice, `NotificationService::onModelCreated()`
notifie :

1. l'utilisateur propriétaire de l'enregistrement ;
2. les administrateurs configurés dans `ADMIN_NOTIFICATION_EMAILS` / `ADMIN_NOTIFICATION_PHONES`.

Chaque destinataire/canal est enregistré dans la table `notifications` avec une clé
unique `(entity_type, entity_id, recipient, channel)` : un second appel ne renvoie
donc rien (pas de doublon). Les échecs fournisseur sont journalisés dans
`storage/logs/` et ne bloquent jamais l'ajout. L'élément n'est marqué `notified_at`
que si tous les envois requis ont réussi ; un scan ultérieur réessaie les lignes en échec.

Les canaux sont interchangeables via `NotificationService::setChannels()` (utilisé
par les tests) : `EmailChannel` (SMTP natif, STARTTLS/AUTH LOGIN) et `SmsChannel`
(passerelle HTTP JSON générique, jeton Bearer facultatif).

### Variables d'environnement

| Variable | Rôle |
|---|---|
| `MAIL_ENABLED` | `true` pour activer l'envoi d'e-mails |
| `MAIL_HOST`, `MAIL_PORT` | Serveur SMTP (ex. `smtp.example.com`, `587`) |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | Identifiants SMTP |
| `MAIL_ENCRYPTION` | `tls`, `ssl` ou vide |
| `MAIL_FROM`, `MAIL_FROM_NAME` | Expéditeur |
| `SMS_ENABLED` | `true` pour activer les SMS |
| `SMS_HTTP_URL` | URL de la passerelle (POST JSON `{to, message, sender}`) |
| `SMS_HTTP_TOKEN` | Jeton Bearer facultatif |
| `SMS_SENDER` | Nom d'expéditeur SMS |
| `ADMIN_NOTIFICATION_EMAILS` | E-mails admin, séparés par des virgules |
| `ADMIN_NOTIFICATION_PHONES` | Téléphones admin, séparés par des virgules |
| `NOTIFICATION_SCAN_LIMIT` | Taille de lot du scan (défaut 100) |
| `APP_TIMEZONE` | Fuseau applicatif (défaut `Africa/Tunis`) |
| `REMINDER_WINDOW_MINUTES` | Fenêtre des rappels in-app (défaut 15) |
| `REMINDER_PREALERT_ENABLED` | `true` pour envoyer la pré-alerte e-mail/SMS |

Si aucun contact admin n'est défini, seul l'utilisateur est notifié.
Si aucun canal (`MAIL_ENABLED`/`SMS_ENABLED`) n'est actif, aucun envoi n'a lieu :
les enregistrements restent à notifier et seront traités dès qu'un canal sera activé.

### Tâches planifiées

Le scan rattrape les enregistrements créés sans notification (import, panne,
insertion manuelle) et enregistre chaque passage dans `notification_scan_runs` :

```bash
php bin/scan-notifications.php
```

Exemple de cron (toutes les 5 minutes) :

```cron
*/5 * * * * cd /chemin/tache3_mental_health && php bin/scan-notifications.php >> storage/logs/scan.log 2>&1
```

Pré-alerte facultative des actions planifiées (e-mail/SMS, un seul envoi par exercice) :

```bash
php bin/send-reminders.php 15 100
```

### Rappels in-app

- Endpoint `GET index.php?action=mh_reminders_due` : renvoie uniquement les
  éléments planifiés de l'utilisateur connecté, dans la fenêtre courante ou en retard.
- Endpoint `POST index.php?action=mh_reminder_state` : enregistre « Vu »
  (`dismissed_at`) ou « Rappeler plus tard » (`snoozed_until`, 5/10/30 minutes),
  protégé par CSRF et limité au propriétaire de l'élément.
- L'état est stocké par utilisateur et par élément dans `reminder_states`.
- Le front office vérifie au chargement puis toutes les 45 secondes, et au retour
  d'onglet. Une seule boîte de dialogue liste tous les rappels : titre, type,
  date/heure localisée, description, lien vers l'élément, boutons d'action.
- Accessibilité : `role="dialog"`, `aria-modal`, piège de focus, fermeture par
  `Échap`, bouton de fermeture, toast `aria-live`. Mise en page responsive.
- Toute modification de la date planifiée d'un exercice réinitialise l'état
  « Vu / Rappeler plus tard » des utilisateurs concernés.

## Règles métier

- Niveau d'humeur entre **1 et 10** (PHP + contrainte SQL).
- Date/heure de l'entrée **jamais dans le futur**.
- **Une seule entrée d'humeur par utilisateur et par jour** (vérification PHP + clé unique SQL).
- Durée d'un exercice : **entier positif de 1 à 600 minutes**.
- Type d'activité limité à : marche, course, natation, vélo, yoga, musculation, autre.
- Date planifiée facultative, au format `YYYY-MM-DD HH:MM` (validée côté PHP et JS).
- Suppression d'un utilisateur **bloquée** tant qu'il possède des entrées ou des exercices (`ON DELETE RESTRICT`).
- Suppression d'une entrée ou d'un exercice : définitive, sans impact sur l'utilisateur.

## Sécurité

- Sessions sécurisées, expiration après 30 minutes.
- CSRF sur chaque formulaire POST, y compris les endpoints JSON de rappels.
- PDO avec requêtes préparées et paramètres nommés uniquement.
- Échappement de toutes les sorties avec `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Aucune requête SQL dans les vues.
- Secrets uniquement dans `.env` (ignoré par Git) ; contacts admin jamais codés en dur.
- Endpoints de rappels limités à l'utilisateur authentifié (isolation par `user_id`).

## Validation

Chaque formulaire possède :

1. une validation JavaScript avec messages à côté des champs ;
2. une validation PHP équivalente côté serveur ;
3. la conservation des valeurs saisies en cas d'erreur (messages flash en session).

## Tests

Le projet n'utilise pas de framework de test : un lanceur autonome exécute les
scénarios sur une base MySQL de test (transactions annulées après chaque test).

```bash
php tests/run.php
```

Couverture :

- recherche par titre (partielle, insensible à la casse), par type, combinée,
  vide, sans correspondance et vue « Aucun résultat » ;
- notifications utilisateur + admin sur e-mail et SMS, absence de doublon,
  détection par scan, résilience aux pannes fournisseur et reprise ;
- rappels : fenêtre de 15 minutes + retards, « Vu », report, isolation entre
  utilisateurs et pré-alerte unique.

## Remarque SQL

`mood_entries.entry_date` est une colonne générée (`DATE(entry_datetime)`) utilisée par la clé unique `(user_id, entry_date)`. Elle n'est jamais insérée par l'application.
