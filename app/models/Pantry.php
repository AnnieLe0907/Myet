<?php

require_once __DIR__ . '/../database.php';

class Pantry
{
    private PDO $pdo;

    private const ALLOWED_UNITS = [
        'g',
        'kg',
        'ml',
        'l',
        'piece',
        'tbsp',
        'tsp'
    ];

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;
    }

    // Get all pantry items belonging to a specific user
    public function getAllByUser($userId)
    {
        $sql = "
        SELECT
            p.pantry_id,
            p.user_id,
            p.ingredient_id,
            i.name AS ingredient_name,

            CASE
                WHEN i.created_by = p.user_id THEN 'personal'
                ELSE 'default'
            END AS ingredient_type,

            p.quantity,
            p.unit,
            p.purchase_date,
            p.expiration_date,
            p.created_at

        FROM pantry p

        JOIN ingredients i
            ON p.ingredient_id = i.ingredient_id

        WHERE p.user_id = :user_id

        ORDER BY p.expiration_date ASC NULLS LAST, i.name ASC
    ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get default ingredients and personal ingredients available to the current user
    public function getAvailableIngredients($userId)
    {
        $sql = "
        SELECT
            ingredient_id,
            name,

            CASE
                WHEN created_by IS NULL THEN 'default'
                ELSE 'personal'
            END AS ingredient_type

        FROM ingredients

        WHERE created_by IS NULL
           OR created_by = :user_id

        ORDER BY name ASC
    ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Add a new pantry item
    public function add($userId, $data)
    {
        $sql = "
            INSERT INTO pantry (
                user_id,
                ingredient_id,
                quantity,
                unit,
                purchase_date,
                expiration_date
            )
            VALUES (
                :user_id,
                :ingredient_id,
                :quantity,
                :unit,
                :purchase_date,
                :expiration_date
            )
            RETURNING pantry_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $userId,
            'ingredient_id' => $data['ingredient_id'],
            'quantity' => $data['quantity'],
            'unit' => $data['unit'],
            'purchase_date' => $data['purchase_date'] ?: null,
            'expiration_date' => $data['expiration_date'] ?: null
        ]);

        return $stmt->fetchColumn();
    }

    // Update an existing pantry item
    public function update($pantryId, $userId, $data)
    {
        $sql = "
            UPDATE pantry
            SET
                ingredient_id = :ingredient_id,
                quantity = :quantity,
                unit = :unit,
                purchase_date = :purchase_date,
                expiration_date = :expiration_date
            WHERE pantry_id = :pantry_id
              AND user_id = :user_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'ingredient_id' => $data['ingredient_id'],
            'quantity' => $data['quantity'],
            'unit' => $data['unit'],
            'purchase_date' => $data['purchase_date'] ?: null,
            'expiration_date' => $data['expiration_date'] ?: null,
            'pantry_id' => $pantryId,
            'user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    // Delete a pantry item belonging to a specific user
    public function delete($pantryId, $userId)
    {
        $sql = "
            DELETE FROM pantry
            WHERE pantry_id = :pantry_id
              AND user_id = :user_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'pantry_id' => $pantryId,
            'user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }
}
