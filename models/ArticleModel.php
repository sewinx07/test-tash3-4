<?php
declare(strict_types=1);

/**
 * MODULE 5 — Entité Article (table `articles`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 * Les propriétés categoryName et authorName sont des champs d'affichage
 * alimentés par les alias SQL `category_name` et `author_name` des jointures.
 */
final class ArticleModel
{
    private ?int $id = null;
    private int $authorId = 0;
    private int $categoryId = 0;
    private string $title = '';
    private string $content = '';
    private string $status = 'pending';
    private ?string $createdAt = null;
    private ?string $publishedAt = null;
    private string $categoryName = '';
    private string $authorName = '';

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

    public function getAuthorId(): int
    {
        return $this->authorId;
    }

    public function setAuthorId(int $authorId): void
    {
        $this->authorId = $authorId;
    }

    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    public function setCategoryId(int $categoryId): void
    {
        $this->categoryId = $categoryId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): void
    {
        $this->content = $content;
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

    public function getPublishedAt(): ?string
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(?string $publishedAt): void
    {
        $this->publishedAt = $publishedAt;
    }

    public function getCategoryName(): string
    {
        return $this->categoryName;
    }

    public function setCategoryName(string $categoryName): void
    {
        $this->categoryName = $categoryName;
    }

    public function getAuthorName(): string
    {
        return $this->authorName;
    }

    public function setAuthorName(string $authorName): void
    {
        $this->authorName = $authorName;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) ? (int)$row['id'] : null;
        $model->authorId = (int)($row['author_id'] ?? 0);
        $model->categoryId = (int)($row['category_id'] ?? 0);
        $model->title = (string)($row['title'] ?? '');
        $model->content = (string)($row['content'] ?? '');
        $model->status = (string)($row['status'] ?? 'pending');
        $model->createdAt = isset($row['created_at']) && $row['created_at'] !== null
            ? (string)$row['created_at']
            : null;
        $model->publishedAt = isset($row['published_at']) && $row['published_at'] !== null
            ? (string)$row['published_at']
            : null;
        $model->categoryName = (string)($row['category_name'] ?? '');
        $model->authorName = (string)($row['author_name'] ?? '');
        return $model;
    }
}
