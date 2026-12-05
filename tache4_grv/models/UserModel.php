<?php
declare(strict_types=1);

/**
 * Tache 4 — Entité User (table `users`).
 * Modèle purement orienté données : aucune requête SQL ici.
 */
final class UserModel
{
    private ?int $id = null;
    private string $username = '';
    private string $email = '';
    private string $role = 'user';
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

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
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
        $model->username  = (string)($row['username'] ?? '');
        $model->email     = (string)($row['email'] ?? '');
        $model->role      = (string)($row['role'] ?? 'user');
        $model->status    = (string)($row['status'] ?? 'active');
        $model->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        return $model;
    }
}
