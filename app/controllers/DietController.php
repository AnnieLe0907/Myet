<?php
/**
 * Coordinates Diet Tracking operations
 * Connects meal logs, recipes, nutrition targets, and calculations
 * 
 */

require_once __DIR__ . '/../models/MealLog.php';
require_once __DIR__ . '/../models/NutritionTarget.php';
require_once __DIR__ . '/../models/Recipe.php';
require_once __DIR__ . '/../services/NutritionCalculator.php';
require_once __DIR__ . '/../models/User.php';

class DietController
{
    private MealLog $mealLog;
    private NutritionTarget $nutritionTarget;
    private Recipe $recipe;
    private User $user;

    public function __construct(PDO $db)
    {
        $this->mealLog = new MealLog($db);
        $this->nutritionTarget = new NutritionTarget($db);
        $this->recipe = new Recipe($db);
        $this->user = new User($db);
    }

    /**
     * Get meals, nutrition totals, and targets for one day
     */
    public function getDailyOverview(
        int $userId,
        string $date
    ): array {
        $meals = $this->mealLog->getByDate($userId, $date);
        $target = $this->nutritionTarget->getCurrentTarget(
            $userId,
            $date
        );

        $totals = [
            'calories' => 0,
            'protein' => 0,
            'carbs' => 0,
            'fat' => 0
        ];

        foreach ($meals as $meal) {
            $totals['calories'] += (float) $meal['calories_consumed'];
            $totals['protein'] += (float) $meal['protein_consumed'];
            $totals['carbs'] += (float) $meal['carbs_consumed'];
            $totals['fat'] += (float) $meal['fat_consumed'];
        }

        return [
            'date' => $date,
            'meals' => $meals,
            'totals' => $totals,
            'target' => $target
        ];
    }

    /**
     * Get nutrition history within a date range
     */
    public function getNutritionHistory(
        int $userId,
        string $startDate,
        string $endDate
    ): array {
        return $this->mealLog->getHistory(
            $userId,
            $startDate,
            $endDate
        );
    }

    /**
     * Generate and save a calculated nutrition target
     */
    public function generateNutritionTarget(
        int $userId,
        array $profile,
        ?string $effectiveDate = null
    ): array {
        $requiredFields = [
            'age',
            'sex',
            'weight',
            'height',
            'activity_level',
            'goal'
        ];

        foreach ($requiredFields as $field) {
            if (!isset($profile[$field])) {
                throw new InvalidArgumentException(
                    "Missing profile field: {$field}."
                );
            }
        }

        $result = NutritionCalculator::calculateDailyTargets(
            (int) $profile['age'],
            $profile['sex'],
            (float) $profile['weight'],
            (float) $profile['height'],
            $profile['activity_level'],
            $profile['goal']
        );

        $targets = $result['targets'];

        $targetId = $this->nutritionTarget->saveTarget(
            $userId,
            $targets['calories'],
            $targets['protein'],
            $targets['carbs'],
            $targets['fat'],
            'calculated',
            $effectiveDate
        );

        return [
            'target_id' => $targetId,
            'bmr' => $result['bmr'],
            'tdee' => $result['tdee'],
            'targets' => $targets
        ];
    }

    /**
     * Get the user's nutrition profile
     */
    public function getUserProfile(int $userId): ?array
    {
        $profile = $this->user->getProfile($userId);

        return $profile ?: null;
    }

    /**
     * Update the user's profile and generate new nutrition goals
     */
    public function saveUserProfile(
        int $userId,
        array $profile,
        ?string $effectiveDate = null
    ): array {
        $requiredFields = [
            'age',
            'sex',
            'height',
            'weight',
            'activity_level',
            'goal'
        ];

        foreach ($requiredFields as $field) {
            if (
                !isset($profile[$field]) ||
                $profile[$field] === ''
            ) {
                throw new InvalidArgumentException(
                    "Please provide {$field}."
                );
            }
        }

        // Validate age, height, and weight
        if (
            !filter_var($profile['age'], FILTER_VALIDATE_INT) ||
            (int) $profile['age'] < 13 ||
            (int) $profile['age'] > 120
        ) {
            throw new InvalidArgumentException('Please enter a valid age.');
        }

        if (
            !is_numeric($profile['height']) ||
            (float) $profile['height'] < 80 ||
            (float) $profile['height'] > 250
        ) {
            throw new InvalidArgumentException('Please enter a valid height in cm.');
        }

        if (
            !is_numeric($profile['weight']) ||
            (float) $profile['weight'] < 20 ||
            (float) $profile['weight'] > 500
        ) {
            throw new InvalidArgumentException('Please enter a valid weight in kg.');
        }

        // Validate allowed values
        if (!in_array($profile['sex'], ['female', 'male'], true)) {
            throw new InvalidArgumentException('Invalid sex value.');
        }

        $allowedActivityLevels = [
            'sedentary',
            'lightly_active',
            'moderately_active',
            'very_active',
            'extra_active'
        ];

        if (!in_array($profile['activity_level'], $allowedActivityLevels, true)) {
            throw new InvalidArgumentException('Invalid activity level.');
        }

        if (!in_array($profile['goal'], ['lose', 'maintain', 'gain'], true)) {
            throw new InvalidArgumentException('Invalid weight goal.');
        }

        // Normalize values before saving
        $profile['age'] = (int) $profile['age'];
        $profile['height'] = (float) $profile['height'];
        $profile['weight'] = (float) $profile['weight'];

        // Save profile information
        $this->user->updateProfile($userId, $profile);

        // Generate nutrition goals using the updated profile
        return $this->generateNutritionTarget(
            $userId,
            $profile,
            $effectiveDate
        );
    }

