<?php
/**
 * Retrieve recipe information from the database
 * Provide public recipes, their ingredients, and nutritional information for the Recipe Discovery and Recommendation features
 */

require_once __DIR__ . '/../database.php';

class Recipe
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } else {
            global $pdo;
            $this->pdo = $pdo;
        }
    }

    /**
     * Get public recipes and optionally the current user's recipes with their ingredients and nutrition
     * @return array List of recipes
     */
    public function getPublicRecipesWithIngredients(?int $userId = null): array
    {
        $sql = "
        SELECT
            r.recipe_id,
            r.name,
            r.description,
            r.cooking_time,
            r.instructions,
            r.number_of_servings,
            r.image_url,

            (r.user_id IS NOT NULL) AS is_user_created,

            COALESCE(
                STRING_AGG(i.name, ', ' ORDER BY i.name),
                ''
            ) AS ingredients,

            COALESCE(
    JSON_AGG(
        JSON_BUILD_OBJECT(
            'ingredient_id', ri.ingredient_id,
            'name', i.name,
            'is_user_created',
            COALESCE(
                i.created_by = :ingredient_user_id,
                FALSE
            )
        )
        ORDER BY i.name
    ) FILTER (WHERE ri.ingredient_id IS NOT NULL),
    '[]'::json
) AS ingredient_list,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.calories_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                0
            ) AS calories,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.protein_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS protein,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.carbs_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS carbs,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.fat_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS fat 
             FROM recipes r

        LEFT JOIN recipe_ingredients ri
            ON r.recipe_id = ri.recipe_id

        LEFT JOIN ingredients i
            ON ri.ingredient_id = i.ingredient_id

        WHERE r.user_id IS NULL
           OR r.user_id = :user_id

        GROUP BY r.recipe_id

        ORDER BY r.name
    ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':user_id' => $userId,
            ':ingredient_user_id' => $userId
        ]);

        $recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($recipes as &$recipe) {
            $recipe['is_user_created'] =
                filter_var($recipe['is_user_created'], FILTER_VALIDATE_BOOLEAN);

            $recipe['ingredient_list'] = json_decode(
                $recipe['ingredient_list'],
                true
            ) ?? [];
        }

        unset($recipe);

        return $recipes;
    }




    /**
     * Get one recipe with nutrition per serving
     * Users can access public recipes and their own recipes only
     */
    public function getRecipeWithNutrition(
        int $recipeId,
        int $userId
    ): ?array {
        $sql = "
            SELECT
                r.recipe_id,
                r.user_id,
                r.name,
                r.number_of_servings,

                ROUND(
                    (
                        COALESCE(
                            SUM(ri.quantity * i.calories_per_100g / 100.0),
                            0
                        ) / NULLIF(r.number_of_servings, 0)
                    )::numeric,
                    0
                ) AS calories,

                ROUND(
                    (
                        COALESCE(
                            SUM(ri.quantity * i.protein_per_100g / 100.0),
                            0
                        ) / NULLIF(r.number_of_servings, 0)
                    )::numeric,
                    1
                ) AS protein,

                ROUND(
                    (
                        COALESCE(
                            SUM(ri.quantity * i.carbs_per_100g / 100.0),
                            0
                        ) / NULLIF(r.number_of_servings, 0)
                    )::numeric,
                    1
                ) AS carbs,

                ROUND(
                    (
                        COALESCE(
                            SUM(ri.quantity * i.fat_per_100g / 100.0),
                            0
                        ) / NULLIF(r.number_of_servings, 0)
                    )::numeric,
                    1
                ) AS fat

            FROM recipes r

            LEFT JOIN recipe_ingredients ri
                ON r.recipe_id = ri.recipe_id

            LEFT JOIN ingredients i
                ON ri.ingredient_id = i.ingredient_id

            WHERE r.recipe_id = :recipe_id
              AND (r.user_id IS NULL OR r.user_id = :user_id)

            GROUP BY r.recipe_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':recipe_id' => $recipeId,
            ':user_id' => $userId
        ]);

        $recipe = $stmt->fetch(PDO::FETCH_ASSOC);

        return $recipe ?: null;
    }

    /**
     * Get public recipes and recipes created by the current user
     * Includes recipe details, ingredients, and nutrition information
     * Used by Recipes page and Diet Tracking
     */
    public function getAvailableRecipesForUser(int $userId): array
    {
        $sql = "
        SELECT
            r.recipe_id,
            r.user_id,
            r.name,
            r.description,
            r.image_url,
            r.cooking_time,
            r.number_of_servings,
            r.created_at,

            STRING_AGG(
                DISTINCT i.name,
                ', ' ORDER BY i.name
            ) AS ingredients,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.calories_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                0
            ) AS calories,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.protein_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS protein,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.carbs_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS carbs,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.fat_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS fat

        FROM recipes r

        LEFT JOIN recipe_ingredients ri
            ON r.recipe_id = ri.recipe_id

        LEFT JOIN ingredients i
            ON ri.ingredient_id = i.ingredient_id

        WHERE r.user_id IS NULL
           OR r.user_id = :user_id

        GROUP BY r.recipe_id

        ORDER BY r.name;
    ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':user_id' => $userId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get ingredients available to the current user
     * Includes shared default ingredients and the user's personal ingredients
     *
     * @return array List of available ingredients.
     */
    public function getAvailableIngredientsForUser(int $userId): array
    {
        $sql = "
            SELECT
                ingredient_id,
                name,
                calories_per_100g,
                protein_per_100g,
                carbs_per_100g,
                fat_per_100g,

                CASE
                    WHEN created_by IS NULL THEN 'default'
                    ELSE 'personal'
                END AS ingredient_type

            FROM ingredients

            WHERE created_by IS NULL
               OR created_by = :user_id

            ORDER BY LOWER(name);
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':user_id' => $userId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Create a personal ingredient for the current user
     * Personal ingredients are only accessible to their owners
     * Nutrition values are stored per 100 grams
     *
     * @return array The newly created ingredient
     */
    public function createUserIngredient(
        int $userId,
        string $name,
        float $calories,
        float $protein,
        float $carbs,
        float $fat
    ): array {
        $sql = "
            INSERT INTO ingredients (
                created_by,
                name,
                calories_per_100g,
                protein_per_100g,
                carbs_per_100g,
                fat_per_100g
            )
            VALUES (
                :user_id,
                :name,
                :calories,
                :protein,
                :carbs,
                :fat
            )
            RETURNING
                ingredient_id,
                name,
                calories_per_100g,
                protein_per_100g,
                carbs_per_100g,
                fat_per_100g,
                'personal' AS ingredient_type;
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':user_id' => $userId,
            ':name' => $name,
            ':calories' => $calories,
            ':protein' => $protein,
            ':carbs' => $carbs,
            ':fat' => $fat
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    /**
     * Get all recipes created by the current user
     * Includes nutrition values per serving
     */
    public function getUserRecipes(int $userId): array
    {
        $sql = "
        SELECT
            r.recipe_id,
            r.name,
            r.description,
            r.cooking_time,
            r.number_of_servings,
            r.created_at,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.calories_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                0
            ) AS calories,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.protein_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS protein,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.carbs_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS carbs,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.fat_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS fat

        FROM recipes r

        LEFT JOIN recipe_ingredients ri
            ON r.recipe_id = ri.recipe_id

        LEFT JOIN ingredients i
            ON ri.ingredient_id = i.ingredient_id

        WHERE r.user_id = :user_id

        GROUP BY r.recipe_id

        ORDER BY r.created_at DESC;
    ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Get one recipe created by the current user
     * Includes its ingredients and nutrition values
     */
    public function getUserRecipeById(
        int $recipeId,
        int $userId
    ): ?array {
        $sql = "
        SELECT
            r.recipe_id,
            r.name,
            r.description,
            r.cooking_time,
            r.instructions,
            r.number_of_servings,
            r.created_at,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.calories_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                0
            ) AS calories,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.protein_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS protein,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.carbs_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS carbs,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.fat_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS fat

        FROM recipes r

        LEFT JOIN recipe_ingredients ri
            ON r.recipe_id = ri.recipe_id

        LEFT JOIN ingredients i
            ON ri.ingredient_id = i.ingredient_id

        WHERE r.recipe_id = :recipe_id
          AND r.user_id = :user_id

        GROUP BY r.recipe_id;
    ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':recipe_id' => $recipeId,
            ':user_id' => $userId
        ]);

        $recipe = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$recipe) {
            return null;
        }

        // Retrieve the recipe's ingredients
        $ingredientSql = "
        SELECT
            i.ingredient_id,
            i.name,
            ri.quantity,
            ri.unit,
            i.calories_per_100g,
            i.protein_per_100g,
            i.carbs_per_100g,
            i.fat_per_100g

        FROM recipe_ingredients ri

        JOIN ingredients i
            ON ri.ingredient_id = i.ingredient_id

        WHERE ri.recipe_id = :recipe_id

        ORDER BY i.name;
    ";

        $ingredientStmt = $this->pdo->prepare($ingredientSql);
        $ingredientStmt->execute([':recipe_id' => $recipeId]);

        $recipe['ingredients'] = $ingredientStmt->fetchAll(
            PDO::FETCH_ASSOC
        );

        return $recipe;
    }


    /**
     * Create a recipe and its ingredients
     * Both operations are saved in one transaction
     */
    public function createUserRecipe(
        int $userId,
        array $data,
        array $ingredients
    ): int {
        try {
            $this->pdo->beginTransaction();

            $sql = "
            INSERT INTO recipes (
                user_id,
                name,
                description,
                cooking_time,
                instructions,
                number_of_servings
            )
            VALUES (
                :user_id,
                :name,
                :description,
                :cooking_time,
                :instructions,
                :number_of_servings
            )
            RETURNING recipe_id;
        ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':name' => $data['name'],
                ':description' => $data['description'],
                ':cooking_time' => $data['cooking_time'],
                ':instructions' => $data['instructions'],
                ':number_of_servings' => $data['number_of_servings']
            ]);

            $recipeId = (int) $stmt->fetchColumn();

            $this->saveRecipeIngredients(
                $recipeId,
                $userId,
                $ingredients
            );

            $this->pdo->commit();

            return $recipeId;

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }


    /**
     * Update a recipe owned by the current user
     * Replaces its ingredient list within the same transaction
     */
    public function updateUserRecipe(
        int $recipeId,
        int $userId,
        array $data,
        array $ingredients
    ): bool {
        try {
            $this->pdo->beginTransaction();

            // Check recipe ownership.
            $checkSql = "
            SELECT recipe_id
            FROM recipes
            WHERE recipe_id = :recipe_id
              AND user_id = :user_id
            FOR UPDATE;
        ";

            $checkStmt = $this->pdo->prepare($checkSql);
            $checkStmt->execute([
                ':recipe_id' => $recipeId,
                ':user_id' => $userId
            ]);

            if (!$checkStmt->fetchColumn()) {
                $this->pdo->rollBack();
                return false;
            }

            // Update basic recipe information
            $sql = "
            UPDATE recipes
            SET
                name = :name,
                description = :description,
                cooking_time = :cooking_time,
                instructions = :instructions,
                number_of_servings = :number_of_servings

            WHERE recipe_id = :recipe_id
              AND user_id = :user_id;
        ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':name' => $data['name'],
                ':description' => $data['description'],
                ':cooking_time' => $data['cooking_time'],
                ':instructions' => $data['instructions'],
                ':number_of_servings' => $data['number_of_servings'],
                ':recipe_id' => $recipeId,
                ':user_id' => $userId
            ]);

            // Replace the existing ingredient list
            $deleteSql = "
            DELETE FROM recipe_ingredients
            WHERE recipe_id = :recipe_id;
        ";

            $deleteStmt = $this->pdo->prepare($deleteSql);
            $deleteStmt->execute([':recipe_id' => $recipeId]);

            $this->saveRecipeIngredients(
                $recipeId,
                $userId,
                $ingredients
            );

            $this->pdo->commit();

            return true;

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }


    /**
     * Delete a recipe owned by the current user
     */
    public function deleteUserRecipe(
        int $recipeId,
        int $userId
    ): bool {
        $sql = "
        DELETE FROM recipes
        WHERE recipe_id = :recipe_id
          AND user_id = :user_id;
    ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':recipe_id' => $recipeId,
            ':user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }


    /**
     * Save recipe ingredients
     * Only default ingredients and the current user's personal ingredients can be added to a recipe
     */
    private function saveRecipeIngredients(
        int $recipeId,
        int $userId,
        array $ingredients
    ): void {
        $sql = "
        INSERT INTO recipe_ingredients (
            recipe_id,
            ingredient_id,
            quantity,
            unit
        )

        SELECT
            :recipe_id,
            i.ingredient_id,
            :quantity,
            'g'

        FROM ingredients i

        WHERE i.ingredient_id = :ingredient_id
          AND (
              i.created_by IS NULL
              OR i.created_by = :user_id
          );
    ";

        $stmt = $this->pdo->prepare($sql);

        foreach ($ingredients as $ingredient) {
            $stmt->execute([
                ':recipe_id' => $recipeId,
                ':quantity' => $ingredient['quantity'],
                ':ingredient_id' => $ingredient['ingredient_id'],
                ':user_id' => $userId
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new InvalidArgumentException(
                    'One or more selected ingredients are unavailable.'
                );
            }
        }
    }

    /**
     * Get recipes for Recipe Discovery with server-side search, filtering, sorting, and pagination.
     *
     * @return array
     */
    public function getPaginatedRecipes(
        ?int $userId,
        string $search = '',
        ?int $maxTime = null,
        string $sort = 'name',
        int $page = 1,
        int $limit = 9
    ): array {
        // Validate pagination values
        $page = max(1, $page);
        $limit = max(1, min(24, $limit));

        // Only allow supported sorting options
        $sortOptions = [
            'name' => 'r.name ASC',
            'time' => 'r.cooking_time ASC',
            'calories' => 'calories ASC'
        ];

        $orderBy = $sortOptions[$sort] ?? $sortOptions['name'];

        // Build WHERE conditions
        $where = [
            '(r.user_id IS NULL OR r.user_id = :user_id)'
        ];

        $params = [
            ':user_id' => $userId
        ];

        if ($search !== '') {
            $where[] = "(
            r.name ILIKE :search_name
            OR EXISTS (
                SELECT 1
                FROM recipe_ingredients ri_search
                JOIN ingredients i_search
                    ON ri_search.ingredient_id = i_search.ingredient_id
                WHERE ri_search.recipe_id = r.recipe_id
                  AND i_search.name ILIKE :search_ingredient
            )
        )";

            $searchTerm = '%' . $search . '%';

            $params[':search_name'] = $searchTerm;
            $params[':search_ingredient'] = $searchTerm;
        }

        if ($maxTime !== null) {
            $where[] = 'r.cooking_time <= :max_time';
            $params[':max_time'] = $maxTime;
        }

        $whereSQL = implode(' AND ', $where);

        // Count matching recipes for pagination
        $countSQL = "
        SELECT COUNT(*)
        FROM recipes r
        WHERE $whereSQL
    ";

        $countStmt = $this->pdo->prepare($countSQL);

        foreach ($params as $key => $value) {
            if ($value === null) {
                $countStmt->bindValue($key, null, PDO::PARAM_NULL);
            } elseif ($key === ':user_id' || $key === ':max_time') {
                $countStmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $countStmt->bindValue($key, $value, PDO::PARAM_STR);
            }
        }

        $countStmt->execute();

        $total = (int) $countStmt->fetchColumn();
        $totalPages = (int) ceil($total / $limit);

        // Keep the requested page within the available range
        $page = min($page, max(1, $totalPages));
        $offset = ($page - 1) * $limit;

        // Get recipes for the current page
        $sql = "
        SELECT
            r.recipe_id,
            r.name,
            r.description,
            r.cooking_time,
            r.instructions,
            r.number_of_servings,
            r.image_url,

            (r.user_id IS NOT NULL) AS is_user_created,

            COALESCE(
                STRING_AGG(i.name, ', ' ORDER BY i.name),
                ''
            ) AS ingredients,

            COALESCE(
                JSON_AGG(
                    JSON_BUILD_OBJECT(
                        'ingredient_id', ri.ingredient_id,
                        'name', i.name,
                        'is_user_created',
                        COALESCE(
                            i.created_by = :ingredient_user_id,
                            FALSE
                        )
                    )
                    ORDER BY i.name
                ) FILTER (WHERE ri.ingredient_id IS NOT NULL),
                '[]'::json
            ) AS ingredient_list,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.calories_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                0
            ) AS calories,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.protein_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS protein,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.carbs_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS carbs,

            ROUND(
                (
                    COALESCE(
                        SUM(ri.quantity * i.fat_per_100g / 100.0),
                        0
                    ) / NULLIF(r.number_of_servings, 0)
                )::numeric,
                1
            ) AS fat

        FROM recipes r

        LEFT JOIN recipe_ingredients ri
            ON r.recipe_id = ri.recipe_id

        LEFT JOIN ingredients i
            ON ri.ingredient_id = i.ingredient_id

        WHERE $whereSQL

        GROUP BY r.recipe_id

        ORDER BY $orderBy

        LIMIT :limit
        OFFSET :offset
    ";

        $stmt = $this->pdo->prepare($sql);

        // Bind regular query parameters
        foreach ($params as $key => $value) {
            if ($value === null) {
                $stmt->bindValue($key, null, PDO::PARAM_NULL);
            } elseif ($key === ':user_id' || $key === ':max_time') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
        }

        $stmt->bindValue(
            ':ingredient_user_id',
            $userId,
            $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        $recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Convert database values to the expected JavaScript types
        foreach ($recipes as &$recipe) {
            $recipe['is_user_created'] = filter_var(
                $recipe['is_user_created'],
                FILTER_VALIDATE_BOOLEAN
            );

            $recipe['ingredient_list'] = json_decode(
                $recipe['ingredient_list'],
                true
            ) ?? [];
        }

        unset($recipe);

        return [
            'recipes' => $recipes,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => $totalPages
        ];
    }

}
