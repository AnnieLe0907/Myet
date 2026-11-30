-- Schema 
-- 1. USERS
CREATE TABLE
    IF NOT EXISTS users (
        user_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        backup_email VARCHAR(255),
        backup_email_verified BOOLEAN NOT NULL DEFAULT FALSE,
        password_hash VARCHAR(255) NOT NULL, -- Temporarily used to verfied password reset availabilty
        age INTEGER,
        sex VARCHAR(10),
        height NUMERIC(5, 2), -- centimeters
        weight NUMERIC(5, 2), -- kilograms
        activity_level VARCHAR(30),
        goal VARCHAR(20),
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT chk_users_age CHECK (
            age IS NULL
            OR age > 0
        ),
        CONSTRAINT chk_users_sex CHECK (
            sex IS NULL
            OR sex IN ('female', 'male')
        ),
        CONSTRAINT chk_users_height CHECK (
            height IS NULL
            OR height > 0
        ),
        CONSTRAINT chk_users_weight CHECK (
            weight IS NULL
            OR weight > 0
        ),
        CONSTRAINT chk_users_activity CHECK (
            activity_level IS NULL
            OR activity_level IN (
                'sedentary',
                'lightly_active',
                'moderately_active',
                'very_active',
                'extra_active'
            )
        ),
        CONSTRAINT chk_users_goal CHECK (
            goal IS NULL
            OR goal IN ('maintain', 'lose', 'gain')
        )
    );

-- Email addresses should be unique regardless of letter case
CREATE UNIQUE INDEX IF NOT EXISTS idx_users_email_unique ON users (LOWER(email));

-- 2. INGREDIENTS
-- 2. INGREDIENTS
CREATE TABLE
    IF NOT EXISTS ingredients (
        ingredient_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
        -- NULL = default ingredient
        -- Non-NULL = personal ingredient created by a user
        created_by BIGINT REFERENCES users (user_id) ON DELETE CASCADE,
        name VARCHAR(100) NOT NULL,
        -- Nutritional values per 100 grams
        calories_per_100g NUMERIC(8, 2) NOT NULL DEFAULT 0,
        protein_per_100g NUMERIC(8, 2) NOT NULL DEFAULT 0,
        carbs_per_100g NUMERIC(8, 2) NOT NULL DEFAULT 0,
        fat_per_100g NUMERIC(8, 2) NOT NULL DEFAULT 0,
        CONSTRAINT chk_ingredients_nutrition CHECK (
            calories_per_100g >= 0
            AND protein_per_100g >= 0
            AND carbs_per_100g >= 0
            AND fat_per_100g >= 0
        )
    );

-- Prevent duplicate default ingredient names
CREATE UNIQUE INDEX IF NOT EXISTS idx_default_ingredient_name ON ingredients (LOWER(name))
WHERE
    created_by IS NULL;

-- Prevent duplicate ingredient names for the same user
CREATE UNIQUE INDEX IF NOT EXISTS idx_user_ingredient_name ON ingredients (created_by, LOWER(name))
WHERE
    created_by IS NOT NULL;

-- 3. RECIPES
CREATE TABLE
    IF NOT EXISTS recipes (
        recipe_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
        -- NULL means a public/seed recipe
        -- A non-NULL value means a recipe created by a user
        user_id BIGINT REFERENCES users (user_id) ON DELETE CASCADE,
        name VARCHAR(250) NOT NULL,
        description TEXT,
        cooking_time INTEGER NOT NULL DEFAULT 0, -- minutes
        instructions TEXT NOT NULL,
        number_of_servings NUMERIC(5, 2) NOT NULL DEFAULT 1,
        image_url VARCHAR(500),
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT chk_recipes_cooking_time CHECK (cooking_time >= 0),
        CONSTRAINT chk_recipes_servings CHECK (number_of_servings > 0)
    );

-- Prevent duplicate names among public recipes
CREATE UNIQUE INDEX IF NOT EXISTS idx_public_recipe_name ON recipes (LOWER(name))
WHERE
    user_id IS NULL;

-- Prevent one user from creating duplicate recipe names
CREATE UNIQUE INDEX IF NOT EXISTS idx_user_recipe_name ON recipes (user_id, LOWER(name))
WHERE
    user_id IS NOT NULL;

-- 4. RECIPE_INGREDIENTS
-- Junction table: a recipe can contain many ingredients, and an ingredient can belong to many recipes
CREATE TABLE
    IF NOT EXISTS recipe_ingredients (
        recipe_id BIGINT NOT NULL REFERENCES recipes (recipe_id) ON DELETE CASCADE,
        ingredient_id BIGINT NOT NULL REFERENCES ingredients (ingredient_id) ON DELETE RESTRICT,
        quantity NUMERIC(10, 2) NOT NULL,
        unit VARCHAR(20) NOT NULL DEFAULT 'g',
        PRIMARY KEY (recipe_id, ingredient_id),
        CONSTRAINT chk_recipe_ingredient_quantity CHECK (quantity > 0),
        CONSTRAINT chk_recipe_ingredient_unit CHECK (
            unit IN ('g', 'kg', 'ml', 'l', 'piece', 'tbsp', 'tsp')
        )
    );