    /**
     * Save nutrition targets customized by the user
     */
    public function saveCustomTarget(
        int $userId,
        array $targets,
        ?string $effectiveDate = null
    ): int {
        $requiredFields = [
            'calories',
            'protein',
            'carbs',
            'fat'
        ];

        foreach ($requiredFields as $field) {
            if (
                !isset($targets[$field]) ||
                !is_numeric($targets[$field])
            ) {
                throw new InvalidArgumentException(
                    "Invalid target field: {$field}."
                );
            }
        }

        return $this->nutritionTarget->saveTarget(
            $userId,
            (float) $targets['calories'],
            (float) $targets['protein'],
            (float) $targets['carbs'],
            (float) $targets['fat'],
            'custom',
            $effectiveDate
        );
    }

    /**
     * Calculate nutrition for a recipe and serving amount
     * Recipe nutrition is retrieved from the database, not from the client
     */
    private function calculateMealNutrition(
        int $recipeId,
        int $userId,
        float $servings
    ): array {
        if ($recipeId <= 0) {
            throw new InvalidArgumentException('Invalid recipe ID.');
        }

        if ($servings <= 0) {
            throw new InvalidArgumentException(
                'Servings must be greater than zero.'
            );
        }

        $recipe = $this->recipe->getRecipeWithNutrition(
            $recipeId,
            $userId
        );

        if ($recipe === null) {
            throw new InvalidArgumentException(
                'Recipe not found or access denied.'
            );
        }

        return [
            'calories' => round(
                (float) $recipe['calories'] * $servings,
                2
            ),
            'protein' => round(
                (float) $recipe['protein'] * $servings,
                2
            ),
            'carbs' => round(
                (float) $recipe['carbs'] * $servings,
                2
            ),
            'fat' => round(
                (float) $recipe['fat'] * $servings,
                2
            )
        ];
    }

    /**
     * Add a meal using nutrition calculated on the server
     */
    public function addMeal(
        int $userId,
        int $recipeId,
        string $mealType,
        string $date,
        float $servings
    ): int {
        $nutrition = $this->calculateMealNutrition(
            $recipeId,
            $userId,
            $servings
        );

        return $this->mealLog->addMeal(
            $userId,
            $recipeId,
            $mealType,
            $date,
            $servings,
            $nutrition
        );
    }

    /**
     * Update a meal using nutrition calculated on the server
     */
    public function updateMeal(
        int $logId,
        int $userId,
        int $recipeId,
        string $mealType,
        string $date,
        float $servings
    ): bool {
        if ($logId <= 0) {
            throw new InvalidArgumentException('Invalid meal log ID.');
        }

        $nutrition = $this->calculateMealNutrition(
            $recipeId,
            $userId,
            $servings
        );

        return $this->mealLog->updateMeal(
            $logId,
            $userId,
            $recipeId,
            $mealType,
            $date,
            $servings,
            $nutrition
        );
    }

    /**
     * Delete a meal belonging to the user
     */
    public function deleteMeal(int $logId, int $userId): bool
    {
        return $this->mealLog->deleteMeal($logId, $userId);
    }

    /**
     * Get the user's current nutrition target
     */
    public function getCurrentTarget(
        int $userId,
        ?string $date = null
    ): ?array {
        return $this->nutritionTarget->getCurrentTarget(
            $userId,
            $date
        );
    }

    /**
     * Get the user's nutrition target history
     */
    public function getTargetHistory(int $userId): array
    {
        return $this->nutritionTarget->getHistory($userId);
    }

    /**
     * Apply the current nutrition target to all past meal history
     */
    public function applyCurrentGoalsToHistory(int $userId): void
    {
        $today = date('Y-m-d');

        // Get the target currently active today
        $currentTarget = $this->nutritionTarget->getCurrentTarget(
            $userId,
            $today
        );

        if ($currentTarget === null) {
            throw new InvalidArgumentException(
                'Please set your nutrition goals before applying them to history.'
            );
        }

        // Find the first day with a meal record
        $firstLogDate = $this->mealLog->getFirstLogDate($userId);

        if ($firstLogDate === null || $firstLogDate >= $today) {
            throw new InvalidArgumentException(
                'There are no past meal records to update.'
            );
        }

        $this->nutritionTarget->applyCurrentTargetToHistory(
            $userId,
            $currentTarget,
            $firstLogDate,
            $today
        );
    }
}
