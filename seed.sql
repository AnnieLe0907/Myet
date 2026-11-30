-- ============================================
-- MYET: PUBLIC RECIPE SEED DATA
-- 28 Ingredients
-- 25 Public Recipes
-- All recipe quantities are in grams (g)
-- Nutrition values are approximate per 100g
-- ============================================
BEGIN;

-- ============================================
-- 1. INGREDIENTS
-- ============================================
INSERT INTO
    ingredients (
        name,
        calories_per_100g,
        protein_per_100g,
        carbs_per_100g,
        fat_per_100g
    )
VALUES
    ('Chicken Breast', 165, 31.0, 0.0, 3.6),
    ('Egg', 143, 12.6, 0.7, 9.5),
    ('Rice', 130, 2.7, 28.2, 0.3),
    ('Pasta', 157, 5.8, 30.9, 0.9),
    ('Bread', 265, 9.0, 49.0, 3.2),
    ('Avocado', 160, 2.0, 8.5, 14.7),
    ('Tomato', 18, 0.9, 3.9, 0.2),
    ('Spinach', 23, 2.9, 3.6, 0.4),
    ('Broccoli', 34, 2.8, 6.6, 0.4),
    ('Carrot', 41, 0.9, 9.6, 0.2),
    ('Onion', 40, 1.1, 9.3, 0.1),
    ('Bell Pepper', 31, 1.0, 6.0, 0.3),
    ('Mushroom', 22, 3.1, 3.3, 0.3),
    ('Cucumber', 15, 0.7, 3.6, 0.1),
    ('Lettuce', 15, 1.4, 2.9, 0.2),
    ('Potato', 77, 2.0, 17.5, 0.1),
    ('Sweet Potato', 86, 1.6, 20.1, 0.1),
    ('Salmon', 208, 20.4, 0.0, 13.4),
    ('Tuna', 132, 28.0, 0.0, 1.0),
    ('Milk', 61, 3.2, 4.8, 3.3),
    ('Greek Yogurt', 59, 10.0, 3.6, 0.4),
    ('Cheddar Cheese', 403, 24.9, 1.3, 33.1),
    ('Olive Oil', 884, 0.0, 0.0, 100.0),
    ('Lemon Juice', 22, 0.4, 6.9, 0.2),
    ('Oats', 389, 16.9, 66.3, 6.9),
    ('Banana', 89, 1.1, 22.8, 0.3),
    ('Black Beans', 132, 8.9, 23.7, 0.5),
    ('Shrimp', 99, 24.0, 0.2, 0.3) ON CONFLICT DO NOTHING;

-- ============================================
-- 2. PUBLIC RECIPES
-- user_id = NULL means public recipe
-- ============================================
INSERT INTO
    recipes (
        user_id,
        name,
        description,
        cooking_time,
        instructions,
        number_of_servings
    )
