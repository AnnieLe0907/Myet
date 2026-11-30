<?php
/**
 * Handle creating, updating, deleting, and retrieving meal logs
 * Store nutrition snapshots to preserve historical meal datas
 */

class MealLog
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Get all meal logs for a user on a specific date.
     */
    public function getByDate(int $userId, string $date): array
    {
        $this->validateDate($date);

        $sql = "
            SELECT
                ml.log_id,
                ml.user_id,
                ml.recipe_id,
                COALESCE(r.name, 'Deleted Recipe') AS recipe_name,
                ml.meal_type,
                ml.log_date,
                ml.servings,
                ml.calories_consumed,
                ml.protein_consumed,
                ml.carbs_consumed,
                ml.fat_consumed,
                ml.created_at
            FROM meal_logs ml
            LEFT JOIN recipes r ON ml.recipe_id = r.recipe_id
            WHERE ml.user_id = :user_id
              AND ml.log_date = :log_date
            ORDER BY
                CASE ml.meal_type
                    WHEN 'Breakfast' THEN 1
                    WHEN 'Lunch' THEN 2
                    WHEN 'Dinner' THEN 3
                    WHEN 'Snack' THEN 4
                    ELSE 5
                END,
                ml.created_at ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':log_date' => $date
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get the earliest meal log date for a user
     */
    public function getFirstLogDate(int $userId): ?string
    {
        $sql = "
        SELECT MIN(log_date)
        FROM meal_logs
        WHERE user_id = :user_id
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);

        $date = $stmt->fetchColumn();

        return $date !== false && $date !== null
            ? $date
            : null;
    }

    /**
     * Get daily nutrition history for a user within a date range
     * Include dates without meal logs with zero nutrition values
     */
    public function getHistory(
        int $userId,
        string $startDate,
        string $endDate
    ): array {
        $this->validateDate($startDate);
        $this->validateDate($endDate);

        if ($startDate > $endDate) {
            throw new InvalidArgumentException(
                'Start date cannot be after end date.'
            );
        }

        $sql = "
        SELECT
            dates.log_date,
            COUNT(ml.log_id) AS meal_count,
            COALESCE(SUM(ml.calories_consumed), 0) AS total_calories,
            COALESCE(SUM(ml.protein_consumed), 0) AS total_protein,
            COALESCE(SUM(ml.carbs_consumed), 0) AS total_carbs,
            COALESCE(SUM(ml.fat_consumed), 0) AS total_fat
        FROM generate_series(
            CAST(:start_date AS DATE),
            CAST(:end_date AS DATE),
            INTERVAL '1 day'
        ) AS dates(log_date)
        LEFT JOIN meal_logs ml
            ON ml.log_date = dates.log_date
            AND ml.user_id = :user_id
        GROUP BY dates.log_date
        ORDER BY dates.log_date ASC
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':start_date' => $startDate,
            ':end_date' => $endDate
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Add a meal log with nutrition snapshots
     */
    public function addMeal(
        int $userId,
        ?int $recipeId,
        string $mealType,
        string $logDate,
        float $servings,
        array $nutrition
    ): int {
        $this->validateMeal(
            $userId,
            $mealType,
            $logDate,
            $servings,
            $nutrition
        );

        $sql = "
            INSERT INTO meal_logs (
                user_id,
                recipe_id,
                meal_type,
                log_date,
                servings,
                calories_consumed,
                protein_consumed,
                carbs_consumed,
                fat_consumed
            )
            VALUES (
                :user_id,
                :recipe_id,
                :meal_type,
                :log_date,
                :servings,
                :calories,
                :protein,
                :carbs,
                :fat
            )
            RETURNING log_id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':recipe_id' => $recipeId,
            ':meal_type' => $mealType,
            ':log_date' => $logDate,
            ':servings' => $servings,
            ':calories' => $nutrition['calories'],
            ':protein' => $nutrition['protein'],
            ':carbs' => $nutrition['carbs'],
            ':fat' => $nutrition['fat']
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Update an existing meal log belonging to the user
     */
    public function updateMeal(
        int $logId,
        int $userId,
        ?int $recipeId,
        string $mealType,
        string $logDate,
        float $servings,
        array $nutrition
    ): bool {
        $this->validateMeal(
            $userId,
            $mealType,
            $logDate,
            $servings,
            $nutrition
        );

        $sql = "
    UPDATE meal_logs
    SET
        recipe_id = :recipe_id,
        meal_type = :meal_type,
        log_date = :log_date,
        servings = :servings,
        calories_consumed = :calories,
        protein_consumed = :protein,
        carbs_consumed = :carbs,
        fat_consumed = :fat
    WHERE log_id = :log_id
      AND user_id = :user_id
    RETURNING log_id
";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':recipe_id' => $recipeId,
            ':meal_type' => $mealType,
            ':log_date' => $logDate,
            ':servings' => $servings,
            ':calories' => $nutrition['calories'],
            ':protein' => $nutrition['protein'],
            ':carbs' => $nutrition['carbs'],
            ':fat' => $nutrition['fat'],
            ':log_id' => $logId,
            ':user_id' => $userId
        ]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Delete a meal log belonging to the user.
     */
    public function deleteMeal(int $logId, int $userId): bool
    {
        $sql = "
            DELETE FROM meal_logs
            WHERE log_id = :log_id
              AND user_id = :user_id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':log_id' => $logId,
            ':user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Validate meal data before inserting or updating
     */
    private function validateMeal(
        int $userId,
        string $mealType,
        string $logDate,
        float $servings,
        array $nutrition
    ): void {
        if ($userId <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        if (trim($mealType) === '') {
            throw new InvalidArgumentException('Meal type is required.');
        }

        $this->validateDate($logDate);

        if ($servings <= 0) {
            throw new InvalidArgumentException(
                'Servings must be greater than zero.'
            );
        }

        $requiredFields = [
            'calories',
            'protein',
            'carbs',
            'fat'
        ];

        foreach ($requiredFields as $field) {
            if (
                !isset($nutrition[$field]) ||
                !is_numeric($nutrition[$field]) ||
                $nutrition[$field] < 0
            ) {
                throw new InvalidArgumentException(
                    "Invalid nutrition value: {$field}."
                );
            }
        }
    }

    /**
     * Validate a date in YYYY-MM-DD format
     */
    private function validateDate(string $date): void
    {
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            !$parsedDate ||
            $parsedDate->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException('Invalid date.');
        }
    }
}
