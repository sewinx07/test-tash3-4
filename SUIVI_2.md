# Hippocrates — État d'avancement « Suivi 2 »

> Audit statique réalisé le 29/11/2026 — périmètre : 6 modules + core.
> Aucun fichier du projet n'a été modifié ; ce document est un livrable de préparation à la séance de coaching.

---

## 1. Résultat express

| Vérification | Résultat |
|---|---|
| Fichiers PHP analysés | **42 fichiers**, `php -l` OK sur 100 % (PHP `C:\xampp\php\php.exe`) |
| Modules livrés | 6 modules, 12 tables, 36 fichiers exclusifs (2 modèles + 1 contrôleur + 1 routeur + 2 vues par module) |
| Architecture MVC | Respectée : modèles data-only, contrôleurs PDO + validation, routeurs auto-chargés, vues avec layouts |
| POO | Respectée : classes typées, propriétés privées, singleton PDO, héritage `Security` |
| PDO | Requêtes préparées et marqueurs nommés généralisés |
| Validation JS + PHP | Présente dans les 6 modules, avec quelques divergences détaillées ci-dessous |
| Traçabilité Git | **Non conforme** : `git status` → `fatal: not a git repository`, aucun dossier `.git` |
| GitHub Projects | Plan textuel uniquement (`GITHUB_PLAN.md`, 24 issues) : aucun tableau de suivi effectivement créé localement |

**À dire en séance :** le code est déjà très avancé ; l'écart majeur porte sur la traçabilité (Git + Project Board) et sur la profondeur des règles métiers avancées.

## 2. Conformité transversale (core)

| Exigence | Constat | Nuance / écart |
|---|---|---|
| **MVC** | 12 modèles (aucune requête SQL), 6 contrôleurs (PDO + validation), 6 routeurs auto-chargés par `glob()` (`index.php:77-82`), 12 vues avec `ob_start()` + layout. 54 actions `modX_*` sans doublon (10/8/8/10/10/8). | « Zéro logique métier » dans les modèles (`README.md:118`) est trop absolu : `MealModel.php:149-153` calcule les calories, `UserModel.php:110-113` déduit `hasHealthProfile()`. |
| **POO** | `declare(strict_types=1)` partout, propriétés privées typées, getters/setters, `fromArray(array $row): self`, singleton `final` PDO (`config/database.php:7-37`), `UserSecurityController extends Security`. | — |
| **PDO** | `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES => false` (`config/database.php:29-33`) ; toutes les données variables passent par `prepare()` + marqueurs nommés, aucune concaténation d'entrée utilisateur. | Quelques `->query()` sur du SQL constant (ex. `UserSecurityController.php:271`, `ActivityController.php:267`) : l'affirmation « 100 % de requêtes préparées » (`README.md:156`) est inexacte. |
| **Sécurité** | Session sécurisée avant `session_start()` (`index.php:11-14`), timeout 1800 s (`:16-23`), `session_regenerate_id(true)` au login, en-têtes + CSP (`:28-31`), CSRF 32 octets + `hash_equals()` (`Security.php:53-76`), jeton dans les 37 formulaires POST, RBAC avec 403, `h()`/`htmlspecialchars` sur les sorties, bcrypt, anti-brute-force 5 tentatives/300 s. | CSP `'unsafe-inline'` assumé pour la validation JS ; pas de `cookie_secure`, `base-uri`, `object-src`, `form-action` ; le timeout ne régénère pas l'ID de session. |
| **Traçabilité** | `GITHUB_PLAN.md` décrit 24 issues, 6 branches et l'ordre de fusion. | **Aucun dépôt Git** (`fatal: not a git repository`, aucun `.git`) : ni commits, ni branches, ni PR, ni board. Aucun livrable UML/MCD pour les 6 issues de modélisation. URL d'installation `localhost/Hippocrates` (`README.md:190`) alors que le dossier est `new`. |

**Vérification syntaxique complémentaire :** `C:\xampp\php\php.exe -l` exécuté sur les **42 fichiers PHP** → **aucune erreur** (l'audit core n'avait pas de binaire PHP dans son `PATH`).

## 3. État par module

### Module 1 — Utilisateurs & sécurité (Adam Dhahri)