VALUES
    (
        NULL,
        'Avocado Egg Toast',
        'A quick breakfast with creamy avocado and a fried egg.',
        15,
        'Toast the bread. Mash the avocado with lemon juice. Cook the egg and serve over the toast with avocado.',
        2
    ),
    (
        NULL,
        'Banana Oatmeal',
        'Warm oatmeal topped with banana for an easy breakfast.',
        10,
        'Simmer oats with milk until creamy. Slice the banana and add it on top.',
        1
    ),
    (
        NULL,
        'Greek Yogurt Banana Bowl',
        'A simple yogurt bowl with banana and oats.',
        5,
        'Spoon Greek yogurt into a bowl. Add sliced banana and oats.',
        1
    ),
    (
        NULL,
        'Spinach Cheese Omelet',
        'A fluffy omelet with spinach and cheddar cheese.',
        12,
        'Whisk the eggs. Cook spinach briefly in a pan, add eggs, then sprinkle with cheese and fold.',
        1
    ),
    (
        NULL,
        'Tomato Egg Sandwich',
        'A quick sandwich with egg and fresh tomato.',
        12,
        'Cook the egg. Layer it with sliced tomato between bread slices and serve.',
        1
    ),
    (
        NULL,
        'Chicken Rice Bowl',
        'A balanced bowl of chicken, rice, and broccoli.',
        30,
        'Cook the rice. Pan-cook the chicken until fully cooked. Steam broccoli and serve together.',
        2
    ),
    (
        NULL,
        'Chicken Stir Fry',
        'Chicken and colorful vegetables cooked in a simple skillet.',
        25,
        'Cut chicken and vegetables into bite-sized pieces. Stir-fry in olive oil until chicken is fully cooked and vegetables are tender.',
        2
    ),
    (
        NULL,
        'Salmon Rice Bowl',
        'Salmon served with rice and cucumber.',
        25,
        'Cook the rice. Pan-sear or bake the salmon until cooked through. Serve with sliced cucumber.',
        2
    ),
    (
        NULL,
        'Tuna Avocado Salad',
        'A fresh salad with tuna, avocado, cucumber, and lettuce.',
        10,
        'Drain the tuna. Chop the vegetables and avocado. Toss everything with lemon juice.',
        1
    ),
    (
        NULL,
        'Black Bean Rice Bowl',
        'A filling vegetarian bowl with black beans and vegetables.',
        20,
        'Cook the rice. Warm the black beans with chopped tomato and onion. Serve with bell pepper.',
        2
    ),
    (
        NULL,
        'Vegetable Pasta',
        'Pasta tossed with mushrooms, spinach, and tomato.',
        30,
        'Cook pasta according to package directions. Saute onion, mushroom, tomato, and spinach in olive oil. Toss with pasta.',
        2
    ),
    (
        NULL,
        'Tomato Spinach Pasta',
        'A simple tomato-based pasta with fresh spinach.',
        25,
        'Cook pasta. Simmer chopped tomato with onion and olive oil, stir in spinach, then toss with pasta.',
        2
    ),
    (
        NULL,
        'Shrimp Broccoli Pasta',
        'Pasta with shrimp and broccoli in a light olive oil sauce.',
        25,
        'Cook pasta and broccoli. Saute shrimp in olive oil until opaque. Combine and finish with lemon juice.',
        2
    ),
    (
        NULL,
        'Mushroom Cheese Toast',
        'Toasted bread topped with sauteed mushrooms and cheese.',
        15,
        'Saute sliced mushrooms in olive oil. Spoon over toasted bread and top with cheddar cheese.',
        1
    ),
    (
        NULL,
        'Chicken Avocado Salad',
        'Chicken, avocado, lettuce, and cucumber in a fresh salad.',
        20,
        'Cook the chicken and let it rest. Slice and toss with lettuce, cucumber, avocado, and lemon juice.',
        2
    ),
    (
        NULL,
        'Roasted Sweet Potato Bowl',
        'Roasted sweet potato with black beans and spinach.',
        35,
        'Cube the sweet potato and roast with olive oil until tender. Warm black beans and serve over spinach.',
        2
    ),
    (
        NULL,
        'Salmon and Roasted Potato',
        'A simple salmon dinner with roasted potatoes and carrots.',
        35,
        'Cube potatoes and carrots and roast with olive oil. Bake salmon until cooked through. Serve together.',
        2
    ),
    (
        NULL,
        'Tuna Tomato Sandwich',
        'A quick tuna sandwich with tomato and lettuce.',
        10,
        'Mix drained tuna with Greek yogurt. Add tomato and lettuce between bread slices.',
        1
    ),
    (
        NULL,
        'Chicken Mushroom Skillet',
        'Chicken cooked with mushrooms, onion, and spinach.',
        25,
        'Cook chicken pieces in olive oil. Add onion and mushrooms; cook through. Stir in spinach until wilted.',
        2
    ),
    (
        NULL,
        'Broccoli Cheddar Potato',
        'A baked potato topped with broccoli and cheddar.',
        40,
        'Bake the potato until tender. Steam broccoli, chop it, and add it over the potato with cheddar cheese.',
        1
    ),
    (
        NULL,
        'Carrot Banana Smoothie',
        'A creamy smoothie with milk, banana, and carrot.',
        5,
        'Blend milk, banana, and finely grated carrot until smooth.',
        1
    ),
    (
        NULL,
        'Berry-Free Breakfast Oats',
        'Creamy oats with banana and Greek yogurt.',
        10,
        'Cook oats with milk. Top with Greek yogurt and sliced banana.',
        1
    ),
    (
        NULL,
        'Shrimp Avocado Salad',
        'Shrimp and avocado served over crisp lettuce and cucumber.',
        15,
        'Cook shrimp until opaque and cool slightly. Toss with lettuce, cucumber, avocado, and lemon juice.',
        2
    ),
    (
        NULL,
        'Stuffed Bell Peppers',
        'Bell peppers filled with rice, black beans, and tomato.',
        40,
        'Halve and seed the bell peppers. Mix cooked rice with black beans and tomato, fill the peppers, and bake until tender.',
        2
    ),
    (
        NULL,
        'Chicken Sweet Potato Plate',
        'Chicken breast served with roasted sweet potato and broccoli.',
        35,
        'Roast cubed sweet potato and broccoli with olive oil. Cook chicken until fully done and serve together.',
        2
    ) ON CONFLICT DO NOTHING;

