<?php
/**
 * API endpoint for Diet Tracking
 * Handle meal logs, daily nutrition, nutrition history, and goals
 */

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../app/database.php';
require_once __DIR__ . '/../../app/controllers/DietController.php';
require_once __DIR__ . '/../../app/models/Recipe.php';

/**
 * Send a JSON response and stop execution
 */
function sendResponse(
    int $statusCode,
    array $data
): void {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

// API requests must have an authenticated user
if (!isset($_SESSION['user_id'])) {
    sendResponse(401, [
        'success' => false,
        'message' => 'Please log in to access Diet Tracking.'
    ]);
}

$userId = (int) $_SESSION['user_id'];

try {
    $controller = new DietController($pdo);
    $recipeModel = new Recipe($pdo);

    $method = $_SERVER['REQUEST_METHOD'];

    // Read JSON request data for POST requests
    $input = [];

    if ($method === 'POST') {
        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true);

        if (!is_array($input)) {
            $input = $_POST;
        }
    }

    $action = $_GET['action'] ?? $input['action'] ?? '';

    switch ($action) {

        // Get available recipes for the meal selector
        case 'recipes':
            if ($method !== 'GET') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $recipes = $recipeModel->getAvailableRecipesForUser($userId);

            sendResponse(200, [
                'success' => true,
                'recipes' => $recipes
            ]);
            break;

        // Get meals and daily nutrition totals
        case 'overview':
            if ($method !== 'GET') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $date = $_GET['date'] ?? date('Y-m-d');

            $overview = $controller->getDailyOverview(
                $userId,
                $date
            );

            sendResponse(200, [
                'success' => true,
                'data' => $overview
            ]);
            break;

        // Get nutrition history for a date range
        case 'history':
            if ($method !== 'GET') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $startDate = $_GET['start_date'] ?? '';
            $endDate = $_GET['end_date'] ?? '';

            if ($startDate === '' || $endDate === '') {
                sendResponse(400, [
                    'success' => false,
                    'message' => 'Start date and end date are required.'
                ]);
            }

            $history = $controller->getNutritionHistory(
                $userId,
                $startDate,
                $endDate
            );

            sendResponse(200, [
                'success' => true,
                'history' => $history
            ]);
            break;

        // Get the nutrition target active on a selected date
        case 'target':
            if ($method !== 'GET') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $date = $_GET['date'] ?? date('Y-m-d');

            $target = $controller->getCurrentTarget(
                $userId,
                $date
            );

            sendResponse(200, [
                'success' => true,
                'target' => $target
            ]);
            break;

        // Get the user's nutrition profile
        case 'profile':
            if ($method !== 'GET') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $profile = $controller->getUserProfile($userId);

            sendResponse(200, [
                'success' => true,
                'profile' => $profile
            ]);
            break;

        // Save profile and automatically generate nutrition goals
        case 'save_profile':
            if ($method !== 'POST') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $profile = [
                'age' => $input['age'] ?? null,
                'sex' => $input['sex'] ?? null,
                'height' => $input['height'] ?? null,
                'weight' => $input['weight'] ?? null,
                'activity_level' => $input['activity_level'] ?? null,
                'goal' => $input['goal'] ?? null
            ];

            $result = $controller->saveUserProfile(
                $userId,
                $profile,
                date('Y-m-d')
            );

            sendResponse(200, [
                'success' => true,
                'message' => 'Profile saved and nutrition goals generated successfully.',
                'data' => $result
            ]);
            break;

        // Save a custom nutrition target
        case 'save_target':
            if ($method !== 'POST') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $targets = [
                'calories' => $input['calories'] ?? null,
                'protein' => $input['protein'] ?? null,
                'carbs' => $input['carbs'] ?? null,
                'fat' => $input['fat'] ?? null
            ];

            $effectiveDate = $input['effective_date'] ?? null;

            $targetId = $controller->saveCustomTarget(
                $userId,
                $targets,
                $effectiveDate
            );

            sendResponse(201, [
                'success' => true,
                'message' => 'Nutrition target saved successfully.',
                'target_id' => $targetId
            ]);
            break;

        // Apply current nutrition goals to past history
        case 'apply_current_goals':
            if ($method !== 'POST') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $controller->applyCurrentGoalsToHistory($userId);

            sendResponse(200, [
                'success' => true,
                'message' => 'Current nutrition goals applied to your past history.'
            ]);
            break;

        // Add a meal
        case 'add_meal':
            if ($method !== 'POST') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $recipeId = (int) ($input['recipe_id'] ?? 0);
            $mealType = trim($input['meal_type'] ?? '');
            $date = $input['date'] ?? '';
            $servings = (float) ($input['servings'] ?? 0);

            $logId = $controller->addMeal(
                $userId,
                $recipeId,
                $mealType,
                $date,
                $servings
            );

            sendResponse(201, [
                'success' => true,
                'message' => 'Meal added successfully.',
                'log_id' => $logId
            ]);
            break;

        // Update an existing meal
        case 'update_meal':
            if ($method !== 'POST') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $logId = (int) ($input['log_id'] ?? 0);
            $recipeId = (int) ($input['recipe_id'] ?? 0);
            $mealType = trim($input['meal_type'] ?? '');
            $date = $input['date'] ?? '';
            $servings = (float) ($input['servings'] ?? 0);

            $updated = $controller->updateMeal(
                $logId,
                $userId,
                $recipeId,
                $mealType,
                $date,
                $servings
            );

            if (!$updated) {
                sendResponse(404, [
                    'success' => false,
                    'message' => 'Meal not found.'
                ]);
            }

            sendResponse(200, [
                'success' => true,
                'message' => 'Meal updated successfully.'
            ]);
            break;

        // Delete a meal
        case 'delete_meal':
            if ($method !== 'POST') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $logId = (int) ($input['log_id'] ?? 0);

            $deleted = $controller->deleteMeal(
                $logId,
                $userId
            );

            if (!$deleted) {
                sendResponse(404, [
                    'success' => false,
                    'message' => 'Meal not found.'
                ]);
            }

            sendResponse(200, [
                'success' => true,
                'message' => 'Meal deleted successfully.'
            ]);
            break;

        default:
            sendResponse(400, [
                'success' => false,
                'message' => 'Invalid action.'
            ]);
    }

} catch (InvalidArgumentException $e) {
    sendResponse(400, [
        'success' => false,
        'message' => $e->getMessage()
    ]);

} catch (Throwable $e) {
    error_log('Diet API error: ' . $e->getMessage());

    sendResponse(500, [
        'success' => false,
        'message' => 'An unexpected error occurred.'
    ]);
}
