<?php
declare(strict_types=1);

/**
 * MODULE 3 — Entité Food (table `foods`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 */
final class FoodModel
{
    private ?int $id = null;
    private string $name = '';
    private float $caloriesPer100g = 0.0;
    private float $proteins = 0.0;
    private float $carbs = 0.0;
    private float $fats = 0.0;
    private ?string $createdAt = null;
    private int $mealCount = 0;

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

    public function getCaloriesPer100g(): float
    {
        return $this->caloriesPer100g;
    }

    public function setCaloriesPer100g(float $caloriesPer100g): void
    {
        $this->caloriesPer100g = $caloriesPer100g;
    }

    public function getProteins(): float
    {
        return $this->proteins;
    }

    public function setProteins(float $proteins): void
    {
        $this->proteins = $proteins;
    }

    public function getCarbs(): float
    {
        return $this->carbs;
    }

    public function setCarbs(float $carbs): void
    {
        $this->carbs = $carbs;
    }

    public function getFats(): float
    {
        return $this->fats;
    }

    public function setFats(float $fats): void
    {
        $this->fats = $fats;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getMealCount(): int
    {
        return $this->mealCount;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) ? (int)$row['id'] : null;
        $model->name = (string)($row['name'] ?? '');
        $model->caloriesPer100g = isset($row['calories_per_100g']) && $row['calories_per_100g'] !== null
            ? (float)$row['calories_per_100g'] : 0.0;
        $model->proteins = isset($row['proteins']) && $row['proteins'] !== null
            ? (float)$row['proteins'] : 0.0;
        $model->carbs = isset($row['carbs']) && $row['carbs'] !== null
            ? (float)$row['carbs'] : 0.0;
        $model->fats = isset($row['fats']) && $row['fats'] !== null
            ? (float)$row['fats'] : 0.0;
        $model->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        $model->mealCount = (int)($row['meal_count'] ?? 0);
        return $model;
    }
}
