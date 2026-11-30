<?php
/**
 * Coordinate My Recipes operations
 * Handle ingredient selection and personal ingredient creation
 */

require_once __DIR__ . '/../models/Recipe.php';

class RecipeController
{
    private Recipe $recipe;

    public function __construct(PDO $db)
    {
        $this->recipe = new Recipe($db);
    }

    /**
     * Get shared ingredients and personal ingredients belonging to the current user
     */
    public function getAvailableIngredients(int $userId): array
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        return $this->recipe->getAvailableIngredientsForUser($userId);
    }

    /**
     * Create a personal ingredient for the current user
     * Nutrition values are entered per 100 grams
     */
    public function createIngredient(
        int $userId,
        array $data
    ): array {
        if ($userId <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        // Validate ingredient name
        $name = trim($data['name'] ?? '');

        if ($name === '') {
            throw new InvalidArgumentException(
                'Please enter an ingredient name.'
            );
        }

        if (strlen($name) > 100) {
            throw new InvalidArgumentException(
                'Ingredient name must not exceed 100 characters.'
            );
        }

        // Validate nutrition fields
        $requiredFields = [
            'calories',
            'protein',
            'carbs',
            'fat'
        ];

        $nutrition = [];

        foreach ($requiredFields as $field) {
            if (
                !isset($data[$field]) ||
                $data[$field] === '' ||
                !is_numeric($data[$field])
            ) {
                throw new InvalidArgumentException(
                    "Please enter a valid {$field} value."
                );
            }

            $value = (float) $data[$field];

            if (!is_finite($value) || $value < 0) {
                throw new InvalidArgumentException(
                    "{$field} must be a non-negative number."
                );
            }

            if ($value > 999999.99) {
                throw new InvalidArgumentException(
                    "{$field} value is too large."
                );
            }

            $nutrition[$field] = $value;
        }

        return $this->recipe->createUserIngredient(
            $userId,
            $name,
            $nutrition['calories'],
            $nutrition['protein'],
            $nutrition['carbs'],
            $nutrition['fat']
        );
    }


    /**
     * Get one recipe for viewing or editing
     */
    public function getMyRecipe(
        int $recipeId,
        int $userId
    ): ?array {
        if ($userId <= 0 || $recipeId <= 0) {
            throw new InvalidArgumentException('Invalid recipe or user ID.');
        }

        return $this->recipe->getUserRecipeById(
            $recipeId,
            $userId
        );
    }

    /**
     * Get all recipes created by the current user
     */
    public function getMyRecipes(int $userId): array
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        return $this->recipe->getUserRecipes($userId);
    }


    /**
     * Create a recipe for the current user
     */
    public function createRecipe(
        int $userId,
        array $data
    ): int {
        if ($userId <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        [$recipeData, $ingredients] = $this->validateRecipeData($data);

        return $this->recipe->createUserRecipe(
            $userId,
            $recipeData,
            $ingredients
        );
    }


    /**
     * Update a recipe owned by the current user
     */
    public function updateRecipe(
        int $recipeId,
        int $userId,
        array $data
    ): bool {
        if ($recipeId <= 0 || $userId <= 0) {
            throw new InvalidArgumentException('Invalid recipe or user ID.');
        }

        [$recipeData, $ingredients] = $this->validateRecipeData($data);

        return $this->recipe->updateUserRecipe(
            $recipeId,
            $userId,
            $recipeData,
            $ingredients
        );
    }


    /**
     * Delete a recipe owned by the current user
     */
    public function deleteRecipe(
        int $recipeId,
        int $userId
    ): bool {
        if ($recipeId <= 0 || $userId <= 0) {
            throw new InvalidArgumentException('Invalid recipe or user ID.');
        }

        return $this->recipe->deleteUserRecipe(
            $recipeId,
            $userId
        );
    }


    /**
     * Validate recipe information and ingredient quantities
     */
    private function validateRecipeData(array $data): array
    {
        // Validate recipe name.
        $name = trim($data['name'] ?? '');

        if ($name === '') {
            throw new InvalidArgumentException(
                'Please enter a recipe name.'
            );
        }

        if (mb_strlen($name) > 250) {
            throw new InvalidArgumentException(
                'Recipe name must not exceed 250 characters.'
            );
        }

        // Validate cooking time
        $cookingTime = $data['cooking_time'] ?? null;

        if (
            !is_numeric($cookingTime) ||
            (float) $cookingTime <= 0 ||
            floor((float) $cookingTime) != (float) $cookingTime
        ) {
            throw new InvalidArgumentException(
                'Please enter a valid cooking time.'
            );
        }

        // Validate number of servings
        $servings = $data['number_of_servings'] ?? null;

        if (
            !is_numeric($servings) ||
            !is_finite((float) $servings) ||
            (float) $servings <= 0
        ) {
            throw new InvalidArgumentException(
                'Please enter a valid number of servings.'
            );
        }

        // Validate instructions
        $instructions = trim($data['instructions'] ?? '');

        if ($instructions === '') {
            throw new InvalidArgumentException(
                'Please enter cooking instructions.'
            );
        }

        // Description is optional
        $description = trim($data['description'] ?? '');

        // Validate ingredients
        $inputIngredients = $data['ingredients'] ?? null;

        if (!is_array($inputIngredients) || count($inputIngredients) === 0) {
            throw new InvalidArgumentException(
                'Please add at least one ingredient.'
            );
        }

        $ingredients = [];
        $usedIngredientIds = [];

        foreach ($inputIngredients as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException(
                    'Invalid ingredient information.'
                );
            }

            $ingredientId = $item['ingredient_id'] ?? null;
            $quantity = $item['quantity'] ?? null;

            if (
                !is_numeric($ingredientId) ||
                (int) $ingredientId <= 0 ||
                (string) (int) $ingredientId !== (string) $ingredientId
            ) {
                throw new InvalidArgumentException(
                    'Please select a valid ingredient.'
                );
            }

            $ingredientId = (int) $ingredientId;

            if (isset($usedIngredientIds[$ingredientId])) {
                throw new InvalidArgumentException(
                    'An ingredient can only be added once.'
                );
            }

            if (
                !is_numeric($quantity) ||
                !is_finite((float) $quantity) ||
                (float) $quantity <= 0
            ) {
                throw new InvalidArgumentException(
                    'Please enter a valid ingredient quantity.'
                );
            }

            $usedIngredientIds[$ingredientId] = true;

            $ingredients[] = [
                'ingredient_id' => $ingredientId,
                'quantity' => (float) $quantity
            ];
        }

        $recipeData = [
            'name' => $name,
            'description' => $description,
            'cooking_time' => (int) $cookingTime,
            'instructions' => $instructions,
            'number_of_servings' => (float) $servings
        ];

        return [$recipeData, $ingredients];
    }

}
