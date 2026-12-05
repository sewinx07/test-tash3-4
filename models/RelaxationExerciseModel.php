<?php
declare(strict_types=1);

/**
 * MODULE 6 — Entité RelaxationExercise (table `relaxation_exercises`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 */
final class RelaxationExerciseModel
{
    private ?int $id = null;
    private string $title = '';
    private string $type = 'breathing';
    private int $duration = 0;
    private string $description = '';
    private ?string $createdAt = null;
    private int $usageCount = 0;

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

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function getDuration(): int
    {
        return $this->duration;
    }

    public function setDuration(int $duration): void
    {
        $this->duration = $duration;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getUsageCount(): int
    {
        return $this->usageCount;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id          = isset($row['id']) ? (int)$row['id'] : null;
        $model->title       = (string)($row['title'] ?? '');
        $model->type        = (string)($row['type'] ?? 'breathing');
        $model->duration    = (int)($row['duration'] ?? 0);
        $model->description = (string)($row['description'] ?? '');
        $model->createdAt   = isset($row['created_at']) ? (string)$row['created_at'] : null;
        $model->usageCount  = (int)($row['usage_count'] ?? 0);
        return $model;
    }
}
