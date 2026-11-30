<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../app/models/Recipe.php';
require_once __DIR__ . '/../../app/models/Pantry.php';
require_once __DIR__ . '/../../app/algorithms/RecipeRecommendation.php';

try {
    $recipeModel = new Recipe();

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $action = $_GET['action'] ?? '';

    $userId = isset($_SESSION['user_id'])
        ? (int) $_SESSION['user_id']
        : null;

    // Normal recipe discovery with server-side processing
    if ($action !== 'recommendations') {

        $search = trim($_GET['search'] ?? '');

        $maxTime = null;

        if (
            isset($_GET['max_time']) &&
            $_GET['max_time'] !== '' &&
            $_GET['max_time'] !== 'all'
        ) {
            $maxTime = filter_var(
                $_GET['max_time'],
                FILTER_VALIDATE_INT
            );

            if ($maxTime === false || $maxTime <= 0) {
                http_response_code(400);

                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid cooking time.'
                ]);

                exit;
            }
        }

        $sort = $_GET['sort'] ?? 'name';

        $allowedSorts = ['name', 'time', 'calories'];

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'name';
        }

        $page = filter_var(
            $_GET['page'] ?? 1,
            FILTER_VALIDATE_INT
        );

        $page = ($page === false || $page < 1) ? 1 : $page;

        $limit = 9;

        $result = $recipeModel->getPaginatedRecipes(
            $userId,
            $search,
            $maxTime,
            $sort,
            $page,
            $limit
        );

        echo json_encode([
            'success' => true,
            'recipes' => $result['recipes'],
            'pagination' => [
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total' => $result['total'],
                'total_pages' => $result['total_pages']
            ]
        ]);

        exit;
    }

    // Recommendation requires a logged-in user
    if ($userId === null) {
        http_response_code(401);

        echo json_encode([
            'success' => false,
            'message' => 'Please log in to view recommended recipes.'
        ]);

        exit;
    }

    // Get the user's pantry ingredients
    $pantryModel = new Pantry();
    $pantryItems = $pantryModel->getAllByUser($userId);

    // Get all public recipes and the current user's recipes
    $recipes = $recipeModel->getPublicRecipesWithIngredients($userId);

    // Calculate recommendation scores and rank recipes
    $algorithm = new RecipeRecommendation();

    $maxCookingTime = (
        isset($_GET['max_time']) &&
        $_GET['max_time'] !== '' &&
        $_GET['max_time'] !== 'all'
    )
        ? (int) $_GET['max_time']
        : null;

    $recommendedRecipes = $algorithm->recommendRecipes(
        $recipes,
        $pantryItems,
        $maxCookingTime
    );

    echo json_encode([
        'success' => true,
        'recipes' => $recommendedRecipes
    ]);

} catch (Throwable $e) {

    error_log('Recipe API error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to load recipes.'
    ]);
}