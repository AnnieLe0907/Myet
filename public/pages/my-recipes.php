<?php
require_once __DIR__ . '/../../app/auth_check.php';
require_once __DIR__ . '/../nav/header.php'; ?>

<div class="main-content">

    <!-- Page Heading -->
    <section class="my-recipes-heading">
        <div>
            <h1>My Recipes</h1>
            <p>Create and manage your own recipes in one place.</p>
        </div>

        <a href="/pages/create-recipe.php" class="create-recipe-button">
            + Create Recipe
        </a>
    </section>

    <!-- Recipe Summary -->
    <section class="my-recipes-overview">
        <div class="my-recipes-stat">
            <span class="stat-label">Total Recipes</span>
            <h2 id="total-recipes">0</h2>
        </div>

        <div class="my-recipes-stat">
            <span class="stat-label">Average Cooking Time</span>
            <h2 id="average-cooking-time">0 min</h2>
        </div>
    </section>

    <!-- Search and Sort -->
    <section class="my-recipes-toolbar">

        <div class="my-recipes-search">
            <input type="text" id="my-recipe-search" placeholder="Search your recipes...">

            <button type="button" id="my-recipe-search-button">
                Search
            </button>
        </div>

        <select id="my-recipe-sort">
            <option value="newest">Newest First</option>
            <option value="name">Name (A-Z)</option>
            <option value="time">Cooking Time</option>
        </select>

    </section>

    <!-- Recipe Collection -->
    <section class="my-recipes-list-section">

        <div class="my-recipes-list-heading">
            <div>
                <h2>Your Recipe Collection</h2>
                <p>All the recipes you have created.</p>
            </div>

            <span id="recipe-result-count">0 recipes</span>
        </div>

        <div class="my-recipes-grid" id="my-recipes-grid">
            <!-- Recipes will be loaded from PostgreSQL through the API -->
        </div>

        <p class="no-recipes-message" id="no-recipes-message" hidden>
            No recipes found. Try another search or create a new recipe.
        </p>

    </section>

</div>

<script type="module" src="/assets/js/my-recipes.js"></script>

<?php require_once __DIR__ . '/../nav/footer.php'; ?>