**Jointure.** `health_profiles.user_id → users.id` en `UNIQUE` + `ON DELETE CASCADE` (`database.sql:33-42`) : relation **1 utilisateur → 0..1 profil**. Jointure effective en `LEFT JOIN` avec alias `profile_*` (`UserSecurityController.php:206-211`), réinjectés dans `UserModel` (`UserModel.php:126-128`).

**CRUD.** Utilisateurs : Create `register()` `:60-115` (rôle forcé à `user`) et `createUser()` admin `:355-406` ; Read `allUsers()` + stats `:204-286` ; Update `updateUser()` `:408-456` **limité à `role` et `status`** ; Delete `deleteUser()` `:458-472` (self interdit). Profil santé : `saveProfile()` `:323-328` fait **Create + Update** par `INSERT … ON DUPLICATE KEY UPDATE`, Read `findProfile()` `:194-201`, Delete `deleteProfile()` `:340-349`. Routes `mod1_*` (`routes/module_1_routes.php:17-80`).

**Front / Back.** FO `views/module_1/auth_and_profile.php` : login `:36-98`, register `:100-167`, profil `:169-279`, piloté par `$viewMode`. Back `views/module_1/admin_users.php` : formulaire de création `:44-83`, tableau `:100-153`, `<select>` de rôle/statut auto-soumis `:120-135`, suppression `:140-144`. Pas de vue pro dédiée : les professionnels sont redirigés vers `mod4_manage` (`UserSecurityController.php:51`).

**Validation.** JS et PHP cohérents pour register (username `^[A-Za-z0-9_]{3,30}$`, e-mail, mot de passe ≥ 8 avec maj/min/chiffre, confirmation : `auth_and_profile.php:160-163` / `UserSecurityController.php:70-91`) ; login plus strict côté PHP (verrouillage 5 tentatives / 5 min `:133-165`). Profil : JS bornes âge 1-120, poids 20-400, taille 80-250, notes ≤ 1000 (`auth_and_profile.php:271-274`) vs PHP `ctype_digit`/`is_numeric`/`mb_strlen` + « au moins un champ requis » (`:303-317`). Divergences : JS accepte un âge décimal, oublie la règle « au moins un champ », et `String.length` (UTF-16) diffère de `mb_strlen`.

**Sécurité.** CSRF sur toutes les méthodes mutantes (`:62,119,177,295,343,358,411,461`), PDO préparé, échappement via `h()`, gardes `requireAuth` et `requireRole('admin')`. Limites : `SELECT u.*` charge le hash du mot de passe dans l'entité (`:206-211`) ; `saveProfile()` efface les champs vides en `NULL` (`:331-335`) ; `deleteUser()` ne vérifie ni l'existence de la cible ni la règle du dernier admin (`:458-472`) ; `requireAuth()` ne teste pas `status`, donc un compte `blocked` garde l'accès au profil (`Security.php:14-25`).

**Règles métiers déjà implémentées.** Hachage/vérification du mot de passe, blocage des comptes `blocked` **au login**, unicité username/e-mail, anti-brute-force par session, auto-protection de son propre compte, protection du dernier admin actif, calcul IMC + catégories OMS (`:223-266`), statistiques.

**Règles avancées à proposer.** Changement/réinitialisation de mot de passe, vérification d'e-mail, journal d'audit des changements de rôle et de statut, historique des mesures du profil santé avec graphique IMC, consentement RGPD explicite sur les notes médicales, contrôle effectif du `status` à chaque requête (pas seulement au login).

**Écarts prioritaires.**
1. Update utilisateur limité à rôle/statut (`UserSecurityController.php:408-456`).
2. Upsert destructeur du profil santé (`:323-335`).
3. Hash de mot de passe exposé dans `UserModel` (`:206` + `UserModel.php:122`).
4. `deleteUser()` sans garde « dernier admin » (`:458-472`).
5. IMC calculé deux fois : `$bmiSummary` inutilisé (`routes:47`) vs recalcul dans la vue (`auth_and_profile.php:237-244`) ; âge décimal toléré en JS, refusé en PHP.

### Module 2 — Activité physique (Taha Gmir)