-- ============================================
-- 2.1. PUBLIC RECIPE IMAGES
-- 25 Public Recipes
-- ============================================
UPDATE recipes AS r
SET
    image_url = v.image_url
FROM
    (
        VALUES
            (
                'Avocado Egg Toast',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSuOYLzzwsnJg0Id2vwqA58PDEEd4qSd5c7hlXMwkzcVQ&s=10'
            ),
            (
                'Banana Oatmeal',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQKTtdQN7KrSZTA1bpCklgoc94mscHtxRT-cqO2AZKdfg&s=10'
            ),
            (
                'Greek Yogurt Banana Bowl',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSkfb1RkhmBPwvyWrjO-fTL01-Vyv20upnhgFE0msDGsQ&s=10'
            ),
            (
                'Spinach Cheese Omelet',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcReBIpccDuCoohhPRfs7FY8SM72fh4Yi_HCxCi9o7a_Yg&s=10'
            ),
            (
                'Tomato Egg Sandwich',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR8x9czaB04kP4M6e0UZ4Nj8IAHUVgJHye8cSDTJyU6Ug&s=10'
            ),
            (
                'Chicken Rice Bowl',
                'https://modernmealmakeover.com/wp-content/uploads/2020/10/IMG_6548-4-500x500.jpg'
            ),
            (
                'Chicken Stir Fry',
                'https://maplejubilee.com/wp-content/uploads/2021/07/Chicken-stir-fry-V1.jpg'
            ),
            (
                'Salmon Rice Bowl',
                'https://ichef.bbci.co.uk/food/ic/food_16x9_1600/recipes/spicy_salmon_bite_rice_16300_16x9.jpg'
            ),
            (
                'Tuna Avocado Salad',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSDvJ8sh-6NLUHiDEcSNdZdJiQgHzxDOzgeTVdoWODX8oT5Bu5ocfrUbGWp&s=10'
            ),
            (
                'Black Bean Rice Bowl',
                'https://www.foodandwine.com/thmb/RUhUmfzy3tpX3bZZMgdVd4oOoH0=/1500x0/filters:no_upscale():max_bytes(150000):strip_icc()/Rice-and-Black-Beans-with-Mixed-Peppers-FT-RECIPE0825-4cb55e1601ad452a9f6c3455ff29d761.jpg'
            ),
            (
                'Vegetable Pasta',
                'https://www.inspiredtaste.net/wp-content/uploads/2019/02/Vegetable-Spaghetti-Recipe-2-1200.jpg'
            ),
            (
                'Tomato Spinach Pasta',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSSlR-8OAL6WR84PhpvFoolYMKsDvINWR-0SGLJADyhLg&s=10'
            ),
            (
                'Shrimp Broccoli Pasta',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQqI9kYB2CaCdXZxOi6nC1vsAAsd3DcHlTI6r3ttQbPAw&s=10'
            ),
            (
                'Mushroom Cheese Toast',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTw_wXuZjBS55xRzGyt8fQJtCam3mwAv_4PVLwu8XfcZw&s=10'
            ),
            (
                'Chicken Avocado Salad',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSHcqZZYoy4MvpbsvwkOb09vTtHRp_WdPmRrHe_o6HvWA&s=10'
            ),
            (
                'Roasted Sweet Potato Bowl',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRgV0ZDtPQKwloVW1SerS7OYtr1pjg8BkN7OLn0H67Qkg&s=10'
            ),
            (
                'Salmon and Roasted Potato',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRTt8IJjGsYLPLhGE5t4fKAsVOOlAWJ_e6oPJgaysLD5g&s=10'
            ),
            (
                'Tuna Tomato Sandwich',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT25pbPXuZZvTJfdqZVX2ov63qjQDsvobhvXVcl4YiriQ&s=10'
            ),
            (
                'Chicken Mushroom Skillet',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT45wSVDkrXBL8EEGQs31KmTOj03LSzbLaMsitf9YMFLQ&s=10'
            ),
            (
                'Broccoli Cheddar Potato',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQaCGFbSpPRcMMadXEcNTOP1Rb7aHD-k5_affmwqjWnXw&s=10'
            ),
            (
                'Carrot Banana Smoothie',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQlCIc4r-GUjHY81j2j_J3XHTtKdiZBcgY5jtb941DrWA&s=10'
            ),
            (
                'Berry-Free Breakfast Oats',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQdFcklzVAGB4csWziB-9_02rOr-ITIvLGrHGw_mR1WVg&s=10'
            ),
            (
                'Shrimp Avocado Salad',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQiWCbaVxWDtfs7UtaK6vTeq2lkW2q3ph7_qB5EUCb29A&s=10'
            ),
            (
                'Stuffed Bell Peppers',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTsrgvto3vQJ0sArp7MmX8O0vu0RT3T6SqZ8lJbP2DG5A&s=10'
            ),
            (
                'Chicken Sweet Potato Plate',
                'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcREC1YODGK59vgKt4Z8b2i46T1_7pkvjcRWNefRICmzLg&s=10'
            )
    ) AS v (recipe_name, image_url)
