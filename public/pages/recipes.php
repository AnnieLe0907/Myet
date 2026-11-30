<?php require_once __DIR__ . '/../nav/header.php'; ?>

<div class="main-content">
    <section class="recipes-heading">
        <h1>Discover Recipes</h1>
        <p>Find delicious meals using ingredients you already have.</p>
    </section>

    <!-- Search and Filters -->
    <section class="recipe-search">
        <div class="search-box">
            <input type="text" id="recipe-search" placeholder="Search recipes or ingredients...">
            <button type="button" id="search-button">Search</button>
        </div>

        <div class="recipe-filters">
            <div class="filter-group">
                <label for="cooking-time">Cooking Time</label>
                <select id="cooking-time">
                    <option value="all">Any Time</option>
                    <option value="30">Under 30 minutes</option>
                    <option value="60">Under 60 minutes</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="sort-by">Sort By</label>
                <select id="sort-by">
                    <option value="time">Quickest</option>
                    <option value="calories">Lowest Calories</option>
                </select>
            </div>
        </div>
    </section>

    <!-- Recommended Recipes -->
    <section class="recipe-section">
        <div class="section-heading">
            <div>
                <h2>Recommended for You</h2>
                <p>Discover recipes based on your pantry ingredients.</p>
            </div>

            <button type="button" id="toggle-recommendations" class="auth-button" aria-expanded="true"
                aria-controls="recommendation-content">
                Hide Recommendations
            </button>
        </div>

        <div id="recommendation-content">
            <div id="recommendation-toolbar" class="recommendation-toolbar" hidden>
                <div class="filter-group">
                    <label for="recommendation-sort">Sort By</label>

                    <select id="recommendation-sort">
                        <option value="match">Best Match</option>
                        <option value="expiring">Expiring Soon</option>
                    </select>
                </div>
            </div>

            <div id="recommended-recipes" class="recipe-grid">
                <p>Loading recommendations...</p>
            </div>

            <p id="recommendation-login" class="no-results" hidden>
                Log in to get personalized recipe recommendations
                based on your pantry.
            </p>

            <p id="recommendation-error" class="no-results" hidden>
                Unable to load recommendations. Please try again later.
            </p>
        </div>
    </section>

    <!-- All Recipes -->
    <section class="recipe-section">
        <div class="section-heading">
            <div>
                <h2>All Recipes</h2>
                <p>Explore more meals and find your next favorite.</p>
            </div>
        </div>

        <div id="all-recipes" class="recipe-grid">
            <p>Loading recipes...</p>
        </div>

        <p id="no-results" class="no-results" hidden>
            No recipes found. Try another search or filter.
        </p>

        <!-- Recipe Pagination -->
        <div id="recipe-pagination" class="recipe-pagination" hidden>
            <button type="button" id="previous-page" disabled>
                Previous
            </button>

            <span id="page-info"></span>

            <button type="button" id="next-page">
                Next
            </button>
        </div>

        <p id="recipe-error" class="no-results" hidden>
            Unable to load recipes. Please try again later.
        </p>
    </section>
</div>

<script type="module" src="/assets/js/recipes.js"></script>

<?php require_once __DIR__ . '/../nav/footer.php'; ?>