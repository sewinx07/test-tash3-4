<?php
declare(strict_types=1);

/**
 * MODULE 6 — Suivi du bien-être mental & gestion des exercices de relaxation.
 * Toutes les requêtes SQL et toutes les validations serveur sont centralisées ici.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/RelaxationExerciseModel.php';
require_once __DIR__ . '/../models/MoodEntryModel.php';

final class MentalHealthController
{
    /* ================================================================
       Helpers privés (flash messages, redirections, CSRF)
       ================================================================ */

    private static function redirect(string $action): void
    {
        header('Location: index.php?action=' . $action);
        exit;
    }

    private static function failWith(string $action, array $errors, array $old = []): void
    {
        $_SESSION['hippocrates_errors'] = $errors;
        $_SESSION['hippocrates_old']    = $old;
        self::redirect($action);
    }

    private static function succeed(string $action, string $message): void
    {
        $_SESSION['hippocrates_success'] = $message;
        self::redirect($action);
    }

    private static function requireCsrf(): void
    {
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }

    /* ================================================================
       Validations serveur
       ================================================================ */

    /**
     * @param array<string, mixed> $post
     * @return array{errors:array<int,string>, entry_date:string, mood_level:int, stress_score:int, note:string, exercise_id:?int}
     */
    private static function validateMoodInput(array $post): array
    {
        $errors    = [];
        $entryDate = trim((string)($post['entry_date'] ?? ''));
        $parsed    = DateTime::createFromFormat('Y-m-d', $entryDate);

        if ($parsed === false || $parsed->format('Y-m-d') !== $entryDate) {
            $errors[] = 'La date de saisie doit être valide au format AAAA-MM-JJ.';
        }

        $moodRaw = trim((string)($post['mood_level'] ?? ''));
        $moodOk  = ctype_digit($moodRaw) && (int)$moodRaw >= 1 && (int)$moodRaw <= 10;
        if (!$moodOk) {
            $errors[] = 'Le niveau d\'humeur doit être un entier compris entre 1 et 10.';
        }

        $stressRaw = trim((string)($post['stress_score'] ?? ''));
        $stressOk  = ctype_digit($stressRaw) && (int)$stressRaw >= 1 && (int)$stressRaw <= 10;
        if (!$stressOk) {
            $errors[] = 'Le score de stress doit être un entier compris entre 1 et 10.';
        }

        $note = trim((string)($post['note'] ?? ''));
        if (mb_strlen($note) > 1000) {
            $errors[] = 'La note ne peut pas dépasser 1000 caractères.';
        }

        $exerciseRaw = trim((string)($post['exercise_id'] ?? ''));
        $exerciseId  = null;
        if ($exerciseRaw !== '') {
            if (!ctype_digit($exerciseRaw) || (int)$exerciseRaw <= 0) {
                $errors[] = 'L\'exercice sélectionné est invalide.';
            } else {
                $exerciseId = (int)$exerciseRaw;
            }
        }

        return [
            'errors'       => $errors,
            'entry_date'   => $entryDate,
            'mood_level'   => $moodOk ? (int)$moodRaw : 0,
            'stress_score' => $stressOk ? (int)$stressRaw : 0,
            'note'         => $note,
            'exercise_id'  => $exerciseId,
        ];
    }

    /** @param array<string, mixed> $post */
    private static function moodOld(array $post): array
    {
        return [
            'entry_date'   => trim((string)($post['entry_date'] ?? '')),
            'mood_level'   => trim((string)($post['mood_level'] ?? '')),
            'stress_score' => trim((string)($post['stress_score'] ?? '')),
            'exercise_id'  => trim((string)($post['exercise_id'] ?? '')),
            'note'         => trim((string)($post['note'] ?? '')),
        ];
    }

    /**
     * @param array<string, mixed> $post
     * @return array{errors:array<int,string>, title:string, type:string, duration:int, description:string}
     */
    private static function validateExerciseInput(array $post): array
    {
        $errors      = [];
        $title       = trim((string)($post['title'] ?? ''));
        $type        = trim((string)($post['type'] ?? ''));
        $durationRaw = trim((string)($post['duration'] ?? ''));
        $description = trim((string)($post['description'] ?? ''));

        $titleLength = mb_strlen($title);
        if ($titleLength < 3 || $titleLength > 150) {
            $errors[] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }
        if (!in_array($type, ['breathing', 'meditation', 'stretching'], true)) {
            $errors[] = 'Le type d\'exercice doit être respiration, méditation ou étirement.';
        }
        if (!ctype_digit($durationRaw) || (int)$durationRaw < 1 || (int)$durationRaw > 180) {
            $errors[] = 'La durée doit être un entier compris entre 1 et 180 minutes.';
        }
        if (mb_strlen($description) < 10) {
            $errors[] = 'La description doit contenir au moins 10 caractères.';
        }

        return [
            'errors'      => $errors,
            'title'       => $title,
            'type'        => $type,
            'duration'    => ctype_digit($durationRaw) ? (int)$durationRaw : 0,
            'description' => $description,
        ];
    }

    /** @param array<string, mixed> $post */
    private static function exerciseOld(array $post): array
    {
        return [
            'title'       => trim((string)($post['title'] ?? '')),
            'type'        => trim((string)($post['type'] ?? '')),
            'duration'    => trim((string)($post['duration'] ?? '')),
            'description' => trim((string)($post['description'] ?? '')),
        ];
    }

    /* ================================================================
       Requêtes de lecture pour les vues
       ================================================================ */

    /** @return array<int, MoodEntryModel> */
    public static function myMoodEntries(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT m.*, e.title AS exercise_title
             FROM mood_entries m
             LEFT JOIN relaxation_exercises e ON e.id = m.exercise_id
             WHERE m.user_id = :uid
             ORDER BY m.entry_date DESC, m.id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $entries = [];
        foreach ($stmt->fetchAll() as $row) {
            $entries[] = MoodEntryModel::fromArray($row);
        }
        return $entries;
    }

    /** @return array{avg_mood:float, avg_stress:float, count:int, latest_stress:int} */
    public static function moodStats(int $userId): array
    {
        $pdo = Database::getConnexion();

        $stmt = $pdo->prepare(
            'SELECT AVG(mood_level) AS avg_mood, AVG(stress_score) AS avg_stress, COUNT(*) AS total
             FROM mood_entries WHERE user_id = :uid'
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch() ?: [];

        $latestStmt = $pdo->prepare(
            'SELECT stress_score FROM mood_entries
             WHERE user_id = :uid
             ORDER BY entry_date DESC, id DESC LIMIT 1'
        );
        $latestStmt->execute([':uid' => $userId]);
        $latest = $latestStmt->fetch() ?: [];

        return [
            'avg_mood'      => round((float)($row['avg_mood'] ?? 0), 2),
            'avg_stress'    => round((float)($row['avg_stress'] ?? 0), 2),
            'count'         => (int)($row['total'] ?? 0),
            'latest_stress' => (int)($latest['stress_score'] ?? 0),
        ];
    }

    /** @return array<int, RelaxationExerciseModel> */
    public static function allExercises(): array
    {
        $stmt      = Database::getConnexion()->query('SELECT * FROM relaxation_exercises ORDER BY id ASC');
        $exercises = [];
        foreach ($stmt->fetchAll() as $row) {
            $exercises[] = RelaxationExerciseModel::fromArray($row);
        }
        return $exercises;
    }

    public static function findMoodEntry(int $id, int $userId): ?MoodEntryModel
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT m.*, e.title AS exercise_title
             FROM mood_entries m
             LEFT JOIN relaxation_exercises e ON e.id = m.exercise_id
             WHERE m.id = :id AND m.user_id = :uid LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : MoodEntryModel::fromArray($row);
    }

    public static function findExercise(int $id): ?RelaxationExerciseModel
    {
        $stmt = Database::getConnexion()->prepare('SELECT * FROM relaxation_exercises WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : RelaxationExerciseModel::fromArray($row);
    }

    /* ================================================================
       CRUD — Humeurs quotidiennes (Front Office)
       ================================================================ */

    public static function createMood(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $data = self::validateMoodInput($_POST);
        $old  = self::moodOld($_POST);

        if ($data['exercise_id'] !== null && self::findExercise($data['exercise_id']) === null) {
            $data['errors'][] = 'L\'exercice sélectionné n\'existe pas.';
        }
        if ($data['errors'] !== []) {
            self::failWith('mod6_mental', $data['errors'], $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO mood_entries (user_id, exercise_id, entry_date, mood_level, stress_score, note)
             VALUES (:uid, :eid, :date, :mood, :stress, :note)'
        );
        $stmt->execute([
            ':uid'    => Security::currentUserId(),
            ':eid'    => $data['exercise_id'],
            ':date'   => $data['entry_date'],
            ':mood'   => $data['mood_level'],
            ':stress' => $data['stress_score'],
            ':note'   => $data['note'] === '' ? null : $data['note'],
        ]);

        self::succeed('mod6_mental', 'Votre humeur du jour a été enregistrée.');
    }

    public static function updateMood(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $id     = (int)($_POST['id'] ?? 0);
        $userId = Security::currentUserId();
        if ($id <= 0 || self::findMoodEntry($id, $userId) === null) {
            self::failWith('mod6_mental', ['Entrée d\'humeur introuvable.']);
        }

        $data = self::validateMoodInput($_POST);
        $old  = self::moodOld($_POST);

        if ($data['exercise_id'] !== null && self::findExercise($data['exercise_id']) === null) {
            $data['errors'][] = 'L\'exercice sélectionné n\'existe pas.';
        }
        if ($data['errors'] !== []) {
            self::failWith('mod6_mental', $data['errors'], $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'UPDATE mood_entries
             SET exercise_id = :eid, entry_date = :date, mood_level = :mood,
                 stress_score = :stress, note = :note
             WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute([
            ':eid'    => $data['exercise_id'],
            ':date'   => $data['entry_date'],
            ':mood'   => $data['mood_level'],
            ':stress' => $data['stress_score'],
            ':note'   => $data['note'] === '' ? null : $data['note'],
            ':id'     => $id,
            ':uid'    => $userId,
        ]);

        self::succeed('mod6_mental', 'Entrée d\'humeur mise à jour.');
    }

    public static function deleteMood(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::failWith('mod6_mental', ['Identifiant d\'entrée invalide.']);
        }

        $stmt = Database::getConnexion()->prepare('DELETE FROM mood_entries WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $id, ':uid' => Security::currentUserId()]);

        self::succeed('mod6_mental', 'Entrée d\'humeur supprimée.');
    }

    /* ================================================================
       CRUD — Exercices de relaxation (Back Office, administrateurs)
       ================================================================ */

    public static function createExercise(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();

        $data = self::validateExerciseInput($_POST);
        if ($data['errors'] !== []) {
            self::failWith('mod6_exercises', $data['errors'], self::exerciseOld($_POST));
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO relaxation_exercises (title, type, duration, description)
             VALUES (:title, :type, :duration, :description)'
        );
        $stmt->execute([
            ':title'       => $data['title'],
            ':type'        => $data['type'],
            ':duration'    => $data['duration'],
            ':description' => $data['description'],
        ]);

        self::succeed('mod6_exercises', 'Exercice de relaxation créé avec succès.');
    }

    public static function updateExercise(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0 || self::findExercise($id) === null) {
            self::failWith('mod6_exercises', ['Exercice introuvable.']);
        }

        $data = self::validateExerciseInput($_POST);
        if ($data['errors'] !== []) {
            self::failWith('mod6_exercises', $data['errors'], self::exerciseOld($_POST));
        }

        $stmt = Database::getConnexion()->prepare(
            'UPDATE relaxation_exercises
             SET title = :title, type = :type, duration = :duration, description = :description
             WHERE id = :id'
        );
        $stmt->execute([
            ':title'       => $data['title'],
            ':type'        => $data['type'],
            ':duration'    => $data['duration'],
            ':description' => $data['description'],
            ':id'          => $id,
        ]);

        self::succeed('mod6_exercises', 'Exercice de relaxation mis à jour.');
    }

    public static function deleteExercise(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::failWith('mod6_exercises', ['Identifiant d\'exercice invalide.']);
        }

        $stmt = Database::getConnexion()->prepare('DELETE FROM relaxation_exercises WHERE id = :id');
        $stmt->execute([':id' => $id]);

        self::succeed('mod6_exercises', 'Exercice de relaxation supprimé.');
    }
}