WHERE
    r.name = v.recipe_name
    AND r.user_id IS NULL;

UPDATE recipes
SET
    image_url = CASE name
        WHEN 'Chicken Stir Fry' THEN 'https://maplejubilee.com/wp-content/uploads/2021/07/Chicken-stir-fry-V1.jpg'
        WHEN 'Egg Fried Rice' THEN 'https://www.ericajulson.com/wp-content/uploads/2017/07/Easy-Egg-Fried-Rice-9.jpg'
        ELSE image_url
    END
WHERE
    user_id IS NULL
    AND name IN ('Chicken Stir Fry', 'Egg Fried Rice');

-- ============================================
-- 3. RECIPE INGREDIENTS
-- Quantities represent the WHOLE recipe.
-- All units are grams (g).
-- ============================================
INSERT INTO
    recipe_ingredients (recipe_id, ingredient_id, quantity, unit)
SELECT
    r.recipe_id,
    i.ingredient_id,
    v.quantity,
    'g'
FROM
    (
        VALUES
            ('Avocado Egg Toast', 'Bread', 70),
            ('Avocado Egg Toast', 'Avocado', 70),
            ('Avocado Egg Toast', 'Egg', 50),
            ('Avocado Egg Toast', 'Lemon Juice', 5),
            ('Banana Oatmeal', 'Oats', 50),
            ('Banana Oatmeal', 'Milk', 180),
            ('Banana Oatmeal', 'Banana', 100),
            ('Greek Yogurt Banana Bowl', 'Greek Yogurt', 170),
            ('Greek Yogurt Banana Bowl', 'Banana', 100),
            ('Greek Yogurt Banana Bowl', 'Oats', 20),
            ('Spinach Cheese Omelet', 'Egg', 100),
            ('Spinach Cheese Omelet', 'Spinach', 40),
            ('Spinach Cheese Omelet', 'Cheddar Cheese', 20),
            ('Spinach Cheese Omelet', 'Olive Oil', 5),
            ('Tomato Egg Sandwich', 'Bread', 70),
            ('Tomato Egg Sandwich', 'Egg', 50),
            ('Tomato Egg Sandwich', 'Tomato', 60),
            ('Tomato Egg Sandwich', 'Lettuce', 15),
            ('Chicken Rice Bowl', 'Chicken Breast', 220),
            ('Chicken Rice Bowl', 'Rice', 120),
            ('Chicken Rice Bowl', 'Broccoli', 100),
            ('Chicken Rice Bowl', 'Olive Oil', 8),
            ('Chicken Stir Fry', 'Chicken Breast', 220),
            ('Chicken Stir Fry', 'Broccoli', 80),
            ('Chicken Stir Fry', 'Carrot', 60),
            ('Chicken Stir Fry', 'Bell Pepper', 60),
            ('Chicken Stir Fry', 'Onion', 40),
            ('Chicken Stir Fry', 'Olive Oil', 10),
            ('Salmon Rice Bowl', 'Salmon', 220),
            ('Salmon Rice Bowl', 'Rice', 120),
            ('Salmon Rice Bowl', 'Cucumber', 80),
            ('Salmon Rice Bowl', 'Lemon Juice', 10),
            ('Tuna Avocado Salad', 'Tuna', 120),
            ('Tuna Avocado Salad', 'Avocado', 70),
            ('Tuna Avocado Salad', 'Cucumber', 80),
            ('Tuna Avocado Salad', 'Lettuce', 50),
            ('Tuna Avocado Salad', 'Lemon Juice', 10),
            ('Black Bean Rice Bowl', 'Black Beans', 160),
            ('Black Bean Rice Bowl', 'Rice', 120),
            ('Black Bean Rice Bowl', 'Tomato', 80),
            ('Black Bean Rice Bowl', 'Onion', 30),
            ('Black Bean Rice Bowl', 'Bell Pepper', 50),
            ('Vegetable Pasta', 'Pasta', 160),
            ('Vegetable Pasta', 'Mushroom', 80),
            ('Vegetable Pasta', 'Spinach', 50),
            ('Vegetable Pasta', 'Tomato', 100),
            ('Vegetable Pasta', 'Onion', 30),
            ('Vegetable Pasta', 'Olive Oil', 10),
            ('Tomato Spinach Pasta', 'Pasta', 160),
            ('Tomato Spinach Pasta', 'Tomato', 150),
            ('Tomato Spinach Pasta', 'Spinach', 50),
            ('Tomato Spinach Pasta', 'Onion', 30),
            ('Tomato Spinach Pasta', 'Olive Oil', 10),
            ('Shrimp Broccoli Pasta', 'Pasta', 150),
            ('Shrimp Broccoli Pasta', 'Shrimp', 160),
            ('Shrimp Broccoli Pasta', 'Broccoli', 100),
            ('Shrimp Broccoli Pasta', 'Olive Oil', 10),
            ('Shrimp Broccoli Pasta', 'Lemon Juice', 10),
            ('Mushroom Cheese Toast', 'Bread', 70),
            ('Mushroom Cheese Toast', 'Mushroom', 100),
            ('Mushroom Cheese Toast', 'Cheddar Cheese', 25),
            ('Mushroom Cheese Toast', 'Olive Oil', 5),
            ('Chicken Avocado Salad', 'Chicken Breast', 200),
            ('Chicken Avocado Salad', 'Avocado', 80),
            ('Chicken Avocado Salad', 'Lettuce', 60),
            ('Chicken Avocado Salad', 'Cucumber', 80),
            ('Chicken Avocado Salad', 'Lemon Juice', 10),
            ('Roasted Sweet Potato Bowl', 'Sweet Potato', 220),
            ('Roasted Sweet Potato Bowl', 'Black Beans', 120),
            ('Roasted Sweet Potato Bowl', 'Spinach', 50),
            ('Roasted Sweet Potato Bowl', 'Olive Oil', 10),
            ('Salmon and Roasted Potato', 'Salmon', 220),
            ('Salmon and Roasted Potato', 'Potato', 180),
            ('Salmon and Roasted Potato', 'Carrot', 80),
            ('Salmon and Roasted Potato', 'Olive Oil', 10),
            ('Tuna Tomato Sandwich', 'Tuna', 100),
            ('Tuna Tomato Sandwich', 'Bread', 70),
            ('Tuna Tomato Sandwich', 'Tomato', 50),
            ('Tuna Tomato Sandwich', 'Lettuce', 20),
            ('Tuna Tomato Sandwich', 'Greek Yogurt', 20),
            ('Chicken Mushroom Skillet', 'Chicken Breast', 220),
            ('Chicken Mushroom Skillet', 'Mushroom', 100),
            ('Chicken Mushroom Skillet', 'Onion', 40),
            ('Chicken Mushroom Skillet', 'Spinach', 50),
            ('Chicken Mushroom Skillet', 'Olive Oil', 10),
            ('Broccoli Cheddar Potato', 'Potato', 250),
            ('Broccoli Cheddar Potato', 'Broccoli', 100),
            ('Broccoli Cheddar Potato', 'Cheddar Cheese', 30),
            ('Carrot Banana Smoothie', 'Milk', 200),
            ('Carrot Banana Smoothie', 'Banana', 100),
            ('Carrot Banana Smoothie', 'Carrot', 50),
            ('Berry-Free Breakfast Oats', 'Oats', 45),
            ('Berry-Free Breakfast Oats', 'Milk', 150),
            ('Berry-Free Breakfast Oats', 'Greek Yogurt', 80),
            ('Berry-Free Breakfast Oats', 'Banana', 70),
            ('Shrimp Avocado Salad', 'Shrimp', 160),
            ('Shrimp Avocado Salad', 'Avocado', 70),
            ('Shrimp Avocado Salad', 'Lettuce', 60),
            ('Shrimp Avocado Salad', 'Cucumber', 80),
            ('Shrimp Avocado Salad', 'Lemon Juice', 10),
            ('Stuffed Bell Peppers', 'Bell Pepper', 240),
            ('Stuffed Bell Peppers', 'Rice', 100),
            ('Stuffed Bell Peppers', 'Black Beans', 120),
            ('Stuffed Bell Peppers', 'Tomato', 100),
            ('Stuffed Bell Peppers', 'Onion', 30),
            (
                'Chicken Sweet Potato Plate',
                'Chicken Breast',
                220
            ),
            ('Chicken Sweet Potato Plate', 'Sweet Potato', 180),
            ('Chicken Sweet Potato Plate', 'Broccoli', 100),
            ('Chicken Sweet Potato Plate', 'Olive Oil', 10)
    ) AS v (recipe_name, ingredient_name, quantity)
    JOIN recipes r ON r.name = v.recipe_name
    AND r.user_id IS NULL
    JOIN ingredients i ON i.name = v.ingredient_name ON CONFLICT DO NOTHING;

COMMIT;