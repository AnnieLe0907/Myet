<?php
// Check data before add/ edit, check expiration status, normalize pantry data before passing it to the Model

class PantryService
{
    private const ALLOWED_UNITS = [
        'g', 'kg', 'ml', 'l', 'piece', 'tbsp', 'tsp'
    ];

    /** 
     * Validate pantry data before adding or updating
    */ 
    public function validatePantryData($data)
    {
        $errors = [];

        // Validate ingredient ID
        if (
            !isset($data['ingredient_id']) ||
            filter_var($data['ingredient_id'], FILTER_VALIDATE_INT) === false ||
            (int)$data['ingredient_id'] <= 0
        ) {
            $errors[] = 'Please select a valid ingredient.';
        }

        // Validate quantity
        if (
            !isset($data['quantity']) ||
            !is_numeric($data['quantity']) ||
            (float)$data['quantity'] <= 0
        ) {
            $errors[] = 'Quantity must be greater than zero.';
        }

        // Validate unit
        if (
            !isset($data['unit']) ||
            !in_array($data['unit'], self::ALLOWED_UNITS, true)
        ) {
            $errors[] = 'Please select a valid unit.';
        }

        // Normalize empty dates to null
        $purchaseDate = $data['purchase_date'] ?? null;
        $expirationDate = $data['expiration_date'] ?? null;

        $purchaseDate = ($purchaseDate === '') ? null : $purchaseDate;
        $expirationDate = ($expirationDate === '') ? null : $expirationDate;

        // At least one date must be provided
        if ($purchaseDate === null && $expirationDate === null) {
            $errors[] = 'Please provide at least a purchase date or expiration date.';
        }

        // Validate date format
        if ($purchaseDate !== null && !$this->isValidDate($purchaseDate)) {
            $errors[] = 'Please enter a valid purchase date.';
        }

        if ($expirationDate !== null && !$this->isValidDate($expirationDate)) {
            $errors[] = 'Please enter a valid expiration date.';
        }

        // Validate date order
        if (
            $purchaseDate !== null &&
            $expirationDate !== null &&
            $this->isValidDate($purchaseDate) &&
            $this->isValidDate($expirationDate) &&
            $expirationDate < $purchaseDate
        ) {
            $errors[] = 'Expiration date cannot be earlier than purchase date.';
        }

        return $errors;
    }

    /** 
     * Check whether a date is a valid YYYY-MM-DD date
    */ 
    private function isValidDate($date)
    {
        if (!is_string($date)) {
            return false;
        }

        $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);

        return $parsedDate !== false &&
               $parsedDate->format('Y-m-d') === $date;
    }

    /** 
     * Normalize pantry data before passing it to the Model
    */ 
    public function preparePantryData($data)
    {
        return [
            'ingredient_id' => (int)$data['ingredient_id'],
            'quantity' => (float)$data['quantity'],
            'unit' => $data['unit'],
            'purchase_date' => !empty($data['purchase_date'])
                ? $data['purchase_date']
                : null,
            'expiration_date' => !empty($data['expiration_date'])
                ? $data['expiration_date']
                : null
        ];
    }

    /** 
     * Determine expiration status
    */ 
    public function getExpirationStatus($expirationDate)
    {
        if (empty($expirationDate)) {
            return 'NO EXPIRATION DATE';
        }

        $today = new DateTimeImmutable('today');
        $expiration = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $expirationDate
        );

        if (!$expiration || $expiration->format('Y-m-d') !== $expirationDate) {
            return 'UNKNOWN';
        }

        if ($expiration < $today) {
            return 'EXPIRED';
        }

        $daysRemaining = (int)$today->diff($expiration)->format('%a');

        if ($daysRemaining <= 3) {
            return 'EXPIRING SOON';
        }

        return 'FRESH';
    }
}
