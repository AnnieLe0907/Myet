<?php
// Receive request from js and return JSON

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../app/controllers/PantryController.php';

// Return a JSON response
function sendResponse($result, $statusCode = 200)
{
    http_response_code($statusCode);
    echo json_encode($result);
    exit;
}

try {
    $controller = new PantryController();

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    // Read JSON request body for POST, PUT, DELETE
    $data = [];

    if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
        $rawInput = file_get_contents('php://input');

        if (!empty($rawInput)) {
            $data = json_decode($rawInput, true);

            if (!is_array($data)) {
                sendResponse([
                    'success' => false,
                    'message' => 'Invalid request data.'
                ], 400);
            }
        }
    }

    switch ($method) {

        // GET: Retrieve pantry items or available ingredients
        case 'GET':

            if ($action === 'ingredients') {
                $result = $controller->getAvailableIngredients();

            } elseif ($action === 'alerts') {
                $result = $controller->getPantryAlerts();

            } else {
                $result = $controller->getPantry();
            }

            break;

        // POST: Add a pantry item
        case 'POST':

            $result = $controller->addPantryItem($data);

            break;

        // PUT: Update a pantry item
        case 'PUT':

            $pantryId = $data['pantry_id'] ?? null;

            $result = $controller->updatePantryItem(
                $pantryId,
                $data
            );

            break;

        // DELETE: Remove a pantry item
        case 'DELETE':

            $pantryId = $data['pantry_id'] ?? null;

            $result = $controller->deletePantryItem($pantryId);

            break;

        default:

            sendResponse([
                'success' => false,
                'message' => 'Unsupported HTTP method.'
            ], 405);
    }

    // Determine HTTP status code
    if (!$result['success']) {
        $message = $result['message'] ?? '';

        if (str_contains($message, 'log in')) {
            sendResponse($result, 401);
        }

        if (
            str_contains($message, 'not found') ||
            str_contains($message, 'could not be updated') ||
            str_contains($message, 'could not be deleted')
        ) {
            sendResponse($result, 404);
        }

        sendResponse($result, 400);
    }

    sendResponse($result);

} catch (Throwable $e) {

    error_log('Pantry API error: ' . $e->getMessage());

    sendResponse([
        'success' => false,
        'message' => 'An unexpected error occurred.'
    ], 500);
}
