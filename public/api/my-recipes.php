<?php
/**
 * API endpoint for My Recipes CRUD operations
 */

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../app/database.php';
require_once __DIR__ . '/../../app/controllers/RecipeController.php';


/**
 * Send a JSON response and stop execution
 */
function sendResponse(int $statusCode, array $data): void
{
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}


// Require authentication
if (!isset($_SESSION['user_id'])) {
    sendResponse(401, [
        'success' => false,
        'message' => 'Please log in to access your recipes.'
    ]);
}

$userId = (int) $_SESSION['user_id'];

try {
    $controller = new RecipeController($pdo);

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    // Read JSON data for POST, PUT and PATCH requests
    $input = [];

    if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true);

        if (!is_array($input)) {
            $input = $_POST;
        }

        $action = $input['action'] ?? $action;
    }

    switch ($action) {

        // Get all recipes created by the current user
        case 'list':
            if ($method !== 'GET') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $recipes = $controller->getMyRecipes($userId);

            sendResponse(200, [
                'success' => true,
                'recipes' => $recipes
            ]);
            break;


        // Get one recipe
        case 'get':
            if ($method !== 'GET') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $recipeId = (int) ($_GET['id'] ?? 0);

            $recipe = $controller->getMyRecipe(
                $recipeId,
                $userId
            );

            if ($recipe === null) {
                sendResponse(404, [
                    'success' => false,
                    'message' => 'Recipe not found.'
                ]);
            }

            sendResponse(200, [
                'success' => true,
                'recipe' => $recipe
            ]);
            break;


        // Create a recipe
        case 'create':
            if ($method !== 'POST') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $recipeId = $controller->createRecipe(
                $userId,
                $input
            );

            sendResponse(201, [
                'success' => true,
                'message' => 'Recipe created successfully.',
                'recipe_id' => $recipeId
            ]);
            break;


        // Update a recipe
        case 'update':
            if ($method !== 'PUT') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $recipeId = (int) ($input['recipe_id'] ?? 0);

            $updated = $controller->updateRecipe(
                $recipeId,
                $userId,
                $input
            );

            if (!$updated) {
                sendResponse(404, [
                    'success' => false,
                    'message' => 'Recipe not found.'
                ]);
            }

            sendResponse(200, [
                'success' => true,
                'message' => 'Recipe updated successfully.'
            ]);
            break;


        // Delete a recipe
        case 'delete':
            if ($method !== 'DELETE') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $recipeId = (int) ($_GET['id'] ?? 0);

            $deleted = $controller->deleteRecipe(
                $recipeId,
                $userId
            );

            if (!$deleted) {
                sendResponse(404, [
                    'success' => false,
                    'message' => 'Recipe not found.'
                ]);
            }

            sendResponse(200, [
                'success' => true,
                'message' => 'Recipe deleted successfully.'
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

} catch (PDOException $e) {
    error_log('My Recipes API database error: ' . $e->getMessage());

    if ($e->getCode() === '23505') {
        sendResponse(409, [
            'success' => false,
            'message' => 'A recipe with this name already exists.'
        ]);
    }

    sendResponse(500, [
        'success' => false,
        'message' => 'Unable to process your recipe request.'
    ]);

} catch (Throwable $e) {
    error_log('My Recipes API error: ' . $e->getMessage());

    sendResponse(500, [
        'success' => false,
        'message' => 'An unexpected error occurred.'
    ]);
}
