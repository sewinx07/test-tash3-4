<?php
declare(strict_types=1);

/**
 * Tache 3 — Entité ActivityExercise (table `activity_exercises`).
 * `userName` est hydraté depuis l'alias SQL `user_name` produit par la jointure.
 */
final class ActivityExerciseModel
{
    private ?int $id = null;
    private int $userId = 0;
    private string $userName = '';
    private string $title = '';
    private string $activityType = 'other';
    private int $duration = 0;
    private ?string $scheduledAt = null;
    private ?string $createdAt = null;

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

    public function getUserName(): string
    {
        return $this->userName;
    }

    public function setUserName(string $userName): void
    {
        $this->userName = $userName;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getActivityType(): string
    {
        return $this->activityType;
    }

    public function setActivityType(string $activityType): void
    {
        $this->activityType = $activityType;
    }

    public function getDuration(): int
    {
        return $this->duration;
    }

    public function setDuration(int $duration): void
    {
        $this->duration = $duration;
    }

    /** Date/heure planifiée (Y-m-d H:i:s) ou null si aucun rappel. */
    public function getScheduledAt(): ?string
    {
        return $this->scheduledAt;
    }

    public function setScheduledAt(?string $scheduledAt): void
    {
        $this->scheduledAt = $scheduledAt;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id           = isset($row['id']) ? (int)$row['id'] : null;
        $model->userId       = (int)($row['user_id'] ?? 0);
        $model->userName     = (string)($row['user_name'] ?? '');
        $model->title        = (string)($row['title'] ?? '');
        $model->activityType = (string)($row['activity_type'] ?? 'other');
        $model->duration     = (int)($row['duration'] ?? 0);
        $model->scheduledAt  = isset($row['scheduled_at']) && $row['scheduled_at'] !== '' ? (string)$row['scheduled_at'] : null;
        $model->createdAt    = isset($row['created_at']) ? (string)$row['created_at'] : null;
        return $model;
    }
}
