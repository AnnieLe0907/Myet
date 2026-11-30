<?php
require_once __DIR__ . '/../../app/auth_check.php';
require_once __DIR__ . '/../nav/header.php';
?>

<div class="main-content">

    <!-- Page Heading -->
    <section class="create-recipe-heading">

        <div>
            <h1 id="recipe-form-title">Create Recipe</h1>

            <p id="recipe-form-description">
                Create and customize your own recipe.
            </p>
        </div>

        <a href="/pages/my-recipes.php" class="back-to-recipes-link">
            &larr; Back to My Recipes
        </a>

    </section>


    <form id="create-recipe-form">

        <!-- Basic Information -->
        <section class="recipe-form-section">

            <h2>Basic Information</h2>

            <p class="recipe-section-description">
                Enter the basic information about your recipe.
            </p>

            <div class="recipe-basic-grid">

                <div class="form-group">

                    <label for="recipe-name">Recipe Name</label>

                    <input type="text" id="recipe-name" placeholder="e.g. Chicken Stir Fry" maxlength="250" required>

                </div>


                <div class="form-group">

                    <label for="cooking-time">
                        Cooking Time (minutes)
                    </label>

                    <input type="number" id="cooking-time" min="1" step="1" placeholder="e.g. 30" required>

                </div>


                <div class="form-group">

                    <label for="number-of-servings">
                        Number of Servings
                    </label>

                    <input type="number" id="number-of-servings" min="0.25" step="0.25" value="1" required>

                </div>

            </div>


            <div class="form-group">

                <label for="recipe-description">
                    Description
                </label>

                <textarea id="recipe-description" rows="3"
                    placeholder="Write a short description of your recipe..."></textarea>

            </div>

        </section>


        <!-- Ingredients -->
        <section class="recipe-form-section">

            <div class="recipe-section-heading">

                <div>

                    <h2>Ingredients</h2>

                    <p class="recipe-section-description">
                        Add all ingredients and their quantities
                        for the entire recipe.
                    </p>

                </div>


                <button type="button" id="add-ingredient-button" class="add-ingredient-button">
                    + Add Ingredient
                </button>

            </div>


            <div id="ingredient-list" class="ingredient-list">
            </div>

            <!-- Create Personal Ingredient -->
            <div class="create-ingredient-section">

                <button type="button" id="show-create-ingredient-button" class="add-ingredient-button">
                    + Create New Ingredient
                </button>

                <div id="create-ingredient-form" hidden>

                    <h3>Create Personal Ingredient</h3>

                    <p class="recipe-section-description">
                        Add a new ingredient with its nutrition values per 100g.
                    </p>

                    <div class="recipe-basic-grid">

                        <div class="form-group">
                            <label for="new-ingredient-name">Ingredient Name</label>
                            <input type="text" id="new-ingredient-name" maxlength="100" placeholder="e.g. Greek Yogurt"
                                required>
                        </div>

                        <div class="form-group">
                            <label for="new-ingredient-calories">Calories (kcal)</label>
                            <input type="number" id="new-ingredient-calories" min="0" step="0.01" required>
                        </div>

                        <div class="form-group">
                            <label for="new-ingredient-protein">Protein (g)</label>
                            <input type="number" id="new-ingredient-protein" min="0" step="0.01" required>
                        </div>

                        <div class="form-group">
                            <label for="new-ingredient-carbs">Carbs (g)</label>
                            <input type="number" id="new-ingredient-carbs" min="0" step="0.01" required>
                        </div>

                        <div class="form-group">
                            <label for="new-ingredient-fat">Fat (g)</label>
                            <input type="number" id="new-ingredient-fat" min="0" step="0.01" required>
                        </div>

                    </div>

                    <div class="recipe-form-actions">
                        <button type="button" id="cancel-create-ingredient-button" class="recipe-cancel-button">
                            Cancel
                        </button>

                        <button type="button" id="save-new-ingredient-button" class="recipe-save-button">
                            Save Ingredient
                        </button>
                    </div>

                </div>

            </div>

            <p class="ingredient-note">
                All ingredient quantities are entered in grams (g).
            </p>

        </section>


        <!-- Cooking Instructions -->
        <section class="recipe-form-section">

            <h2>Cooking Instructions</h2>

            <p class="recipe-section-description">
                Describe the steps to prepare your recipe.
            </p>


            <div class="form-group">

                <label for="recipe-instructions">
                    Instructions
                </label>

                <textarea id="recipe-instructions" rows="7"
                    placeholder="1. Prepare the ingredients...&#10;2. Cook the ingredients...&#10;3. Serve and enjoy!"
                    required></textarea>

            </div>

        </section>


        <!-- Nutrition Summary -->
        <section class="recipe-form-section">

            <h2>Nutrition Summary</h2>

            <p class="recipe-section-description">
                Nutrition values are automatically calculated
                based on the selected ingredients and their quantities.
            </p>


            <div class="recipe-nutrition-grid">

                <!-- Calories -->
                <div class="recipe-nutrition-card">

                    <span>Calories</span>

                    <strong id="recipe-calories">
                        0 kcal
                    </strong>

                    <small>per serving</small>

                </div>


                <!-- Protein -->
                <div class="recipe-nutrition-card">

                    <span>Protein</span>

                    <strong id="recipe-protein">
                        0 g
                    </strong>

                    <small>per serving</small>

                </div>


                <!-- Carbs -->
                <div class="recipe-nutrition-card">

                    <span>Carbs</span>

                    <strong id="recipe-carbs">
                        0 g
                    </strong>

                    <small>per serving</small>

                </div>


                <!-- Fat -->
                <div class="recipe-nutrition-card">

                    <span>Fat</span>

                    <strong id="recipe-fat">
                        0 g
                    </strong>

                    <small>per serving</small>

                </div>

            </div>

        </section>


        <!-- Form Actions -->
        <div class="recipe-form-actions">

            <a href="/pages/my-recipes.php" class="recipe-cancel-button">
                Cancel
            </a>


            <button type="submit" id="save-recipe-button" class="recipe-save-button">
                Save Recipe
            </button>

        </div>

    </form>

</div>


<!-- Create Recipe JavaScript -->
<script type="module" src="/assets/js/create-recipe.js"></script>


<?php
require_once __DIR__ . '/../nav/footer.php';
?>