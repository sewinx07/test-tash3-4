<?php
declare(strict_types=1);

/**
 * MODULE 1 — Entité HealthProfile (table `health_profiles`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 */
final class HealthProfileModel
{
    private ?int $id = null;
    private int $userId = 0;
    private ?int $age = null;
    private ?float $weight = null;
    private ?float $height = null;
    private ?string $medicalNotes = null;
    private ?string $updatedAt = null;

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

    public function getAge(): ?int
    {
        return $this->age;
    }

    public function setAge(?int $age): void
    {
        $this->age = $age;
    }

    public function getWeight(): ?float
    {
        return $this->weight;
    }

    public function setWeight(?float $weight): void
    {
        $this->weight = $weight;
    }

    public function getHeight(): ?float
    {
        return $this->height;
    }

    public function setHeight(?float $height): void
    {
        $this->height = $height;
    }

    public function getMedicalNotes(): ?string
    {
        return $this->medicalNotes;
    }

    public function setMedicalNotes(?string $medicalNotes): void
    {
        $this->medicalNotes = $medicalNotes;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?string $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) ? (int)$row['id'] : null;
        $model->userId = (int)($row['user_id'] ?? 0);
        $model->age = isset($row['age']) && $row['age'] !== null ? (int)$row['age'] : null;
        $model->weight = isset($row['weight']) && $row['weight'] !== null ? (float)$row['weight'] : null;
        $model->height = isset($row['height']) && $row['height'] !== null ? (float)$row['height'] : null;
        $model->medicalNotes = isset($row['medical_notes']) && $row['medical_notes'] !== null ? (string)$row['medical_notes'] : null;
        $model->updatedAt = isset($row['updated_at']) ? (string)$row['updated_at'] : null;
        return $model;
    }
}
