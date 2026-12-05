<?php
declare(strict_types=1);

/**
 * Tache 4 — Entité Appointment (table `appointments`, un R.V).
 * `userName` provient de l'alias SQL `user_name` (jointure users).
 * `reminderCount` provient du sous-select `reminder_count`.
 */
final class AppointmentModel
{
    private ?int $id = null;
    private int $userId = 0;
    private string $userName = '';
    private string $filtre = '';
    private ?string $plats = null;
    private string $reason = '';
    private ?string $notes = null;
    private string $startDatetime = '';
    private string $location = '';
    private ?string $createdAt = null;
    private int $reminderCount = 0;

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

    public function getFiltre(): string
    {
        return $this->filtre;
    }

    public function setFiltre(string $filtre): void
    {
        $this->filtre = $filtre;
    }

    public function getPlats(): ?string
    {
        return $this->plats;
    }

    public function setPlats(?string $plats): void
    {
        $this->plats = $plats;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function setReason(string $reason): void
    {
        $this->reason = $reason;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    public function getStartDatetime(): string
    {
        return $this->startDatetime;
    }

    public function setStartDatetime(string $startDatetime): void
    {
        $this->startDatetime = $startDatetime;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function setLocation(string $location): void
    {
        $this->location = $location;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getReminderCount(): int
    {
        return $this->reminderCount;
    }

    public function setReminderCount(int $reminderCount): void
    {
        $this->reminderCount = $reminderCount;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id            = isset($row['id']) ? (int)$row['id'] : null;
        $model->userId        = (int)($row['user_id'] ?? 0);
        $model->userName      = (string)($row['user_name'] ?? '');
        $model->filtre        = (string)($row['filtre'] ?? '');
        $model->plats         = isset($row['plats']) && $row['plats'] !== null ? (string)$row['plats'] : null;
        $model->reason        = (string)($row['reason'] ?? '');
        $model->notes         = isset($row['notes']) && $row['notes'] !== null ? (string)$row['notes'] : null;
        $model->startDatetime = (string)($row['start_datetime'] ?? '');
        $model->location      = (string)($row['location'] ?? '');
        $model->createdAt     = isset($row['created_at']) ? (string)$row['created_at'] : null;
        $model->reminderCount = (int)($row['reminder_count'] ?? 0);
        return $model;
    }
}
