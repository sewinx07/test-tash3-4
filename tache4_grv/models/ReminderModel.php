<?php
declare(strict_types=1);

/**
 * Tache 4 — Entité Reminder (table `reminders`, un rappel).
 * `userName` et `rvStart` / `rvReason` proviennent des jointures
 * `reminders JOIN users JOIN appointments`.
 */
final class ReminderModel
{
    private ?int $id = null;
    private int $userId = 0;
    private string $userName = '';
    private int $rvId = 0;
    private string $rvStart = '';
    private string $rvReason = '';
    private string $filtre = '';
    private string $remindAt = '';
    private string $frequency = 'once';
    private string $status = 'active';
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

    public function getRvId(): int
    {
        return $this->rvId;
    }

    public function setRvId(int $rvId): void
    {
        $this->rvId = $rvId;
    }

    public function getRvStart(): string
    {
        return $this->rvStart;
    }

    public function setRvStart(string $rvStart): void
    {
        $this->rvStart = $rvStart;
    }

    public function getRvReason(): string
    {
        return $this->rvReason;
    }

    public function setRvReason(string $rvReason): void
    {
        $this->rvReason = $rvReason;
    }

    public function getFiltre(): string
    {
        return $this->filtre;
    }

    public function setFiltre(string $filtre): void
    {
        $this->filtre = $filtre;
    }

    public function getRemindAt(): string
    {
        return $this->remindAt;
    }

    public function setRemindAt(string $remindAt): void
    {
        $this->remindAt = $remindAt;
    }

    public function getFrequency(): string
    {
        return $this->frequency;
    }

    public function setFrequency(string $frequency): void
    {
        $this->frequency = $frequency;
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
        $model->id        = isset($row['id']) ? (int)$row['id'] : null;
        $model->userId    = (int)($row['user_id'] ?? 0);
        $model->userName  = (string)($row['user_name'] ?? '');
        $model->rvId      = (int)($row['rv_id'] ?? 0);
        $model->rvStart   = (string)($row['rv_start'] ?? '');
        $model->rvReason  = (string)($row['rv_reason'] ?? '');
        $model->filtre    = (string)($row['filtre'] ?? '');
        $model->remindAt  = (string)($row['remind_at'] ?? '');
        $model->frequency = (string)($row['frequency'] ?? 'once');
        $model->status    = (string)($row['status'] ?? 'active');
        $model->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        return $model;
    }
}
