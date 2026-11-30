<?php
/**
 * API endpoint for My Recipes ingredients
 * Retrieve available ingredients and create personal ingredients
 */

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../app/database.php';
require_once __DIR__ . '/../../app/controllers/RecipeController.php';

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

// Require authentication
if (!isset($_SESSION['user_id'])) {
    sendResponse(401, [
        'success' => false,
        'message' => 'Please log in to access My Recipes.'
    ]);
}

$userId = (int) $_SESSION['user_id'];

try {
    $controller = new RecipeController($pdo);

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    // Read JSON request data for POST requests
    $input = [];

    if ($method === 'POST') {
        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true);

        if (!is_array($input)) {
            $input = $_POST;
        }

        $action = $input['action'] ?? $action;
    }

    switch ($action) {

        // Get available ingredients
        case 'list':
            if ($method !== 'GET') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $ingredients = $controller->getAvailableIngredients(
                $userId
            );

            sendResponse(200, [
                'success' => true,
                'ingredients' => $ingredients
            ]);
            break;

        // Create a personal ingredient
        case 'create':
            if ($method !== 'POST') {
                sendResponse(405, [
                    'success' => false,
                    'message' => 'Method not allowed.'
                ]);
            }

            $ingredient = $controller->createIngredient(
                $userId,
                $input
            );

            sendResponse(201, [
                'success' => true,
                'message' => 'Ingredient created successfully.',
                'ingredient' => $ingredient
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
    error_log('Ingredients API database error: ' . $e->getMessage());

    // Handle duplicate personal ingredient names
    if ($e->getCode() === '23505') {
        sendResponse(409, [
            'success' => false,
            'message' => 'You already have an ingredient with this name.'
        ]);
    }

    sendResponse(500, [
        'success' => false,
        'message' => 'Unable to process the ingredient request.'
    ]);

} catch (Throwable $e) {
    error_log('Ingredients API error: ' . $e->getMessage());

    sendResponse(500, [
        'success' => false,
        'message' => 'An unexpected error occurred.'
    ]);
}
