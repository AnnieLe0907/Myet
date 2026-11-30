<?php
/** 
 * Connect PantryService.php and Pantry.php -> coordinate add/ View/ Edit/ Delete in Pantry
*/

require_once __DIR__ . '/../models/Pantry.php';
require_once __DIR__ . '/../services/PantryService.php';

class PantryController
{
    private Pantry $pantryModel;
    private PantryService $pantryService;
    private ?int $userId;

    public function __construct()
    {
        // Start session if it has not been started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->pantryModel = new Pantry();
        $this->pantryService = new PantryService();

        // Get the logged-in user's ID from the session
        $this->userId = isset($_SESSION['user_id'])
            ? (int) $_SESSION['user_id']
            : null;
    }

    /** 
     * Check whether the user is logged in
     */
    private function isAuthenticated()
    {
        return $this->userId !== null && $this->userId > 0;
    }

    /** 
     * Get all pantry items belonging to the logged-in user
    */
    public function getPantry()
    {
        if (!$this->isAuthenticated()) {
            return [
                'success' => false,
                'message' => 'Please log in to access your pantry.'
            ];
        }

        try {
            $items = $this->pantryModel->getAllByUser($this->userId);

            // Add expiration status to each pantry item
            foreach ($items as &$item) {
                $item['expiration_status'] =
                    $this->pantryService->getExpirationStatus(
                        $item['expiration_date']
                    );
            }

            unset($item);

            return [
                'success' => true,
                'pantry' => $items
            ];

        } catch (Throwable $e) {
            error_log('Get pantry error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to load your pantry.'
            ];
        }
    }

    /**
     * Get available ingredients for the Add Pantry form
    */ 
    public function getAvailableIngredients()
    {
        if (!$this->isAuthenticated()) {
            return [
                'success' => false,
                'message' => 'Please log in to access ingredients.'
            ];
        }

        try {
            $ingredients = $this->pantryModel->getAvailableIngredients(
                $this->userId
            );
            return [
                'success' => true,
                'ingredients' => $ingredients
            ];

        } catch (Throwable $e) {
            error_log('Get ingredients error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to load ingredients.'
            ];
        }
    }

    /** 
     * Add a new item to the user's pantry
    */ 
    public function addPantryItem($data)
    {
        if (!$this->isAuthenticated()) {
            return [
                'success' => false,
                'message' => 'Please log in to manage your pantry.'
            ];
        }

        // Validate input data
        $errors = $this->pantryService->validatePantryData($data);

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => $errors[0],
                'errors' => $errors
            ];
        }

        try {
            $cleanData = $this->pantryService->preparePantryData($data);

            $pantryId = $this->pantryModel->add(
                $this->userId,
                $cleanData
            );

            return [
                'success' => true,
                'message' => 'Ingredient added to your pantry successfully.',
                'pantry_id' => $pantryId
            ];

        } catch (Throwable $e) {
            error_log('Add pantry item error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to add this ingredient. Please try again.'
            ];
        }
    }

    /**
     *  Update an existing pantry item
    */ 
    public function updatePantryItem($pantryId, $data)
    {
        if (!$this->isAuthenticated()) {
            return [
                'success' => false,
                'message' => 'Please log in to manage your pantry.'
            ];
        }

        // Validate pantry ID
        if (
            filter_var($pantryId, FILTER_VALIDATE_INT) === false ||
            (int) $pantryId <= 0
        ) {
            return [
                'success' => false,
                'message' => 'Invalid pantry item ID.'
            ];
        }

        // Validate input data
        $errors = $this->pantryService->validatePantryData($data);

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => $errors[0],
                'errors' => $errors
            ];
        }

        try {
            $cleanData = $this->pantryService->preparePantryData($data);

            $updated = $this->pantryModel->update(
                (int) $pantryId,
                $this->userId,
                $cleanData
            );

            if (!$updated) {
                return [
                    'success' => false,
                    'message' => 'Pantry item not found or could not be updated.'
                ];
            }

            return [
                'success' => true,
                'message' => 'Pantry item updated successfully.'
            ];

        } catch (Throwable $e) {
            error_log('Update pantry item error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to update this pantry item.'
            ];
        }
    }

    /** 
     * Delete an existing pantry item
    */ 
    public function deletePantryItem($pantryId)
    {
        if (!$this->isAuthenticated()) {
            return [
                'success' => false,
                'message' => 'Please log in to manage your pantry.'
            ];
        }

        // Validate pantry ID
        if (
            filter_var($pantryId, FILTER_VALIDATE_INT) === false ||
            (int) $pantryId <= 0
        ) {
            return [
                'success' => false,
                'message' => 'Invalid pantry item ID.'
            ];
        }

        try {
            $deleted = $this->pantryModel->delete(
                (int) $pantryId,
                $this->userId
            );

            if (!$deleted) {
                return [
                    'success' => false,
                    'message' => 'Pantry item not found or could not be deleted.'
                ];
            }

            return [
                'success' => true,
                'message' => 'Pantry item deleted successfully.'
            ];

        } catch (Throwable $e) {
            error_log('Delete pantry item error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to delete this pantry item.'
            ];
        }
    }



    public function getPantryAlerts()
    {
        // Get all pantry items for the logged-in user
        $result = $this->getPantry();

        if (!$result['success']) {
            return $result;
        }

        // Keep only expired and expiring soon ingredients
        $alerts = array_filter(
            $result['pantry'],
            function ($item) {
                return in_array(
                    $item['expiration_status'],
                    ['EXPIRED', 'EXPIRING SOON'],
                    true
                );
            }
        );

        return [
            'success' => true,
            'alerts' => array_values($alerts)
        ];
    }


}
