<?php
declare(strict_types=1);

/**
 * MODULE 6 — Entité MoodEntry (table `mood_entries`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 * La propriété `$exerciseTitle` est hydratée depuis l'alias SQL `exercise_title`
 * lorsque le contrôleur joint la table `relaxation_exercises`.
 */
final class MoodEntryModel
{
    private ?int $id = null;
    private int $userId = 0;
    private ?int $exerciseId = null;
    private string $entryDate = '';
    private int $moodLevel = 0;
    private int $stressScore = 0;
    private ?string $note = null;
    private ?string $createdAt = null;
    private string $exerciseTitle = '';

    public function __construct()
    {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function getExerciseId(): ?int
    {
        return $this->exerciseId;
    }

    public function setExerciseId(?int $exerciseId): void
    {
        $this->exerciseId = $exerciseId;
    }

    public function getEntryDate(): string
    {
        return $this->entryDate;
    }

    public function setEntryDate(string $entryDate): void
    {
        $this->entryDate = $entryDate;
    }

    public function getMoodLevel(): int
    {
        return $this->moodLevel;
    }

    public function setMoodLevel(int $moodLevel): void
    {
        $this->moodLevel = $moodLevel;
    }

    public function getStressScore(): int
    {
        return $this->stressScore;
    }

    public function setStressScore(int $stressScore): void
    {
        $this->stressScore = $stressScore;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): void
    {
        $this->note = $note;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getExerciseTitle(): string
    {
        return $this->exerciseTitle;
    }

    public function setExerciseTitle(string $exerciseTitle): void
    {
        $this->exerciseTitle = $exerciseTitle;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id            = isset($row['id']) ? (int)$row['id'] : null;
        $model->userId        = (int)($row['user_id'] ?? 0);
        $model->exerciseId    = isset($row['exercise_id']) && $row['exercise_id'] !== null
            ? (int)$row['exercise_id']
            : null;
        $model->entryDate     = (string)($row['entry_date'] ?? '');
        $model->moodLevel     = (int)($row['mood_level'] ?? 0);
        $model->stressScore   = (int)($row['stress_score'] ?? 0);
        $model->note          = isset($row['note']) && $row['note'] !== null
            ? (string)$row['note']
            : null;
        $model->createdAt     = isset($row['created_at']) ? (string)$row['created_at'] : null;
        $model->exerciseTitle = (string)($row['exercise_title'] ?? '');
        return $model;
    }
}
