<?php
declare(strict_types=1);

/**
 * Tache 3 — Entité MoodEntry (table `mood_entries`).
 * `userName` est hydraté depuis l'alias SQL `user_name` produit par la jointure.
 */
final class MoodEntryModel
{
    private ?int $id = null;
    private int $userId = 0;
    private string $userName = '';
    private string $entryDatetime = '';
    private int $moodLevel = 0;
    private bool $factorSleep = false;
    private bool $factorWork = false;
    private bool $factorRelations = false;
    private bool $factorSport = false;
    private bool $factorMotivation = false;
    private ?string $note = null;
    private ?string $createdAt = null;
    private string $entryDate = '';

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

    public function getEntryDatetime(): string
    {
        return $this->entryDatetime;
    }

    public function setEntryDatetime(string $entryDatetime): void
    {
        $this->entryDatetime = $entryDatetime;
    }

    /** Date seule (AAAA-MM-JJ), utilisée pour la règle « une entrée par jour ». */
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

    public function hasFactorSleep(): bool
    {
        return $this->factorSleep;
    }

    public function setFactorSleep(bool $factorSleep): void
    {
        $this->factorSleep = $factorSleep;
    }

    public function hasFactorWork(): bool
    {
        return $this->factorWork;
    }

    public function setFactorWork(bool $factorWork): void
    {
        $this->factorWork = $factorWork;
    }

    public function hasFactorRelations(): bool
    {
        return $this->factorRelations;
    }

    public function setFactorRelations(bool $factorRelations): void
    {
        $this->factorRelations = $factorRelations;
    }

    public function hasFactorSport(): bool
    {
        return $this->factorSport;
    }

    public function setFactorSport(bool $factorSport): void
    {
        $this->factorSport = $factorSport;
    }

    public function hasFactorMotivation(): bool
    {
        return $this->factorMotivation;
    }

    public function setFactorMotivation(bool $factorMotivation): void
    {
        $this->factorMotivation = $factorMotivation;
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

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id              = isset($row['id']) ? (int)$row['id'] : null;
        $model->userId          = (int)($row['user_id'] ?? 0);
        $model->userName        = (string)($row['user_name'] ?? '');
        $model->entryDatetime   = (string)($row['entry_datetime'] ?? '');
        $model->moodLevel       = (int)($row['mood_level'] ?? 0);
        $model->factorSleep     = (int)($row['factor_sleep'] ?? 0) === 1;
        $model->factorWork      = (int)($row['factor_work'] ?? 0) === 1;
        $model->factorRelations = (int)($row['factor_relations'] ?? 0) === 1;
        $model->factorSport     = (int)($row['factor_sport'] ?? 0) === 1;
        $model->factorMotivation = (int)($row['factor_motivation'] ?? 0) === 1;
        $model->note            = isset($row['note']) && $row['note'] !== null ? (string)$row['note'] : null;
        $model->createdAt       = isset($row['created_at']) ? (string)$row['created_at'] : null;
        $model->entryDate       = (string)($row['entry_date'] ?? substr($model->entryDatetime, 0, 10));
        return $model;
    }
}
