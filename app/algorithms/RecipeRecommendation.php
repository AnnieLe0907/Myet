<?php
/**
 * Recommend recipes based on the ingredients available in the user's pantry 
 * Calculates a score using pantry coverage,expiration priority, and cooking time, then ranks recipes from the highest score to the lowest score -> PHP Computation Recommendation and Ranking
 */

class RecipeRecommendation
{
    // Weights used to calculate the recommendation score
    private const COVERAGE_WEIGHT = 0.7;
    private const EXPIRATION_WEIGHT = 0.2;
    private const TIME_WEIGHT = 0.1;

    /**
     * Recommend and rank recipes based on pantry ingredients
     */
    public function recommendRecipes(
        array $recipes,
        array $pantryItems,
        ?int $maxCookingTime = null
    ): array {

        // Get usable pantry ingredients and their expiration dates
        $pantry = $this->preparePantry($pantryItems);

        foreach ($recipes as &$recipe) {

            $recipeIngredients = $recipe['ingredient_list'] ?? [];

            $matchedIngredients = [];
            $missingIngredients = [];
            $expiringIngredients = [];
            $earliestExpirationDate = null;

            // Compare each recipe ingredient with the user's pantry
            foreach ($recipeIngredients as $ingredient) {

                $ingredientId = $this->getIngredientId($ingredient);

                if ($ingredientId === null) {
                    continue;
                }

                if (isset($pantry[$ingredientId])) {

                    $matchedIngredients[] = $ingredient;
                    $expirationDate = $pantry[$ingredientId]['expiration_date'];

                    if (
                        $expirationDate !== null &&
                        (
                            $earliestExpirationDate === null ||
                            $expirationDate < $earliestExpirationDate
                        )
                    ) {
                        $earliestExpirationDate = $expirationDate;
                    }

                    if ($pantry[$ingredientId]['expiring_soon']) {
                        $expiringIngredients[] = $ingredient;
                    }

                } else {
                    $missingIngredients[] = $ingredient;
                }
            }

            $totalIngredients = count($matchedIngredients)
                + count($missingIngredients);

            // Calculate the percentage of recipe ingredients available
            $coverageScore = $totalIngredients > 0
                ? (count($matchedIngredients) / $totalIngredients) * 100
                : 0;

            // Calculate the percentage of matched ingredients that are expiring soon
            $expirationScore = count($matchedIngredients) > 0
                ? (count($expiringIngredients) / count($matchedIngredients)) * 100
                : 0;

            // Calculate the cooking time score
            $timeScore = $this->calculateTimeScore(
                $recipe['cooking_time'] ?? null,
                $maxCookingTime
            );

            // Calculate the final recommendation score
            $recommendationScore =
                self::COVERAGE_WEIGHT * $coverageScore
                + self::EXPIRATION_WEIGHT * $expirationScore
                + self::TIME_WEIGHT * $timeScore;

            // Add recommendation information to the recipe
            $recipe['recommendation_score'] = round($recommendationScore, 2);
            $recipe['pantry_coverage'] = round($coverageScore, 2);
            $recipe['expiration_score'] = round($expirationScore, 2);
            $recipe['time_score'] = round($timeScore, 2);

            $recipe['matched_ingredients'] = $matchedIngredients;
            $recipe['missing_ingredients'] = $missingIngredients;
            $recipe['expiring_ingredients'] = $expiringIngredients;
            $recipe['earliest_expiration_date'] = $earliestExpirationDate;
        }

        unset($recipe);

        // Only recommend recipes that match at least one pantry ingredient
        $recipes = array_values(array_filter($recipes, function ($recipe) {
            return count($recipe['matched_ingredients']) > 0;
        }));

        // Rank recipes by recommendation score (Best Match by default)
        usort($recipes, function ($a, $b) {
            return $b['recommendation_score'] <=> $a['recommendation_score'];
        });

        return $recipes;
    }

    /**
     * Prepare pantry ingredients for faster ingredient matching
     * Expired ingredients are excluded from recommendations
     */
    private function preparePantry(array $pantryItems): array
    {
        $pantry = [];

        $today = new DateTimeImmutable('today');
        $soonLimit = $today->modify('+3 days');

        foreach ($pantryItems as $item) {

            $ingredientId = $this->getIngredientId($item);

            if ($ingredientId === null) {
                continue;
            }

            $expirationDate = $item['expiration_date'] ?? null;

            $expiringSoon = false;

            if (!empty($expirationDate)) {

                $expiration = DateTimeImmutable::createFromFormat(
                    '!Y-m-d',
                    $expirationDate
                );

                // Skip invalid expiration dates
                if (
                    $expiration === false ||
                    $expiration->format('Y-m-d') !== $expirationDate
                ) {
                    continue;
                }

                // Do not recommend recipes using expired ingredients
                if ($expiration < $today) {
                    continue;
                }

                // Ingredients expiring within the next 3 days get priority
                $expiringSoon = $expiration <= $soonLimit;
            }

            // Keep the most urgent expiration date if an ingredient appears more than once in the pantry
            if (
                !isset($pantry[$ingredientId]) ||
                (
                    $expirationDate !== null &&
                    (
                        $pantry[$ingredientId]['expiration_date'] === null ||
                        $expirationDate < $pantry[$ingredientId]['expiration_date']
                    )
                )
            ) {
                $pantry[$ingredientId] = [
                    'expiring_soon' => $expiringSoon,
                    'expiration_date' => $expirationDate
                ];
            }
        }

        return $pantry;
    }

    /**
     * Get an ingredient ID from either an ID value or an ingredient array
     */
    private function getIngredientId($ingredient): ?int
    {
        if (is_array($ingredient)) {
            $ingredient = $ingredient['ingredient_id'] ?? null;
        }

        if (
            filter_var($ingredient, FILTER_VALIDATE_INT) === false ||
            (int) $ingredient <= 0
        ) {
            return null;
        }

        return (int) $ingredient;
    }

    /**
     * Calculate how well a recipe matches the user's cooking time limit
     */
    private function calculateTimeScore(
        $cookingTime,
        ?int $maxCookingTime
    ): float {

        // If the user has not set a time limit, do not penalize recipes
        if ($maxCookingTime === null || $maxCookingTime <= 0) {
            return 100;
        }

        if (!is_numeric($cookingTime) || $cookingTime <= 0) {
            return 0;
        }

        // Recipes within the time limit receive the full score
        if ($cookingTime <= $maxCookingTime) {
            return 100;
        }

        // Recipes exceeding the limit receive a lower score
        return max(
            0,
            ($maxCookingTime / $cookingTime) * 100
        );
    }
}
