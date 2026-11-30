<?php
/**
 * Calculate BMR, TDEE, and daily nutrition targets
 * Use the Mifflin-St Jeor equation and estimated macro ratios
 */

class NutritionCalculator
{
    // Activity multipliers used to calculate TDEE
    private const ACTIVITY_FACTORS = [
        'sedentary' => 1.2,
        'lightly_active' => 1.375,
        'moderately_active' => 1.55,
        'very_active' => 1.725,
        'extra_active' => 1.9
    ];

    /**
     * Calculate Basal Metabolic Rate using Mifflin-St Jeor
     */
    public static function calculateBMR(
        int $age,
        string $sex,
        float $weightKg,
        float $heightCm
    ): float {
        if ($age <= 0 || $weightKg <= 0 || $heightCm <= 0) {
            throw new InvalidArgumentException(
                'Age, weight, and height must be greater than zero.'
            );
        }

        if (!in_array($sex, ['female', 'male'], true)) {
            throw new InvalidArgumentException('Invalid sex value.');
        }

        $bmr = (10 * $weightKg) + (6.25 * $heightCm) - (5 * $age);

        if ($sex === 'female') {
            $bmr -= 161;
        } else {
            $bmr += 5;
        }

        return round($bmr, 2);
    }

    /**
     * Calculate Total Daily Energy Expenditure
     */
    public static function calculateTDEE(
        float $bmr,
        string $activityLevel
    ): float {
        if ($bmr <= 0) {
            throw new InvalidArgumentException('BMR must be greater than zero.');
        }

        if (!isset(self::ACTIVITY_FACTORS[$activityLevel])) {
            throw new InvalidArgumentException('Invalid activity level.');
        }

        return round(
            $bmr * self::ACTIVITY_FACTORS[$activityLevel],
            2
        );
    }

    /**
     * Calculate estimated daily calorie and macronutrient targets
     */
    public static function calculateTargets(
        float $tdee,
        string $goal
    ): array {
        if ($tdee <= 0) {
            throw new InvalidArgumentException('TDEE must be greater than zero.');
        }

        $adjustments = [
            'maintain' => 0,
            'lose' => -500,
            'gain' => 300
        ];

        if (!array_key_exists($goal, $adjustments)) {
            throw new InvalidArgumentException('Invalid goal value.');
        }

        $calories = round($tdee + $adjustments[$goal]);

        // Default macronutrient distribution
        $protein = round(($calories * 0.25) / 4);
        $carbs = round(($calories * 0.45) / 4);
        $fat = round(($calories * 0.30) / 9);

        return [
            'calories' => $calories,
            'protein' => $protein,
            'carbs' => $carbs,
            'fat' => $fat
        ];
    }

    /**
     * Calculate all nutrition estimates from a user's profile
     */
    public static function calculateDailyTargets(
        int $age,
        string $sex,
        float $weightKg,
        float $heightCm,
        string $activityLevel,
        string $goal
    ): array {
        $bmr = self::calculateBMR(
            $age,
            $sex,
            $weightKg,
            $heightCm
        );

        $tdee = self::calculateTDEE($bmr, $activityLevel);

        $targets = self::calculateTargets($tdee, $goal);

        return [
            'bmr' => $bmr,
            'tdee' => $tdee,
            'goal' => $goal,
            'targets' => $targets
        ];
    }
}