**Jointure.** `workout_sessions.user_id → users.id` en `CASCADE`, `workout_sessions.program_id → sport_programs.id` en `SET NULL` (`database.sql:66-79`) : l'historique survit à la suppression d'un programme. `sport_programs.professional_id → users.id` en `CASCADE`, `assigned_user_id → users.id` en `SET NULL` (`:48-61`). Jointures `LEFT JOIN sport_programs` (`ActivityController.php:116-120,237-241`) et `JOIN users pro` (`:193-196,218-223`).

**CRUD.** Complet sur les deux entités : séances `createSession()` `:282-351`, `mySessions()/sessionTotals()/weeklyProgress()` `:113-188`, `updateSession()` `:353-431`, `deleteSession()` `:433-449` ; programmes `createProgram()` `:455-512`, `allPrograms()/myPrograms()` `:191-232`, `updateProgram()` `:514-585` (assignation incluse `:570-572`), `deleteProgram()` `:587-608`. Routes `mod2_*` (`routes/module_2_routes.php:17-62`). Aucun endpoint dédié à l'assignation seule.

**Front / Pro.** FO `views/module_2/user_activity.php` : cartes de stats `:52-68`, formulaire `:73-116`, historique `:144-186`, édition `:193-239`, suppression `:240-245`. Pro `views/module_2/pro_programs.php` : formulaire `:59-104`, tableau `:122-162`, édition `:169-217`, suppression `:218-223`. Données calculées puis ignorées : `$weekly`, `$userWeight` (`module_2_routes.php:23-24`).

**Validation.** JS date réelle `isRealDate()`, durée 1-600, calories 0-5000, note ≤ 255 (`user_activity.php:257-298`) ; PHP ajoute « pas de date future » (`:301-305`), calories **facultatives** avec estimation MET (`:309,333-335`), et `mb_strlen` (`:315`). Incohérence majeure : `required` sur calories et JS strict (`:91,213,288`) rendent l'estimation automatique inaccessible depuis l'UI ; `updateSession()` exige des calories non vides (`:385`) contrairement au create. Pro : JS et PHP cohérents, PHP plus strict sur l'existence/propriété du programme et l'assignabilité du patient (`:66-73,491-492,558-562`).

**Sécurité.** PDO préparé partout, CSRF sur les 6 méthodes mutantes (`:285,356,436,458,517,590`), `h()` systématique, IDs toujours issus de la session, propriété vérifiée (`findSession` filtre `user_id` `:240`, update/delete ajoutent `AND user_id` `:418,444`, programmes filtrés par `professional_id` `:558,572,598,603`). Limites : `requireAuth()` ignore `status` (`Security.php:14-25`) ; `isAssignablePatient()` accepte n'importe quel utilisateur actif sans relation de suivi (`:66-73`) ; les programmes non assignés sont visibles par tous (`:199`).

**Règles métiers déjà implémentées.** Bornes date/durée/calories/note, restriction d'assignation aux patients actifs, propriété des ressources, estimation MET à partir du poids du profil (défaut 70 kg : `:78-106`), totaux minutes/calories (`:132-148`), assiduité 3 séances/7 jours + alerte d'inactivité > 7 j (`:154-188`), visibilité partagé/assigné.

