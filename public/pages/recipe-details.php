<?php
require_once __DIR__ . '/../../app/database.php';

// Start session to identify the current user.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../nav/header.php';

// Get recipe ID from URL.
$recipeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Get current user ID. Guests will have null.
$userId = isset($_SESSION['user_id'])
    ? (int) $_SESSION['user_id']
    : null;

$recipe = null;
$ingredients = [];

if ($recipeId && $recipeId > 0) {
    // Get recipe information and calculate nutrition per serving.
    $sql = "
        SELECT
            r.recipe_id,
            r.name,
            r.description,
            r.cooking_time,
            r.instructions,
            r.number_of_servings,
            r.image_url,

            COALESCE(
                SUM(ri.quantity * i.calories_per_100g / 100.0),
                0
            ) / r.number_of_servings AS calories,

            COALESCE(
                SUM(ri.quantity * i.protein_per_100g / 100.0),
                0
            ) / r.number_of_servings AS protein,

            COALESCE(
                SUM(ri.quantity * i.carbs_per_100g / 100.0),
                0
            ) / r.number_of_servings AS carbs,

            COALESCE(
                SUM(ri.quantity * i.fat_per_100g / 100.0),
                0
            ) / r.number_of_servings AS fat

        FROM recipes r

        LEFT JOIN recipe_ingredients ri
            ON r.recipe_id = ri.recipe_id

        LEFT JOIN ingredients i
            ON ri.ingredient_id = i.ingredient_id

    
        WHERE r.recipe_id = :recipe_id
        AND (r.user_id IS NULL
        OR r.user_id = :user_id
        )

        GROUP BY r.recipe_id
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'recipe_id' => $recipeId,
        'user_id' => $userId
    ]);

    $recipe = $stmt->fetch();

    // Get ingredient names, quantities, and units.
    if ($recipe) {
        $ingredientSql = "
            SELECT
                i.name,
                ri.quantity,
                ri.unit

            FROM recipe_ingredients ri

            JOIN ingredients i
                ON ri.ingredient_id = i.ingredient_id

            WHERE ri.recipe_id = :recipe_id

            ORDER BY i.name
        ";

        $ingredientStmt = $pdo->prepare($ingredientSql);
        $ingredientStmt->execute(['recipe_id' => $recipeId]);

        $ingredients = $ingredientStmt->fetchAll();
    }
}
?>

<div class="main-content recipe-details-page">

    <?php if (!$recipe): ?>

        <section class="recipe-not-found">
            <h1>Recipe Not Found</h1>
            <p>Sorry, we couldn't find this recipe.</p>
            <a href="/pages/recipes.php" class="recipe-link">
                Back to Recipes
            </a>
        </section>

    <?php else: ?>

        <a href="/pages/recipes.php" class="back-link">
            ← Back to Recipes
        </a>

        <section class="recipe-details-header">

            <div class="recipe-details-info">
                <h1><?= htmlspecialchars($recipe['name']) ?></h1>

                <p>
                    <?= htmlspecialchars($recipe['description'] ?? '') ?>
                </p>

                <div class="recipe-info">
                    <span>
                        <?= (int) $recipe['cooking_time'] ?> min
                    </span>

                    <span>
                        <?= (int) $recipe['number_of_servings'] ?> servings
                    </span>
                </div>
            </div>

            <?php if (!empty($recipe['image_url'])): ?>
                <img src="<?= htmlspecialchars($recipe['image_url']) ?>" alt="<?= htmlspecialchars($recipe['name']) ?>"
                    class="recipe-details-image">
            <?php endif; ?>

        </section>

        <!-- Nutrition Information -->
        <section class="recipe-nutrition">
            <h2>Nutrition per Serving</h2>

            <div class="nutrition-grid">

                <div class="nutrition-card">
                    <h3><?= round((float) $recipe['calories']) ?></h3>
                    <p>Calories (kcal)</p>
                </div>

                <div class="nutrition-card">
                    <h3><?= round((float) $recipe['protein'], 1) ?>g</h3>
                    <p>Protein</p>
                </div>

                <div class="nutrition-card">
                    <h3><?= round((float) $recipe['carbs'], 1) ?>g</h3>
                    <p>Carbs</p>
                </div>

                <div class="nutrition-card">
                    <h3><?= round((float) $recipe['fat'], 1) ?>g</h3>
                    <p>Fat</p>
                </div>

            </div>
        </section>

        <!-- Ingredients -->
        <section class="recipe-ingredients">
            <h2>Ingredients</h2>

            <ul>
                <?php foreach ($ingredients as $ingredient): ?>
                    <li>
                        <?= htmlspecialchars($ingredient['name']) ?>

                        <span>
                            <?= rtrim(rtrim(
                                number_format((float) $ingredient['quantity'], 2, '.', ''),
                                '0'
                            ), '.') ?>

                            <?= htmlspecialchars($ingredient['unit']) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <!-- Cooking Instructions -->
        <section class="recipe-instructions">
            <h2>Instructions</h2>

            <p>
                <?= nl2br(htmlspecialchars($recipe['instructions'] ?? '')) ?>
            </p>
        </section>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../nav/footer.php'; ?>