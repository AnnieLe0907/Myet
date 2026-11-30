<?php
require_once __DIR__ . '/../../app/auth_check.php';
require_once __DIR__ . '/../nav/header.php';
?>

<div class="main-content">

    <!-- Pantry Heading -->
    <section class="pantry-heading">
        <h1>My Pantry</h1>
        <p>Keep track of your ingredients and never let food go to waste.</p>
    </section>

    <!-- Pantry Overview -->
    <section class="pantry-overview">
        <div class="pantry-stat">
            <span class="stat-label">Total Ingredients</span>
            <h2 id="total-ingredients">0</h2>
        </div>

        <div class="pantry-stat">
            <span class="stat-label">Expiring Soon</span>
            <h2 class="stat-warning" id="expiring-soon-count">0</h2>
        </div>

        <div class="pantry-stat">
            <span class="stat-label">Expired</span>
            <h2 class="stat-danger" id="expired-count">0</h2>
        </div>
    </section>

    <!-- Add / Edit Ingredient -->
    <section class="pantry-add-section" id="pantry-form-section">

        <div class="section-heading">
            <h2 id="pantry-form-title">Add Ingredient</h2>
            <p id="pantry-form-description">
                Add a new ingredient to your pantry.
            </p>
        </div>

        <form class="pantry-form" id="pantry-form">

            <div class="pantry-form-grid">

                <div class="form-group">
                    <label for="ingredient-name">Ingredient Name</label>
                    <select id="ingredient-name" name="ingredient_id" required>
                        <option value="">Loading ingredients...</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input type="number" id="quantity" name="quantity" min="0.01" step="0.01" placeholder="e.g. 500"
                        required>
                </div>

                <div class="form-group">
                    <label for="unit">Unit</label>
                    <select id="unit" name="unit" required>
                        <option value="">Select unit</option>
                        <option value="g">Grams (g)</option>
                        <option value="kg">Kilograms (kg)</option>
                        <option value="ml">Milliliters (ml)</option>
                        <option value="l">Liters (l)</option>
                        <option value="piece">Pieces</option>
                        <option value="tbsp">Tablespoons (tbsp)</option>
                        <option value="tsp">Teaspoons (tsp)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="purchase-date">Purchase Date</label>
                    <input type="date" id="purchase-date" name="purchase_date">
                </div>

                <div class="form-group">
                    <label for="expiration-date">Expiration Date</label>
                    <input type="date" id="expiration-date" name="expiration_date">
                </div>

            </div>

            <p class="pantry-form-note">
                At least one date (purchase date or expiration date) is required.
            </p>

            <p id="pantry-message" role="status" aria-live="polite"></p>

            <div class="pantry-form-actions">
                <button type="submit" class="pantry-add-button" id="pantry-submit-button">
                    + Add Ingredient
                </button>

                <button type="button" class="pantry-cancel-button" id="pantry-cancel-button" hidden>
                    Cancel
                </button>
            </div>

        </form>
    </section>

    <!-- My Ingredients -->
    <section class="pantry-list-section">

        <div class="section-heading">
            <h2>My Ingredients</h2>
            <p>View and manage the ingredients in your pantry.</p>
        </div>

        <div class="pantry-table-container">
            <table class="pantry-table">

                <thead>
                    <tr>
                        <th>Ingredient</th>
                        <th>Quantity</th>
                        <th>Purchase Date</th>
                        <th>Expiration Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="pantry-table-body">
                    <tr>
                        <td colspan="6">Loading pantry...</td>
                    </tr>
                </tbody>

            </table>
        </div>

    </section>

</div>

<script type="module" src="/assets/js/pantry.js"></script>

<?php require_once __DIR__ . '/../nav/footer.php'; ?>