**Règles avancées à proposer.** Progression hebdomadaire/périodisation, filtrage par IMC ou `medical_notes` (refuser `advanced` en cas d'obésité), limite de séances par jour, notification à l'assignation, versioning des programmes, cohérence date de séance ≥ création du programme, suivi d'objectif calorique couplé à la nutrition.

**Écarts prioritaires.**
1. Estimation calorique neutralisée par `required`/JS (`user_activity.php:91,288` vs `ActivityController.php:309,333-335`).
2. Données d'assiduité calculées puis ignorées (`module_2_routes.php:23-24`).
3. Comptes `blocked` toujours actifs sur les modules (`Security.php:14-25`).
4. Assignation sans relation patient-professionnel (`:66-73,491-492`).
5. Divergence calories create/update (`:309` vs `:385`) ; JS UTF-16 vs `mb_strlen` (`:298` vs `:315`).

### Module 3 — Nutrition (Abderahmen Laroussi)

**Jointure.** `meals.user_id → users.id` et `meals.food_id → foods.id`, tous deux en `ON DELETE CASCADE` (`database.sql:108-109`). Aucun `SET NULL` : une suppression d'aliment emporterait l'historique au niveau base. `MealModel` porte les colonnes jointes (`food_name`, macros : `MealModel.php:18-23`) et calcule les calories en PHP (`:149-153`).

**CRUD.** Complet sur les deux entités : repas `createMeal()` `:281-315`, `myMeals()/findMeal()` `:135-266`, `updateMeal()` `:317-357`, `deleteMeal()` `:359-373` ; aliments `createFood()` `:379-409`, `allFoods()/findFood()` `:234-275`, `updateFood()` `:411-450`, `deleteFood()` `:452-477`. Routes `mod3_*` (`routes/module_3_routes.php:17-61`).

**Front / Back.** FO `views/module_3/user_nutrition.php` : ajout `:123-166`, édition `:174-218`, suppression `:268-273`, tableau `:228-280`. Back admin `views/module_3/admin_foods.php` : formulaires `:85-124` et `:132-173`, suppression `:216-221`, tableau `:179-228`, stats `:56-80`. Aucune vue professionnelle : la route `mod3_foods` est réservée aux admins (`routes:44`).

**Validation.** JS repas : date `AAAA-MM-JJ` réelle, type, aliment > 0, quantité 1-2000 (`user_nutrition.php:292-314`) ; JS aliments : nom 2-150, 4 numériques ≥ 0 (`admin_foods.php:245-263`). PHP : `mealErrors()` `:51-72` ajoute « pas de date future » (`:58`) et l'existence de l'aliment (`:64`) ; `foodErrors()` `:78-129` vérifie la cohérence énergétique 4/4/9 (`:101-113`) et l'unicité (`:115-126`). Divergences : date future refusée seulement côté serveur ; `mb_strlen()` vs `String.length` (UTF-16).

**Sécurité.** PDO préparé, CSRF sur les 6 méthodes mutantes, jeton dans tous les POST, gardes `requireAuth()` / `requireRole('admin')`, ownership des repas (`findMeal($id, currentUserId())` `:336,365`, `WHERE user_id` `:345,370`), `h()` systématique. Bon point : calories calculées **côté serveur** (`:156-188`), donc pas de fraude client. Faille métier : éditer un aliment recalcule rétroactivement tous les repas passés (`updateFood()` `:435-447`), faute de snapshot nutritionnel dans `meals`.

**Règles métiers déjà implémentées.** Types de repas whitelistés, quantité 1-2000 g, date passée, unicité du nom d'aliment, cohérence macros, protection applicative de suppression d'un aliment utilisé (`:462-471`).

**Règles avancées à proposer.** Objectifs personnalisés (déjà calculés mais invisibles), restrictions alimentaires/allergies, suivi par repas, snapshot des valeurs nutritionnelles à la date du repas, objectifs par profil santé, export journalier.

**Écarts prioritaires.**
1. `personalizedTargets()` `:195-232` (Mifflin-St Jeor + calories sportives) calculée par la route (`routes:25`) mais **jamais affichée** : la vue fige 2000/120/250/70 (`user_nutrition.php:31-38`).
2. Historique nutritionnel altéré par l'édition du catalogue (`:435-447`).
3. Protection de suppression uniquement applicative (`:462-471`), la FK est en `CASCADE`.
4. Validation JS/PHP divergente sur la date future (`:58` vs `user_nutrition.php:298-306`).
5. Aucune vue de suivi nutritionnel pour le professionnel.

### Module 4 — Rendez-vous (Mohamed Amine Bahrouni)

**Jointure.** `consultation_slots.professional_id → users.id` en `CASCADE` (`database.sql:124`) ; `appointments.patient_id` et `.professional_id` en `CASCADE`, `.slot_id → consultation_slots.id` en `SET NULL` (`:144-146`). Au niveau base, **1 slot peut avoir N rendez-vous** (aucun `UNIQUE` sur `slot_id`) : l'application impose 1 via `status='booked'`.

**CRUD.** Créneaux : `slotCreate()` `:511-572`, `slotBatchCreate()` `:647-723`, `allSlots()/availableSlots()/findSlot()` `:94-260`, `slotUpdate()` `:574-625`, `slotDelete()` `:627-641`. Rendez-vous : `book()` `:266-361`, `myAppointments()/allAppointments()/findAppointment()` `:72-215`, `reschedule()` `:363-447`, `appointmentStatus()` `:725-785`, annulation logique `cancel()` `:449-505` (**aucune suppression physique**). Routes `mod4_*` (`routes/module_4_routes.php:17-70`).

**Front / Pro.** FO `views/module_4/user_appointments.php` : réservation `:47-89`, replanification `:137-149`, annulation `:150-155`, historique `:112-165`. Pro/Admin `views/module_4/manage_appointments.php` : création de créneaux `:67-107`, statuts/notes `:147-159`, tableaux RDV `:128-166` et créneaux `:172-225`, bascule de layout `:299-303`.

**Validation.** JS FO : pro/slot requis, date future, motif 5-255 (`:177-198`) ; JS pro : date future, durée 10-240, notes ≤ 2000 (`:236-293`). PHP : `parseDateTime()` `:50-65`, validations dans `book()/reschedule()/cancel()/slot*()`. Divergences : `slotUpdate()` ne vérifie ni date future (`:595`) ni pro actif, et `slotBatchCreate()` n'a pas la règle « pas de créneau pour soi-même » (`:659-661` vs `:531-533`).

**Sécurité — point bloquant.** **La réservation échoue en `TypeError`** : `AppointmentController.php:308` utilise `$status` et `$duration`, jamais définis dans `book()`, puis appelle `hasOverlappingSlot(int $duration)` (`:218-223`) sous `strict_types=1`. Vérifié par lecture du code. Autres failles : aucun cloisonnement par professionnel (`allAppointments()` `:141-149`, `allSlots()` `:184-190`, `slotUpdate()` `:611-622`, `slotDelete()` `:637-638`, `appointmentStatus()` `:758-765`) ; `appointment_date` fourni par le client jamais comparé à `slot_date` (`:314-321,396-405`) ; statut `booked` forcé sans contrôle de disponibilité (`:771-773`) ; annulation qui libère inconditionnellement le créneau (`:492-493`) ; `slotDelete()` + `SET NULL` laisse des RDV `booked` sans créneau.

**Règles métiers déjà implémentées.** Détection de chevauchement `hasOverlappingSlot()` `:217-244`, génération de créneaux par lot, annulation interdite à moins de 24 h si confirmé (`:467-475`), blocage de l'auto-RDV (`:286`), libération du créneau à l'annulation.

**Règles avancées à proposer.** Unicité DB de `slot_id`, politique de no-show / liste d'attente, notifications, créneaux bloqués, conflits entre rendez-vous eux-mêmes, indicateur d'annulations **déjà calculé mais non affiché** (`patientCancelCounts()` `:162-177`, route `:46`).

**Écarts prioritaires.**
1. `TypeError` sur réservation valide (`AppointmentController.php:308`) — à corriger **avant la séance**.
2. Absence de cloisonnement pro (`:141-149,637`) : un pro peut modifier les créneaux et les notes d'un collègue.
3. `appointment_date` non cohérent avec `slot_id` (`:273-321,396-405`).
4. Garde « soi-même » qui bloque le pro sur ses propres créneaux (`:531-533,592-594`) et absente du lot (`:659-661`).
5. Route `mod4_slot_batch` sans formulaire (`routes:56-58`) et `$cancelCounts` inutilisé (`:46`).

### Module 5 — Articles & sensibilisation (Yassine Derbel)

**Jointure.** `articles.category_id → categories.id` en `ON DELETE RESTRICT` et `articles.author_id → users.id` en `ON DELETE CASCADE` (`database.sql`). Lecture avec `INNER JOIN categories` + `INNER JOIN users` (`ArticleController::ARTICLE_SELECT`) et `LEFT JOIN` agrégé pour le compteur d'articles par catégorie. Cardinalité : 1 catégorie → 0..N articles, 1 auteur → 0..N articles.

**CRUD.** Complet sur les deux entités : articles `articleCreate()` `:282-319`, `publishedArticles()/findArticle()/allArticles()` `:85-172`, `articleUpdate()` `:321-366`, `articleStatus()` `:385-409`, `articleDelete()` `:368-383` ; catégories `categoryCreate()` `:415-437`, `allCategories()/findCategory()` `:130-186`, `categoryUpdate()` `:439-467`, `categoryDelete()` `:469-483`. Routes `mod5_*` correspondantes (`routes/module_5_routes.php:17-74`).

**Front / Back.** FO `views/module_5/user_articles.php` : liste filtrable par catégorie `:97-107`, recherche `:78-94`, lecteur `:40-65`. Back/Pro `views/module_5/manage_articles.php` : formulaire `:55-108`, table de modération `:137-168`, CRUD catégories `:187-265`, layout adapté au rôle `:350-354`.

**Validation.** JS et PHP cohérents (titre 5-200, catégorie existante, contenu ≥ 20 ; catégorie : nom 2-100, description ≤ 255, unicité). Le comptage JavaScript utilise désormais les points de code Unicode (`Array.from(...).length`) pour rejoindre `mb_strlen()` côté PHP. Un statut interdit pour un professionnel (`published`, `rejected`) est **rejeté explicitement** par le serveur au lieu d'être converti en `pending`. Un titre d'article déjà utilisé est refusé (contrôle PHP + index `UNIQUE` en base).

**Sécurité.** CSRF vérifié sur tous les POST (`:119, 285, 324, 371, 388, 418, 442, 472`), PDO préparé partout, `htmlspecialchars()` via `h()` y compris sur le contenu d'article (`user_articles.php:56,126`). Bon point : publication directe par un professionnel bloquée côté serveur (`ArticleController.php:64-70`) et masquée côté client (`manage_articles.php:146`) ; aucun article `pending` visible dans le blog (`:87,151`).

**Règles métiers en place.** Statut initial `pending`, séparation pro (soumission) / admin (publication), horodatage `published_at` à la première publication puis remise à `NULL` à la sortie de `published`, unicité du titre et du nom de catégorie, isolation des articles par auteur pour les professionnels, refus de suppression d'une catégorie non vide (PHP + `ON DELETE RESTRICT`), recherche et lecteur limités aux articles publiés, compteurs FO limités aux articles publiés.

**Écarts traités pendant le Suivi 2.**
1. Suppression en cascade des articles → remplacée par `ON DELETE RESTRICT` + contrôle PHP explicite.
2. `published_at` conservé après dépublication → remis à `NULL`, puis réhorodaté à la republication.
3. Statut interdit silencieusement converti → rejet serveur explicite (`Seul un administrateur peut publier ou rejeter un article.`).
4. Actions visibles sur les articles des autres pros → liste de gestion filtrée par `author_id`, contrôle d'accès conservé sur update/delete.
5. `articleCount` jamais alimenté → `LEFT JOIN` + `COUNT` dans `allCategories()`, affiché en BO et en FO.
6. Doublons de titre → contrôle PHP + index `UNIQUE KEY uq_articles_title`.

**Reste à faire (avancé).** File de modération dédiée, motif de rejet + notification à l'auteur, journal des transitions de statut, verrou d'un article en attente, prévisualisation avant publication, slug/tags.

**Documentation de recette.** `docs/MODULE_5_TESTS.md` ; contraintes SQL dans `migrations/2026_11_30_module5_constraints.sql`.

### Module 6 — Bien-être mental (Adem Jlassi)

**Jointure.** `mood_entries.user_id → users.id` en `CASCADE`, `mood_entries.exercise_id → relaxation_exercises.id` en `SET NULL` (`database.sql:204-205`). `LEFT JOIN` (`MentalHealthController.php:167-169,224-226`) : les entrées survivent à la suppression d'un exercice. Cardinalité : 1 utilisateur → 0..N entrées, 1 exercice → 0..N entrées (facultatif).

**CRUD.** Complet : humeurs `createMood()` `:248-277`, `myMoodEntries()/moodStats()` `:163-208`, `updateMood()` `:279-317`, `deleteMood()` `:319-333` ; exercices `createExercise()` `:339-361`, `allExercises()/findExercise()` `:210-242`, `updateExercise()` `:363-392`, `deleteExercise()` `:394-408`. Routes `mod6_*` (`routes/module_6_routes.php:17-58`).

**Front / Back.** FO `views/module_6/user_mental.php` : formulaire humeur `:97-147`, lecteur guidé `:150-195`, historique `:198-248`, statistiques `:64-85`. Back `views/module_6/admin_exercises.php` : formulaire `:87-130`, stats par type `:60-75`, tableau `:148-189`.

**Validation.** JS `user_mental.php:261-272` (date, humeur/stress entiers 1-10, exercice numérique, note ≤ 1000) et PHP `MentalHealthController.php:54-99` (`DateTime::createFromFormat` strict `:58-62`, `ctype_digit` + bornes `:65,71`, existence de l'exercice en base `:256-258,293-295`). Exercices : JS `admin_exercises.php:202-210` / PHP `:117-146` cohérents. Divergence : le JS normalise une date inexistante via `new Date()` alors que le PHP la rejette (`user_mental.php:266`).

**Sécurité.** PDO préparé partout, CSRF sur les 6 POST (`:251,282,322,342,366,397`), `h()` systématique. Isolation des données par `user_id = :uid` sur lecture **et** sur UPDATE/DELETE (`:170,227,304,329`) : pas d'IDOR. Faiblesse : échelle 1-10 non contrainte en base (`database.sql:198-199`), contournable hors du contrôleur.

**Règles métiers déjà implémentées.** Échelle 1-10, types d'exercices fermés, durée 1-180, exercice facultatif mais existant, moyennes humeur/stress, préservation des entrées via `SET NULL`.

**Règles avancées à proposer.** Unicité (utilisateur, date) avec mise à jour plutôt que doublon, `CHECK` SQL sur les échelles, suppression des dates futures, seuil d'alerte stress (déjà calculé `:206` mais non exploité), enregistrement des séances de relaxation réellement suivies, brouillon/publication des exercices, séries d'observance, partage avec le professionnel, anonymisation des données de santé.

**Écarts prioritaires.**
1. `MentalHealthController.php:54-99` + `database.sql:193-206` : ni unicité quotidienne ni borne temporelle → doublons et dates futures acceptés.
2. `database.sql:198-199` : échelle 1-10 absente de la contrainte base.
3. `user_mental.php:294-347` : lecteur purement cosmétique, rythmes figés 4-2-6 / 4-4-4 en contradiction avec la description 4-7-8 (`database.sql:279`).
4. `MentalHealthController.php:324-330,399-405` : succès renvoyé pour une suppression d'id inexistant ; `SET NULL` fait perdre le libellé historique de l'exercice (`user_mental.php:229`).
5. `user_mental.php:266` vs `MentalHealthController.php:58-62` : validation de date plus faible côté client.

## 4. Plan d'action avant la séance (priorisé)

| Priorité | Module | Action concrète | Raison |
|---|---|---|---|
| **P0** | Transverse | `git init` sur `main`, commit du core puis **un commit par module**, `remote add origin`, push. | Aucune traçabilité Git aujourd'hui : exigence formelle du devoir. |
| **P0** | M4 | Corriger `book()` ligne 308 (`$status`/`$duration` non définis) et tester une réservation valide. | Erreur fatale : la réservation ne fonctionne pas. |
| **P0** | M4 | Filtrer `allAppointments()`, `allSlots()`, `slotUpdate()`, `slotDelete()`, `appointmentStatus()` par `professional_id`. | Un pro peut agir sur les données d'un collègue. |
| **P1** | Transverse | Créer le GitHub Project, les 24 issues, assigner les 6 membres, relier branches/PR et statuts. | « Tableau de suivi » demandé ; `GITHUB_PLAN.md` n'est qu'un plan. |
| **P1** | M1 | Vérifier `status` dans `requireAuth()` (fichier **core**, donc via le chef de projet) ; remplacer l'upsert destructeur du profil ; enrichir `updateUser()`. | Compte `blocked` toujours actif ; perte de données ; CRUD utilisateur incomplet. |
| **P1** | M3 / M2 / M4 | Afficher ce qui est déjà calculé : `personalizedTargets()`, `$weekly`, `$cancelCounts`. | Valeur ajoutée déjà codée mais invisible pour l'utilisateur. |
| **P1** | M5 / M6 | Arbitrer les règles avancées (modération, unicité humeur/jour, seuil de stress, sort d'une catégorie supprimée). | Sujet central de la séance de coaching. |
| **P2** | Transverse | Aligner `README.md` (« 100 % préparées », « zéro logique métier », URL d'installation), produire les 6 livrables UML/MCD ou réécrire les issues correspondantes. | Documentation non conforme au code réel. |
| **P2** | Transverse | Durcir CSP (`base-uri`, `object-src`, `form-action`), `cookie_secure` en HTTPS, sortir les scripts inline. | Amélioration de sécurité, non bloquante pour le suivi 2. |

> Les fichiers `index.php`, `config/*`, `views/layouts/*` et `database.sql` restent la responsabilité du chef de projet (`GITHUB_PLAN.md:252-260`) : les correctifs transverses doivent passer par lui, pas par une branche de module.

## 5. Tableau de suivi proposé (GitHub Projects)

**Colonnes :** `Backlog` → `À faire` → `En cours` → `En revue` → `Terminé`.

**Champs personnalisés :** `Module` (M1…M6), `Type` (Feature / Règle métier / Sécurité / Doc), `Taille` (3 points), `Branche`, `PR`, `DoD`.

**Contenu initial :** les 24 issues de `GITHUB_PLAN.md:49-114` (4 par membre, 3 points chacune, 72 points au total) + 6 issues correctives étiquetées `suivi-2` (une par module, issues P0/P1 ci-dessus) + 2 issues transverses (`chore(git)`, `chore(board)`) assignées au chef de projet.

**Définition de terminé (DoD) commune :** `php -l` OK sur les 6 fichiers du module ; aucune SQL dans les modèles ; PDO préparé ; `csrf_token` présent et vérifié sur chaque POST ; sorties échappées ; validation JS **et** PHP ; règle métier documentée dans ce fichier.

**Cadence proposée :** un commit significatif par lot de travail (`feat(module-X)`, `fix(module-X)`, `docs(suivi-2)`), revue de board en début de séance, démonstration d'un scénario du `README.md:230-281` par module.

## 6. Règles métiers à arbitrer en séance

| Thème | Option A | Option B | Décision à prendre |
|---|---|---|---|
| Rendez-vous | `UNIQUE(slot_id)` : un créneau = un RDV | Créneaux sur réservation + liste d'attente | Garantir l'unicité en base ou seulement dans le contrôleur ? |
| Rendez-vous | Annulation interdite à < 24 h (déjà codé) | Annulation libre avec pénalité/no-show | Quelle politique et qui peut annuler (patient, pro, admin) ? |
| Nutrition | Snapshot des macros au moment du repas | Recalcul à chaque édition du catalogue | Faut-il figer l'historique ? |
| Nutrition | Allergies/restrictions dedans le profil santé | Catalogue sans restriction | Faut-il bloquer un aliment selon le profil ? |
| Articles | Refuser la suppression d'une catégorie non vide | Réaffecter les articles | Que deviennent les articles publiés ? |
| Articles | Motif de rejet + notification | Simple changement de statut | Niveau de workflow de modération attendu ? |
| Humeur | Une entrée par utilisateur et par jour | Plusieurs entrées quotidiennes | Unicité et dates futures à interdire ? |
| Humeur | Seuil d'alerte stress (déjà calculé) | Statistiques seules | Faut-il afficher une alerte ou la partager au pro ? |
| Transverse | Compte `blocked` : accès total refusé | Lecture seule | Quel comportement après blocage ? |

## 7. Questions à poser au coach

1. La correction du `TypeError` de réservation (M4) doit-elle passer par un hotfix avant toute autre issue ?
2. Le cloisonnement des professionnels doit-il être ajouté dans chaque contrôleur de module ou centralisé dans `Security` (fichier core) ?
3. Quel niveau de règle avancée est attendu : simple `CHECK`/`UNIQUE` SQL ou workflow applicatif complet avec notifications ?
4. Les données déjà calculées mais non affichées (objectifs nutrition, assiduité, annulations, IMC) comptent-elles comme « valeurs ajoutées » livrables pour le suivi 2 ?
5. Faut-il créer les branches des 6 membres maintenant ou uniquement après validation des correctifs sur `main` ?
6. Les livrables UML/MCD des issues 01/05/09/13/17/21 sont-ils à produire pour la prochaine séance, ou peuvent-ils être remplacés par ce document d'audit ?

---

*Document de préparation — à compléter avec les décisions prises pendant la séance de coaching.*

