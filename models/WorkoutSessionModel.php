<?php
declare(strict_types=1);

/**
 * MODULE 2 — Entité WorkoutSession (table `workout_sessions`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 */
final class WorkoutSessionModel
{
    private ?int $id = null;
    private int $userId = 0;
    private ?int $programId = null;
    private string $sessionDate = '';
    private int $duration = 0;
    private int $caloriesBurned = 0;
    private ?string $note = null;
    private ?string $createdAt = null;
    private string $programTitle = '';
    private string $programLevel = '';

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

    public function getProgramId(): ?int
    {
        return $this->programId;
    }

    public function setProgramId(?int $programId): void
    {
        $this->programId = $programId;
    }

    public function getSessionDate(): string
    {
        return $this->sessionDate;
    }

    public function setSessionDate(string $sessionDate): void
    {
        $this->sessionDate = $sessionDate;
    }

    public function getDuration(): int
    {
        return $this->duration;
    }

    public function setDuration(int $duration): void
    {
        $this->duration = $duration;
    }

    public function getCaloriesBurned(): int
    {
        return $this->caloriesBurned;
    }

    public function setCaloriesBurned(int $caloriesBurned): void
    {
        $this->caloriesBurned = $caloriesBurned;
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

    public function getProgramTitle(): string
    {
        return $this->programTitle;
    }

    public function getProgramLevel(): string
    {
        return $this->programLevel;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) && $row['id'] !== null ? (int)$row['id'] : null;
        $model->userId = (int)($row['user_id'] ?? 0);
        $model->programId = isset($row['program_id']) && $row['program_id'] !== null ? (int)$row['program_id'] : null;
        $model->sessionDate = (string)($row['session_date'] ?? '');
        $model->duration = (int)($row['duration'] ?? 0);
        $model->caloriesBurned = (int)($row['calories_burned'] ?? 0);
        $model->note = isset($row['note']) && $row['note'] !== null ? (string)$row['note'] : null;
        $model->createdAt = isset($row['created_at']) && $row['created_at'] !== null ? (string)$row['created_at'] : null;
        $model->programTitle = (string)($row['program_title'] ?? '');
        $model->programLevel = (string)($row['program_level'] ?? '');
        return $model;
    }
}
