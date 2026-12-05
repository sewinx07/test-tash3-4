<?php
declare(strict_types=1);

/**
 * MODULE 3 — Entité Meal (table `meals`) avec données alimentaires jointes.
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 */
final class MealModel
{
    private ?int $id = null;
    private int $userId = 0;
    private int $foodId = 0;
    private string $mealDate = '';
    private string $mealType = 'breakfast';
    private float $quantity = 0.0;
    private ?string $createdAt = null;

    /* Données issues de la jointure avec `foods` (alias SQL). */
    private string $foodName = '';
    private float $caloriesPer100g = 0.0;
    private float $proteinsPer100g = 0.0;
    private float $carbsPer100g = 0.0;
    private float $fatsPer100g = 0.0;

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

    public function getFoodId(): int
    {
        return $this->foodId;
    }

    public function setFoodId(int $foodId): void
    {
        $this->foodId = $foodId;
    }

    public function getMealDate(): string
    {
        return $this->mealDate;
    }

    public function setMealDate(string $mealDate): void
    {
        $this->mealDate = $mealDate;
    }

    public function getMealType(): string
    {
        return $this->mealType;
    }

    public function setMealType(string $mealType): void
    {
        $this->mealType = $mealType;
    }

    public function getQuantity(): float
    {
        return $this->quantity;
    }

    public function setQuantity(float $quantity): void
    {
        $this->quantity = $quantity;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getFoodName(): string
    {
        return $this->foodName;
    }

    public function setFoodName(string $foodName): void
    {
        $this->foodName = $foodName;
    }

    public function getCaloriesPer100g(): float
    {
        return $this->caloriesPer100g;
    }

    public function setCaloriesPer100g(float $caloriesPer100g): void
    {
        $this->caloriesPer100g = $caloriesPer100g;
    }

    public function getProteinsPer100g(): float
    {
        return $this->proteinsPer100g;
    }

    public function setProteinsPer100g(float $proteinsPer100g): void
    {
        $this->proteinsPer100g = $proteinsPer100g;
    }

    public function getCarbsPer100g(): float
    {
        return $this->carbsPer100g;
    }

    public function setCarbsPer100g(float $carbsPer100g): void
    {
        $this->carbsPer100g = $carbsPer100g;
    }

    public function getFatsPer100g(): float
    {
        return $this->fatsPer100g;
    }

    public function setFatsPer100g(float $fatsPer100g): void
    {
        $this->fatsPer100g = $fatsPer100g;
    }

    /** Calcul pur PHP : calories = calories pour 100 g × quantité / 100. */
    public function getCalculatedCalories(): float
    {
        return round($this->caloriesPer100g * $this->quantity / 100, 1);
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC) avec jointure. */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) ? (int)$row['id'] : null;
        $model->userId = (int)($row['user_id'] ?? 0);
        $model->foodId = (int)($row['food_id'] ?? 0);
        $model->mealDate = (string)($row['meal_date'] ?? '');
        $model->mealType = (string)($row['meal_type'] ?? 'breakfast');
        $model->quantity = isset($row['quantity']) && $row['quantity'] !== null
            ? (float)$row['quantity'] : 0.0;
        $model->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;

        $model->foodName = (string)($row['food_name'] ?? '');
        $model->caloriesPer100g = isset($row['calories_per_100g']) && $row['calories_per_100g'] !== null
            ? (float)$row['calories_per_100g'] : 0.0;
        $model->proteinsPer100g = isset($row['proteins']) && $row['proteins'] !== null
            ? (float)$row['proteins'] : 0.0;
        $model->carbsPer100g = isset($row['carbs']) && $row['carbs'] !== null
            ? (float)$row['carbs'] : 0.0;
        $model->fatsPer100g = isset($row['fats']) && $row['fats'] !== null
            ? (float)$row['fats'] : 0.0;
        return $model;
    }
}
