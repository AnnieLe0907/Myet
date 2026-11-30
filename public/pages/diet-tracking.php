<?php
require_once __DIR__ . '/../../app/auth_check.php';
require_once __DIR__ . '/../nav/header.php'; ?>

<div class="main-content">

    <!-- Page Heading -->
    <section class="diet-heading">
        <h1>Diet Tracking</h1>
        <p>Track your daily nutrition and stay on top of your health goals.</p>
    </section>

    <!-- Date Selector -->
    <section class="diet-date-section">
        <div>
            <h2>Daily Overview</h2>
            <p>Track your nutrition intake for the day.</p>
        </div>

        <input type="date" id="diet-date" value="<?= date('Y-m-d') ?>">
    </section>

    <!-- Daily Nutrition Overview -->
    <section class="nutrition-overview">

        <div class="nutrition-card calorie-card">
            <h3>Calories</h3>
            <p class="nutrition-value">1,250 <span>kcal</span></p>
            <p class="nutrition-target">Daily Goal: 2,000 kcal</p>

            <div class="progress-bar">
                <div class="progress-fill calorie-progress" style="width: 62.5%;"></div>
            </div>

            <p class="nutrition-remaining">750 kcal remaining</p>
        </div>

        <div class="nutrition-card">
            <h3>Protein</h3>
            <p class="nutrition-value">65 <span>g</span></p>
            <p class="nutrition-target">Daily Goal: 100 g</p>

            <div class="progress-bar">
                <div class="progress-fill protein-progress" style="width: 65%;"></div>
            </div>

            <p class="nutrition-remaining">35 g remaining</p>
        </div>

        <div class="nutrition-card">
            <h3>Carbs</h3>
            <p class="nutrition-value">140 <span>g</span></p>
            <p class="nutrition-target">Daily Goal: 200 g</p>

            <div class="progress-bar">
                <div class="progress-fill carbs-progress" style="width: 70%;"></div>
            </div>

            <p class="nutrition-remaining">60 g remaining</p>
        </div>

        <div class="nutrition-card">
            <h3>Fat</h3>
            <p class="nutrition-value">40 <span>g</span></p>
            <p class="nutrition-target">Daily Goal: 65 g</p>

            <div class="progress-bar">
                <div class="progress-fill fat-progress" style="width: 61.5%;"></div>
            </div>

            <p class="nutrition-remaining">25 g remaining</p>
        </div>

    </section>


    <!-- Meal Logs -->
    <section class="meal-log-section">

        <div class="section-heading">
            <div>
                <h2 id="meal-section-title">Today's Meals</h2>
                <p>View and manage your daily meal records.</p>
            </div>

            <div class="meal-heading-actions">
                <button type="button" class="date-nav-button" id="prev-day-button" aria-label="Previous day">
                    &lsaquo;
                </button>

                <button type="button" class="date-nav-button" id="next-day-button" aria-label="Next day">
                    &rsaquo;
                </button>

                <button type="button" class="add-meal-button" id="add-meal-button">
                    + Add Meal
                </button>
            </div>
        </div>

        <div class="meal-list" id="meal-list">

            <!-- Breakfast -->
            <div class="meal-card" data-id="1" data-type="Breakfast" data-recipe="Avocado Toast" data-servings="1"
                data-date="2026-11-29">

                <div class="meal-card-heading">
                    <h3>Breakfast</h3>
                    <span>350 kcal</span>
                </div>

                <div class="meal-item">
                    <div>
                        <h4>Avocado Toast</h4>
                        <p>1 serving · Protein 12g · Carbs 35g · Fat 18g</p>
                    </div>

                    <div class="meal-actions">
                        <button type="button" class="edit-meal-button">Edit</button>
                        <button type="button" class="delete-meal-button">Delete</button>
                    </div>
                </div>
            </div>

            <!-- Lunch -->
            <div class="meal-card" data-id="2" data-type="Lunch" data-recipe="Chicken Stir Fry" data-servings="1.5"
                data-date="2026-11-29">

                <div class="meal-card-heading">
                    <h3>Lunch</h3>
                    <span>600 kcal</span>
                </div>

                <div class="meal-item">
                    <div>
                        <h4>Chicken Stir Fry</h4>
                        <p>1.5 servings · Protein 40g · Carbs 65g · Fat 15g</p>
                    </div>

                    <div class="meal-actions">
                        <button type="button" class="edit-meal-button">Edit</button>
                        <button type="button" class="delete-meal-button">Delete</button>
                    </div>
                </div>
            </div>

            <!-- Dinner -->
            <div class="meal-card" data-id="3" data-type="Dinner" data-recipe="Grilled Chicken Salad" data-servings="1"
                data-date="2026-11-29">

                <div class="meal-card-heading">
                    <h3>Dinner</h3>
                    <span>300 kcal</span>
                </div>

                <div class="meal-item">
                    <div>
                        <h4>Grilled Chicken Salad</h4>
                        <p>1 serving · Protein 13g · Carbs 40g · Fat 7g</p>
                    </div>

                    <div class="meal-actions">
                        <button type="button" class="edit-meal-button">Edit</button>
                        <button type="button" class="delete-meal-button">Delete</button>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- Add / Edit Meal Modal -->
    <div class="modal-overlay" id="meal-modal" hidden>

        <div class="meal-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">

            <div class="modal-heading">
                <div>
                    <h2 id="modal-title">Add Meal</h2>
                    <p id="modal-description">Add a meal to your daily log.</p>
                </div>

                <button type="button" class="modal-close-button" id="close-modal-button" aria-label="Close">
                    &times;
                </button>
            </div>

            <form id="meal-form">


                <div class="form-group">
                    <label for="meal-type">Meal Type</label>
                    <select id="meal-type" required>
                        <option value="">Select meal type</option>
                        <option value="Breakfast">Breakfast</option>
                        <option value="Lunch">Lunch</option>
                        <option value="Dinner">Dinner</option>
                        <option value="Snack">Snack</option>
                        <option value="Other">Other</option>
                    </select>
                </div>


                <div class="form-group">
                    <label for="meal-recipe">Recipe</label>
                    <select id="meal-recipe" required>
                        <option value="">Select a recipe</option>
                        <option value="Avocado Toast">Avocado Toast</option>
                        <option value="Chicken Stir Fry">Chicken Stir Fry</option>
                        <option value="Grilled Chicken Salad">Grilled Chicken Salad</option>
                        <option value="Vegetable Pasta">Vegetable Pasta</option>
                        <option value="Tomato Soup">Tomato Soup</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="meal-servings">Number of Servings</label>
                    <input type="number" id="meal-servings" min="0.25" step="0.25" value="1" required>
                </div>

                <div class="form-group">
                    <label for="meal-date">Date</label>
                    <input type="date" id="meal-date" required>
                </div>

                <!-- Automatically calculated nutrition -->
                <div class="meal-nutrition-preview">
                    <h3>Nutrition Summary</h3>

                    <div class="nutrition-preview-grid">
                        <p>Calories: <strong id="preview-calories">0 kcal</strong></p>
                        <p>Protein: <strong id="preview-protein">0 g</strong></p>
                        <p>Carbs: <strong id="preview-carbs">0 g</strong></p>
                        <p>Fat: <strong id="preview-fat">0 g</strong></p>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="button" class="modal-cancel-button" id="cancel-modal-button">
                        Cancel
                    </button>

                    <button type="submit" class="modal-save-button" id="save-meal-button">
                        Save Meal
                    </button>
                </div>

            </form>
        </div>
    </div>

    <!-- Nutrition History -->
    <section class="nutrition-history-section">
        <div class="section-heading">
            <div>
                <h2>Nutrition History</h2>
                <p>Review your calorie intake over time.</p>
            </div>

            <select id="history-period">
                <option value="week">This Week</option>
                <option value="month">This Month</option>
            </select>
        </div>

        <div class="history-chart-container">
            <div class="history-chart" id="history-chart">
                <p class="chart-empty-message">Loading nutrition history...</p>
            </div>
        </div>

        <div id="history-summary" class="history-summary"></div>
    </section>


    <!-- Nutrition Profile -->
    <section class="nutrition-profile-section">
        <div class="section-heading">
            <div>
                <h2>My Nutrition Profile</h2>
                <p>Tell us about yourself to calculate your daily nutrition goals.</p>
            </div>
        </div>

        <form id="profile-form" class="nutrition-profile-form">
            <div class="profile-form-grid">

                <div class="form-group">
                    <label for="profile-age">Age</label>
                    <input type="number" id="profile-age" name="age" min="13" max="120" placeholder="e.g. 22" required>
                </div>

                <div class="form-group">
                    <label for="profile-sex">Sex</label>
                    <select id="profile-sex" name="sex" required>
                        <option value="">Select sex</option>
                        <option value="female">Female</option>
                        <option value="male">Male</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="profile-height">Height (cm)</label>
                    <input type="number" id="profile-height" name="height" min="80" max="250" step="0.1"
                        placeholder="e.g. 159" required>
                </div>

                <div class="form-group">
                    <label for="profile-weight">Weight (kg)</label>
                    <input type="number" id="profile-weight" name="weight" min="20" max="500" step="0.1"
                        placeholder="e.g. 57" required>
                </div>

                <div class="form-group">
                    <label for="profile-activity">Activity Level</label>
                    <select id="profile-activity" name="activity_level" required>
                        <option value="">Select activity level</option>
                        <option value="sedentary">Sedentary (little or no exercise)</option>
                        <option value="lightly_active">Lightly Active (1–3 days/week)</option>
                        <option value="moderately_active">Moderately Active (3–5 days/week)</option>
                        <option value="very_active">Very Active (6–7 days/week)</option>
                        <option value="extra_active">Extra Active (intense exercise or physical job)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="profile-goal">Weight Goal</label>
                    <select id="profile-goal" name="goal" required>
                        <option value="">Select your goal</option>
                        <option value="lose">Lose Weight</option>
                        <option value="maintain">Maintain Weight</option>
                        <option value="gain">Gain Weight</option>
                    </select>
                </div>

            </div>

            <div class="profile-form-footer">
                <p class="form-hint">
                    Your daily calorie and macronutrient goals will be estimated
                    based on this information.
                </p>

                <button type="submit" class="add-meal-button" id="save-profile-button">
                    Save Profile & Calculate Goals
                </button>
            </div>
        </form>
    </section>

    <!-- Nutrition Goals -->

    <section class="nutrition-goals-section">
        <div class="section-heading">
            <div>
                <h2>My Nutrition Goals</h2>
                <p>Manage your daily nutrition targets.</p>
            </div>

            <div class="goal-actions">
                <button type="button" class="add-meal-button" id="edit-goals-button">
                    Edit Goals
                </button>

                <button type="button" class="add-meal-button" id="apply-current-goals-button">
                    Apply Current Goals
                </button>
            </div>
        </div>

        <div class="current-goals-display">
            <div class="goals-display-heading">
                <div>
                    <h3>Current Daily Targets</h3>
                    <p>Your active nutrition goals</p>
                </div>
                <span class="goal-status">Active</span>
            </div>

            <div class="goals-values">
                <div class="goal-item">
                    <h3 id="goal-calories">Not set</h3>
                    <p>Calories (kcal)</p>
                </div>

                <div class="goal-item">
                    <h3 id="goal-protein">Not set</h3>
                    <p>Protein</p>
                </div>

                <div class="goal-item">
                    <h3 id="goal-carbs">Not set</h3>
                    <p>Carbs</p>
                </div>

                <div class="goal-item">
                    <h3 id="goal-fat">Not set</h3>
                    <p>Fat</p>
                </div>
            </div>

            <p class="goals-note">
                Goals apply from their effective date. Use Apply Current Goals
                to update your past meal history.
            </p>
        </div>

        <!-- Edit Nutrition Goals Modal -->
        <div class="modal-overlay" id="goals-modal" hidden>
            <div class="meal-modal" role="dialog" aria-modal="true" aria-labelledby="goals-modal-title">

                <div class="modal-heading">
                    <div>
                        <h2 id="goals-modal-title">Edit Nutrition Goals</h2>
                        <p>Set your daily nutrition targets.</p>
                    </div>

                    <button type="button" class="modal-close-button" id="close-goals-modal-button" aria-label="Close">
                        &times;
                    </button>
                </div>

                <form id="goals-form">
                    <div class="form-group">
                        <label for="goal-calories-input">Daily Calories (kcal)</label>
                        <input type="number" id="goal-calories-input" min="1" step="1" required>
                    </div>

                    <div class="form-group">
                        <label for="goal-protein-input">Protein (g)</label>
                        <input type="number" id="goal-protein-input" min="0" step="0.1" required>
                    </div>

                    <div class="form-group">
                        <label for="goal-carbs-input">Carbs (g)</label>
                        <input type="number" id="goal-carbs-input" min="0" step="0.1" required>
                    </div>

                    <div class="form-group">
                        <label for="goal-fat-input">Fat (g)</label>
                        <input type="number" id="goal-fat-input" min="0" step="0.1" required>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="modal-cancel-button" id="cancel-goals-modal-button">
                            Cancel
                        </button>

                        <button type="submit" class="modal-save-button" id="save-goals-button">
                            Save Goals
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>


</div>

<script type="module" src="/assets/js/diet.js"></script>

<?php require_once __DIR__ . '/../nav/footer.php'; ?>