<?php
/**
 * Handle creating and retrieving users' nutrition targets
 * Support both calculated targets and user-customized targets
 */

class NutritionTarget
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Get the nutrition target active on a specific date
     */
    public function getCurrentTarget(
        int $userId,
        ?string $date = null
    ): ?array {
        $date = $date ?? date('Y-m-d');

        $sql = "
            SELECT
                target_id,
                user_id,
                calories,
                protein,
                carbs,
                fat,
                effective_date,
                target_type,
                end_date
            FROM nutrition_targets
            WHERE user_id = :user_id
              AND effective_date <= :target_date
              AND (end_date IS NULL OR end_date >= :target_date)
            ORDER BY effective_date DESC
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':target_date' => $date
        ]);

        $target = $stmt->fetch(PDO::FETCH_ASSOC);

        return $target ?: null;
    }

    /**
     * Get a user's nutrition target history
     */
    public function getHistory(int $userId): array
    {
        $sql = "
            SELECT
                target_id,
                calories,
                protein,
                carbs,
                fat,
                effective_date,
                target_type,
                end_date
            FROM nutrition_targets
            WHERE user_id = :user_id
            ORDER BY effective_date DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create or update a nutrition target
     * A new target ends the previous target's effective period
     */
    public function saveTarget(
        int $userId,
        float $calories,
        float $protein,
        float $carbs,
        float $fat,
        string $targetType,
        ?string $effectiveDate = null
    ): int {
        if ($userId <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        if (
            $calories <= 0 ||
            $protein <= 0 ||
            $carbs <= 0 ||
            $fat <= 0
        ) {
            throw new InvalidArgumentException(
                'All nutrition targets must be greater than zero.'
            );
        }

        if (!in_array($targetType, ['calculated', 'custom'], true)) {
            throw new InvalidArgumentException('Invalid target type.');
        }

        $effectiveDate = $effectiveDate ?? date('Y-m-d');

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $effectiveDate);

        if (!$date || $date->format('Y-m-d') !== $effectiveDate) {
            throw new InvalidArgumentException('Invalid effective date.');
        }

        $previousEndDate = $date->modify('-1 day')->format('Y-m-d');

        try {
            $this->db->beginTransaction();

            // Close older targets when the new target takes effect
            $updateSql = "
                UPDATE nutrition_targets
                SET end_date = :end_date
                WHERE user_id = :user_id
                  AND effective_date < :effective_date
                  AND (end_date IS NULL OR end_date >= :effective_date)
            ";

            $updateStmt = $this->db->prepare($updateSql);
            $updateStmt->execute([
                ':end_date' => $previousEndDate,
                ':user_id' => $userId,
                ':effective_date' => $effectiveDate
            ]);

            // Insert a new target or update one with the same effective date
            $insertSql = "
                INSERT INTO nutrition_targets (
                    user_id,
                    calories,
                    protein,
                    carbs,
                    fat,
                    effective_date,
                    target_type,
                    end_date
                )
                VALUES (
                    :user_id,
                    :calories,
                    :protein,
                    :carbs,
                    :fat,
                    :effective_date,
                    :target_type,
                    NULL
                )
                ON CONFLICT (user_id, effective_date)
                DO UPDATE SET
                    calories = EXCLUDED.calories,
                    protein = EXCLUDED.protein,
                    carbs = EXCLUDED.carbs,
                    fat = EXCLUDED.fat,
                    target_type = EXCLUDED.target_type,
                    end_date = NULL
                RETURNING target_id
            ";

            $insertStmt = $this->db->prepare($insertSql);
            $insertStmt->execute([
                ':user_id' => $userId,
                ':calories' => $calories,
                ':protein' => $protein,
                ':carbs' => $carbs,
                ':fat' => $fat,
                ':effective_date' => $effectiveDate,
                ':target_type' => $targetType
            ]);

            $targetId = (int) $insertStmt->fetchColumn();

            $this->db->commit();

            return $targetId;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Apply the current nutrition target to all past history
     */
    public function applyCurrentTargetToHistory(
        int $userId,
        array $currentTarget,
        string $firstLogDate,
        string $today
    ): void {
        if ($firstLogDate >= $today) {
            return;
        }

        $this->db->beginTransaction();

        try {
            // Update all existing targets before today
            $updateSql = "
            UPDATE nutrition_targets
            SET
                calories = :calories,
                protein = :protein,
                carbs = :carbs,
                fat = :fat,
                target_type = :target_type
            WHERE user_id = :user_id
              AND effective_date < :today
        ";

            $updateStmt = $this->db->prepare($updateSql);

            $updateStmt->execute([
                ':calories' => $currentTarget['calories'],
                ':protein' => $currentTarget['protein'],
                ':carbs' => $currentTarget['carbs'],
                ':fat' => $currentTarget['fat'],
                ':target_type' => $currentTarget['target_type'],
                ':user_id' => $userId,
                ':today' => $today
            ]);

            // Find the earliest existing target
            $firstTargetSql = "
            SELECT MIN(effective_date)
            FROM nutrition_targets
            WHERE user_id = :user_id
        ";

            $firstTargetStmt = $this->db->prepare($firstTargetSql);
            $firstTargetStmt->execute([':user_id' => $userId]);

            $firstTargetDate = $firstTargetStmt->fetchColumn();

            // Create a target for the missing historical period
            if (
                $firstTargetDate !== false &&
                $firstTargetDate !== null &&
                $firstLogDate < $firstTargetDate
            ) {
                $endDate = (new DateTimeImmutable($firstTargetDate))
                    ->modify('-1 day')
                    ->format('Y-m-d');

                $insertSql = "
                INSERT INTO nutrition_targets (
                    user_id,
                    calories,
                    protein,
                    carbs,
                    fat,
                    effective_date,
                    target_type,
                    end_date
                )
                VALUES (
                    :user_id,
                    :calories,
                    :protein,
                    :carbs,
                    :fat,
                    :effective_date,
                    :target_type,
                    :end_date
                )
            ";

                $insertStmt = $this->db->prepare($insertSql);

                $insertStmt->execute([
                    ':user_id' => $userId,
                    ':calories' => $currentTarget['calories'],
                    ':protein' => $currentTarget['protein'],
                    ':carbs' => $currentTarget['carbs'],
                    ':fat' => $currentTarget['fat'],
                    ':effective_date' => $firstLogDate,
                    ':target_type' => $currentTarget['target_type'],
                    ':end_date' => $endDate
                ]);
            }

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
