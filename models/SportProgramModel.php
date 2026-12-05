<?php
declare(strict_types=1);

/**
 * MODULE 2 — Entité SportProgram (table `sport_programs`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 */
final class SportProgramModel
{
    private ?int $id = null;
    private int $professionalId = 0;
    private ?int $assignedUserId = null;
    private string $title = '';
    private string $level = 'beginner';
    private string $objective = '';
    private ?string $description = null;
    private ?string $createdAt = null;
    private string $professionalName = '';
    private string $assignedUsername = '';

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

    public function getProfessionalId(): int
    {
        return $this->professionalId;
    }

    public function setProfessionalId(int $professionalId): void
    {
        $this->professionalId = $professionalId;
    }

    public function getAssignedUserId(): ?int
    {
        return $this->assignedUserId;
    }

    public function setAssignedUserId(?int $assignedUserId): void
    {
        $this->assignedUserId = $assignedUserId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getLevel(): string
    {
        return $this->level;
    }

    public function setLevel(string $level): void
    {
        $this->level = $level;
    }

    public function getObjective(): string
    {
        return $this->objective;
    }

    public function setObjective(string $objective): void
    {
        $this->objective = $objective;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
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

    public function getProfessionalName(): string
    {
        return $this->professionalName;
    }

    public function getAssignedUsername(): string
    {
        return $this->assignedUsername;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) && $row['id'] !== null ? (int)$row['id'] : null;
        $model->professionalId = (int)($row['professional_id'] ?? 0);
        $model->assignedUserId = isset($row['assigned_user_id']) && $row['assigned_user_id'] !== null ? (int)$row['assigned_user_id'] : null;
        $model->title = (string)($row['title'] ?? '');
        $model->level = (string)($row['level'] ?? 'beginner');
        $model->objective = (string)($row['objective'] ?? '');
        $model->description = isset($row['description']) && $row['description'] !== null ? (string)$row['description'] : null;
        $model->createdAt = isset($row['created_at']) && $row['created_at'] !== null ? (string)$row['created_at'] : null;
        $model->professionalName = (string)($row['professional_name'] ?? '');
        $model->assignedUsername = (string)($row['assigned_username'] ?? '');
        return $model;
    }
}
