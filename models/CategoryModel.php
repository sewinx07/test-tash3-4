<?php
declare(strict_types=1);

/**
 * MODULE 5 — Entité Category (table `categories`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 */
final class CategoryModel
{
    private ?int $id = null;
    private string $name = '';
    private ?string $description = null;
    private int $articleCount = 0;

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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getArticleCount(): int
    {
        return $this->articleCount;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) ? (int)$row['id'] : null;
        $model->name = (string)($row['name'] ?? '');
        $model->description = isset($row['description']) && $row['description'] !== null
            ? (string)$row['description']
            : null;
        $model->articleCount = (int)($row['article_count'] ?? 0);
        return $model;
    }
}
