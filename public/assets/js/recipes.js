import { api } from "./api.js";

const searchInput = document.getElementById("recipe-search");
const searchButton = document.getElementById("search-button");
const cookingTime = document.getElementById("cooking-time");
const sortBy = document.getElementById("sort-by");

const recipeGrid = document.getElementById("all-recipes");
const noResults = document.getElementById("no-results");
const recipeError = document.getElementById("recipe-error");

// Pagination elements
const pagination = document.getElementById("recipe-pagination");
const previousPage = document.getElementById("previous-page");
const nextPage = document.getElementById("next-page");
const pageInfo = document.getElementById("page-info");

const recommendationGrid = document.getElementById("recommended-recipes");
const recommendationLogin = document.getElementById("recommendation-login");
const recommendationError = document.getElementById("recommendation-error");
const recommendationSort = document.getElementById("recommendation-sort");

const toggleRecommendations = document.getElementById("toggle-recommendations");
const recommendationContent = document.getElementById("recommendation-content");
const recommendationToolbar = document.getElementById("recommendation-toolbar");

let recommendedRecipes = [];

// Pagination state
let currentPage = 1;
const pageSize = 9;
let totalPages = 1;

// Prevent an older request from overwriting newer results
let recipeRequestId = 0;
let searchTimeout = null;

// Escape text before inserting database values into HTML.
function escapeHTML(value) {
  return String(value ?? "").replace(/[&<>"']/g, (char) => {
    const entities = {
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#039;",
    };

    return entities[char];
  });
}

// Get ingredient names as searchable text
function getIngredientText(recipe) {
  const ingredients = recipe.ingredients ?? recipe.ingredient_list ?? "";

  if (Array.isArray(ingredients)) {
    return ingredients
      .map((item) => (typeof item === "string" ? item : item.name))
      .filter(Boolean)
      .join(", ")
      .toLowerCase();
  }

  return String(ingredients).toLowerCase();
}

// Only allow HTTP or HTTPS image URLs
function getSafeImageUrl(url) {
  if (typeof url === "string" && /^https?:\/\//i.test(url)) {
    return escapeHTML(url);
  }

  return "";
}

// Create a recipe card using data from PostgreSQL
function createRecipeCard(recipe) {
  const imageUrl = getSafeImageUrl(recipe.image_url);

  const imageHTML = imageUrl
    ? `<img src="${imageUrl}" alt="${escapeHTML(recipe.name)}">`
    : "";

  const recipeName = recipe.is_user_created
    ? `⭐ ${escapeHTML(recipe.name)}`
    : escapeHTML(recipe.name);

  return `
    <article class="recipe-card"
        data-name="${escapeHTML(recipe.name)}"
        data-ingredients="${escapeHTML(recipe.ingredients)}"
        data-time="${Number(recipe.cooking_time)}"
        data-calories="${Number(recipe.calories)}">

        ${imageHTML}

        <div class="recipe-card-content">
            <h3>${recipeName}</h3>

            <p>${escapeHTML(recipe.description)}</p>

            <div class="recipe-info">
                <span>${Number(recipe.cooking_time)} min</span>
                <span>${Number(recipe.calories)} kcal / serving</span>
            </div>

            <a href="/pages/recipe-details.php?id=${encodeURIComponent(recipe.recipe_id)}"
               class="recipe-link">
                View Recipe →
            </a>
        </div>
    </article>
  `;
}

// Create a recipe card with recommendation details
function createRecommendedCard(recipe) {
  const matched = recipe.matched_ingredients || [];
  const missing = recipe.missing_ingredients || [];

  const imageUrl = getSafeImageUrl(recipe.image_url);

  const imageHTML = imageUrl
    ? `<img src="${imageUrl}" alt="${escapeHTML(recipe.name)}">`
    : "";

  const recipeName = recipe.is_user_created
    ? `⭐ ${escapeHTML(recipe.name)}`
    : escapeHTML(recipe.name);

  return `
    <article class="recipe-card">
      ${imageHTML}

      <div class="recipe-card-content">
        <h3>${recipeName}</h3>

        <p>${escapeHTML(recipe.description)}</p>

        <div class="recipe-info">
          <span>${Number(recipe.cooking_time)} min</span>
          <span>${Number(recipe.calories)} kcal / serving</span>
        </div>

        <p>
          Pantry coverage:
          ${Number(recipe.pantry_coverage)}%
        </p>

        <p>
          Ingredients you have:
          ${matched.length} / ${matched.length + missing.length}
        </p>

        <a href="/pages/recipe-details.php?id=${encodeURIComponent(recipe.recipe_id)}"
           class="recipe-link">
          View Recipe →
        </a>
      </div>
    </article>
  `;
}

// Load personalized recipe recommendations
async function loadRecommendations() {
  try {
    const data = await api.get("/api/recipes.php?action=recommendations");

    recommendationLogin.hidden = true;
    recommendationError.hidden = true;
    recommendationToolbar.hidden = false;

    if (!data.success) {
      throw new Error(data.message || "Unable to load recommendations.");
    }

    recommendationSort.value = "match";

    recommendedRecipes = data.recipes || [];

    if (recommendedRecipes.length === 0) {
      recommendationGrid.innerHTML =
        "<p>No recommendations available yet. Add ingredients to your pantry!</p>";
    } else {
      filterRecommendations();
    }
  } catch (error) {
    if (error.status === 401) {
      recommendationGrid.innerHTML = "";
      recommendationLogin.hidden = false;
      recommendationError.hidden = true;
      recommendationToolbar.hidden = true;
      return;
    }

    console.error("Recommendation loading error:", error);

    recommendationGrid.innerHTML = "";
    recommendationLogin.hidden = true;
    recommendationError.hidden = false;
    recommendationToolbar.hidden = true;
  }
}

