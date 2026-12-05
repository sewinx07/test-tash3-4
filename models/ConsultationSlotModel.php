<?php
declare(strict_types=1);

/**
 * MODULE 4 — Entité ConsultationSlot (table `consultation_slots`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 */
final class ConsultationSlotModel
{
    private ?int $id = null;
    private int $professionalId = 0;
    private string $slotDate = '';
    private int $duration = 30;
    private string $status = 'available';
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

    public function getProfessionalId(): int
    {
        return $this->professionalId;
    }

    public function setProfessionalId(int $professionalId): void
    {
        $this->professionalId = $professionalId;
    }

    public function getSlotDate(): string
    {
        return $this->slotDate;
    }

    public function setSlotDate(string $slotDate): void
    {
        $this->slotDate = $slotDate;
    }

    public function getDuration(): int
    {
        return $this->duration;
    }

    public function setDuration(int $duration): void
    {
        $this->duration = $duration;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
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
        $model->id = isset($row['id']) ? (int)$row['id'] : null;
        $model->professionalId = (int)($row['professional_id'] ?? 0);
        $model->slotDate = (string)($row['slot_date'] ?? '');
        $model->duration = (int)($row['duration'] ?? 30);
        $model->status = (string)($row['status'] ?? 'available');
        $model->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        return $model;
    }
}
