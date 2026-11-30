<?php
require_once __DIR__ . '/../nav/header.php'; ?>

<div class="main-content">
    <section class="welcome-section">
        <h1>Welcome to Myet!</h1>
        <p>
            Make the most of your ingredients and enjoy healthier meals every day.
        </p>
    </section>

    <section class="pantry-alerts">
        <div class="alerts-header">
            <h2>Pantry Alerts</h2>
            <a href="/pages/pantry.php">View Pantry →</a>
        </div>

        <div id="dashboard-alert-list">
            <p>Loading pantry alerts...</p>
        </div>
    </section>

    <section class="dashboard-cards">

        <div class="dashboard-card">
            <h3>My Pantry</h3>
            <p>Keep track of your ingredients and expiration dates.</p>
            <a href="/pages/pantry.php">View Pantry →</a>
        </div>

        <div class="dashboard-card">
            <h3>Discover Recipes</h3>
            <p>Find delicious recipes using ingredients you already have.</p>
            <a href="/pages/recipes.php">Explore Recipes →</a>
        </div>

        <div class="dashboard-card">
            <h3>Diet Tracking</h3>
            <p>Track your daily calories and nutritional intake.</p>
            <a href="/pages/diet-tracking.php">Track Nutrition →</a>
        </div>

        <div class="dashboard-card">
            <h3>My Recipes</h3>
            <p>Create and manage your own favorite recipes.</p>
            <a href="/pages/my-recipes.php">Manage Recipes →</a>
        </div>

    </section>
</div>

<script type="module" src="/assets/js/dashboard.js"></script>

<?php require_once __DIR__ . '/../nav/footer.php'; ?>