// Display recipes returned by the server
function displayRecipes(recipes) {
  recipeGrid.innerHTML = recipes.map(createRecipeCard).join("");
  noResults.hidden = recipes.length > 0;
}

// Update pagination controls
function updatePagination(paginationData) {
  currentPage = Number(paginationData.page) || 1;
  totalPages = Number(paginationData.total_pages) || 1;

  if (!pagination || !previousPage || !nextPage || !pageInfo) {
    return;
  }

  // Hide pagination when there is only one page or no result
  if (Number(paginationData.total) === 0 || totalPages <= 1) {
    pagination.hidden = true;
    return;
  }

  pagination.hidden = false;

  previousPage.disabled = currentPage <= 1;
  nextPage.disabled = currentPage >= totalPages;

  pageInfo.textContent = `Page ${currentPage} of ${totalPages}`;
}

// Load recipes using server-side search, filter, sort, and pagination
async function loadRecipes(page = 1) {
  const requestId = ++recipeRequestId;

  const params = new URLSearchParams({
    search: searchInput.value.trim(),
    max_time: cookingTime.value === "all" ? "" : cookingTime.value,
    sort: sortBy.value,
    page: String(page),
    limit: String(pageSize),
  });

  try {
    recipeError.hidden = true;
    noResults.hidden = true;

    recipeGrid.innerHTML = "<p>Loading recipes...</p>";

    if (pagination) {
      pagination.hidden = true;
    }

    const data = await api.get(`/api/recipes.php?${params.toString()}`);

    // Ignore outdated responses
    if (requestId !== recipeRequestId) {
      return;
    }

    if (!data.success) {
      throw new Error(data.message || "Unable to load recipes.");
    }

    const recipes = data.recipes || [];

    displayRecipes(recipes);

    // Support pagination data returned either at the root
    // or inside a "pagination" object.
    const paginationData = data.pagination || data;

    updatePagination(paginationData);

    recipeError.hidden = true;
  } catch (error) {
    // Ignore errors from outdated requests
    if (requestId !== recipeRequestId) {
      return;
    }

    console.error("Recipe loading error:", error);

    recipeGrid.innerHTML = "";
    noResults.hidden = true;
    recipeError.hidden = false;

    if (pagination) {
      pagination.hidden = true;
    }
  }
}

// Filter recommended recipes by keyword and cooking time
// Recommendations remain client-side and are independent
// from the server-side Recipe Discovery pagination.
function filterRecommendations() {
  if (!recommendationLogin.hidden) {
    recommendationGrid.innerHTML = "";
    return;
  }

  const keyword = searchInput.value.toLowerCase().trim();
  const maxTime = cookingTime.value;

  const filteredRecipes = recommendedRecipes.filter((recipe) => {
    const name = recipe.name.toLowerCase();
    const ingredients = getIngredientText(recipe);
    const time = Number(recipe.cooking_time);

    const matchesSearch =
      name.includes(keyword) || ingredients.includes(keyword);

    const matchesTime = maxTime === "all" || time <= Number(maxTime);

    return matchesSearch && matchesTime;
  });

  const sortedRecipes = sortRecommendations(filteredRecipes);

  recommendationGrid.innerHTML = sortedRecipes
    .slice(0, 6)
    .map(createRecommendedCard)
    .join("");

  if (filteredRecipes.length === 0) {
    recommendationGrid.innerHTML = "<p>No matching recommendations found.</p>";
  }
}

function sortRecommendations(recipes) {
  const sortedRecipes = [...recipes];

  if (recommendationSort.value === "match") {
    sortedRecipes.sort(
      (a, b) => Number(b.recommendation_score) - Number(a.recommendation_score),
    );
  } else if (recommendationSort.value === "expiring") {
    sortedRecipes.sort((a, b) => {
      const dateA = a.earliest_expiration_date;
      const dateB = b.earliest_expiration_date;

      if (dateA && !dateB) return -1;
      if (!dateA && dateB) return 1;

      if (dateA !== dateB) {
        return (dateA || "").localeCompare(dateB || "");
      }

      return Number(b.recommendation_score) - Number(a.recommendation_score);
    });
  }

  return sortedRecipes;
}

// Show or hide personalized recommendations
function toggleRecommendationSection() {
  const isExpanded = !recommendationContent.hidden;

  recommendationContent.hidden = isExpanded;

  toggleRecommendations.textContent = isExpanded
    ? "Show Recommendations"
    : "Hide Recommendations";

  toggleRecommendations.setAttribute("aria-expanded", String(!isExpanded));
}

// Search button
searchButton.addEventListener("click", () => {
  clearTimeout(searchTimeout);
  loadRecipes(1);
  filterRecommendations();
});

// Search while typing, with a short delay
searchInput.addEventListener("input", () => {
  clearTimeout(searchTimeout);

  filterRecommendations();

  searchTimeout = setTimeout(() => {
    loadRecipes(1);
  }, 300);
});

// Filter and sort changes
cookingTime.addEventListener("change", () => {
  loadRecipes(1);
  filterRecommendations();
});

sortBy.addEventListener("change", () => {
  loadRecipes(1);
});

// Recommendation sorting remains client-side
recommendationSort.addEventListener("change", filterRecommendations);

// Pagination buttons
if (previousPage) {
  previousPage.addEventListener("click", () => {
    if (currentPage > 1) {
      loadRecipes(currentPage - 1);
    }
  });
}

if (nextPage) {
  nextPage.addEventListener("click", () => {
    if (currentPage < totalPages) {
      loadRecipes(currentPage + 1);
    }
  });
}

toggleRecommendations.addEventListener("click", toggleRecommendationSection);

// Load recipes and personalized recommendations
loadRecipes();
loadRecommendations();