-- 5. PANTRY
CREATE TABLE
    IF NOT EXISTS pantry (
        pantry_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
        user_id BIGINT NOT NULL REFERENCES users (user_id) ON DELETE CASCADE,
        ingredient_id BIGINT NOT NULL REFERENCES ingredients (ingredient_id) ON DELETE RESTRICT,
        quantity NUMERIC(10, 2) NOT NULL,
        unit VARCHAR(20) NOT NULL DEFAULT 'g',
        purchase_date DATE,
        expiration_date DATE,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT chk_pantry_quantity CHECK (quantity > 0),
        CONSTRAINT chk_pantry_unit CHECK (
            unit IN ('g', 'kg', 'ml', 'l', 'piece', 'tbsp', 'tsp')
        ),
        -- At least one date must be provided
        CONSTRAINT chk_pantry_dates CHECK (
            purchase_date IS NOT NULL
            OR expiration_date IS NOT NULL
        ),
        -- Check if exp date before purchase date
        CONSTRAINT chk_pantry_date_order CHECK (
            purchase_date IS NULL
            OR expiration_date IS NULL
            OR expiration_date >= purchase_date
        )
    );

-- 6. NUTRITION_TARGETS
CREATE TABLE
    IF NOT EXISTS nutrition_targets (
        target_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
        user_id BIGINT NOT NULL REFERENCES users (user_id) ON DELETE CASCADE,
        calories NUMERIC(8, 2) NOT NULL,
        protein NUMERIC(8, 2) NOT NULL,
        carbs NUMERIC(8, 2) NOT NULL,
        fat NUMERIC(8, 2) NOT NULL,
        effective_date DATE NOT NULL,
        target_type VARCHAR(20) NOT NULL DEFAULT 'calculated',
        end_date DATE,
        CONSTRAINT chk_targets_values CHECK (
            calories >= 0
            AND protein >= 0
            AND carbs >= 0
            AND fat >= 0
        ),
        CONSTRAINT chk_targets_type CHECK (target_type IN ('calculated', 'custom')),
        CONSTRAINT chk_targets_dates CHECK (
            end_date IS NULL
            OR end_date >= effective_date
        ),
        CONSTRAINT uq_user_target_effective_date UNIQUE (user_id, effective_date)
    );

-- 7. MEAL_LOGS
CREATE TABLE
    IF NOT EXISTS meal_logs (
        log_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
        user_id BIGINT NOT NULL REFERENCES users (user_id) ON DELETE CASCADE,
        recipe_id BIGINT REFERENCES recipes (recipe_id) ON DELETE SET NULL,
        meal_type VARCHAR(20) NOT NULL CHECK (
            meal_type IN ('Breakfast', 'Lunch', 'Dinner', 'Snack', 'Other')
        ),
        log_date DATE NOT NULL DEFAULT CURRENT_DATE,
        servings NUMERIC(5, 2) NOT NULL DEFAULT 1,
        -- Nutrition snapshot at the time the meal was logged
        calories_consumed NUMERIC(10, 2) NOT NULL,
        protein_consumed NUMERIC(10, 2) NOT NULL,
        carbs_consumed NUMERIC(10, 2) NOT NULL,
        fat_consumed NUMERIC(10, 2) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT chk_meal_log_servings CHECK (servings > 0),
        CONSTRAINT chk_meal_log_nutrition CHECK (
            calories_consumed >= 0
            AND protein_consumed >= 0
            AND carbs_consumed >= 0
            AND fat_consumed >= 0
        )
    );

-- Idexes for common queries --------------------------------------------------------------------------
CREATE INDEX IF NOT EXISTS idx_recipes_user_id ON recipes (user_id);

CREATE INDEX IF NOT EXISTS idx_recipe_ingredients_ingredient ON recipe_ingredients (ingredient_id);

CREATE INDEX IF NOT EXISTS idx_pantry_user_id ON pantry (user_id);

CREATE INDEX IF NOT EXISTS idx_pantry_expiration_date ON pantry (expiration_date);

CREATE INDEX IF NOT EXISTS idx_meal_logs_user_date ON meal_logs (user_id, log_date);

CREATE INDEX IF NOT EXISTS idx_nutrition_targets_user_date ON nutrition_targets (user_id, effective_date);

CREATE UNIQUE INDEX IF NOT EXISTS idx_users_backup_email_unique ON users (LOWER(backup_email))
WHERE
    backup_email IS NOT NULL;