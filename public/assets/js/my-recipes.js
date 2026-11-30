import { api } from "./api.js";

const MY_RECIPES_API = "/api/my-recipes.php";

// DOM Elements
const recipeGrid = document.getElementById("my-recipes-grid");

const searchInput = document.getElementById("my-recipe-search");
const searchButton = document.getElementById("my-recipe-search-button");
const sortSelect = document.getElementById("my-recipe-sort");

const totalRecipes = document.getElementById("total-recipes");
const averageCookingTime = document.getElementById("average-cooking-time");
const resultCount = document.getElementById("recipe-result-count");
const noRecipesMessage = document.getElementById("no-recipes-message");

// Load Recipes from PostgreSQL
async function loadRecipes() {
  try {
    const result = await api.get(`${MY_RECIPES_API}?action=list`);

    if (!result.success) {
      throw new Error(result.message || "Unable to load recipes.");
    }

    recipeGrid.replaceChildren();

    result.recipes.forEach((recipe) => {
      createRecipeCard(recipe);
    });

    updateRecipeOverview();
    sortRecipes();
    updateVisibleCount();
  } catch (error) {
    console.error("Error loading recipes:", error);
    alert(error.message);
  }
}

// Create Recipe Card
function createRecipeCard(recipe) {
  const card = document.createElement("article");
  card.className = "my-recipe-card";

  card.dataset.id = recipe.recipe_id;
  card.dataset.name = recipe.name || "";
  card.dataset.time = recipe.cooking_time;
  card.dataset.servings = recipe.number_of_servings;
  card.dataset.calories = recipe.calories;
  card.dataset.description = recipe.description || "";
  card.dataset.created = recipe.created_at || "";

  const content = document.createElement("div");
  content.className = "my-recipe-card-content";

  const top = document.createElement("div");
  top.className = "my-recipe-card-top";

  const category = document.createElement("span");
  category.className = "my-recipe-category";
  category.textContent = "My Recipe";

  const time = document.createElement("span");
  time.className = "my-recipe-time";
  time.textContent = `${recipe.cooking_time} min`;

  top.append(category, time);

  const name = document.createElement("h3");
  name.textContent = `⭐ ${recipe.name}`;

  const description = document.createElement("p");
  description.className = "my-recipe-description";
  description.textContent = recipe.description || "";

  const meta = document.createElement("div");
  meta.className = "my-recipe-meta";

  const servings = document.createElement("span");
  servings.textContent = `${recipe.number_of_servings} servings`;

  const calories = document.createElement("span");
  calories.textContent = `${Math.round(Number(recipe.calories) || 0)} kcal / serving`;

  meta.append(servings, calories);
  content.append(top, name, description, meta);

  const actions = document.createElement("div");
  actions.className = "my-recipe-card-actions";

  const view = document.createElement("a");
  view.href = `/pages/recipe-details.php?id=${encodeURIComponent(recipe.recipe_id)}`;
  view.className = "view-recipe-link";
  view.textContent = "View Recipe";

  const actionLinks = document.createElement("div");

  const edit = document.createElement("a");
  edit.href = `/pages/create-recipe.php?id=${encodeURIComponent(recipe.recipe_id)}`;
  edit.className = "edit-recipe-link";
  edit.textContent = "Edit";

  const remove = document.createElement("button");
  remove.type = "button";
  remove.className = "delete-recipe-button";
  remove.textContent = "Delete";

  actionLinks.append(edit, remove);
  actions.append(view, actionLinks);

  card.append(content, actions);

  recipeGrid.appendChild(card);
}

// Search Recipes
function searchRecipes() {
  const keyword = searchInput.value.trim().toLowerCase();

  const recipeCards = recipeGrid.querySelectorAll(".my-recipe-card");

  recipeCards.forEach((card) => {
    const name = (card.dataset.name || "").toLowerCase();
    const description = (card.dataset.description || "").toLowerCase();

    const matches = name.includes(keyword) || description.includes(keyword);

    card.style.display = matches ? "" : "none";
  });

  updateVisibleCount();
}

searchButton.addEventListener("click", searchRecipes);
searchInput.addEventListener("input", searchRecipes);

// Sort Recipes
function sortRecipes() {
  const cards = Array.from(recipeGrid.querySelectorAll(".my-recipe-card"));

  const sortBy = sortSelect.value;

  cards.sort((a, b) => {
    if (sortBy === "name") {
      return a.dataset.name.localeCompare(b.dataset.name);
    }

    if (sortBy === "time") {
      return Number(a.dataset.time) - Number(b.dataset.time);
    }

    // Newest First
    return b.dataset.created.localeCompare(a.dataset.created);
  });

  cards.forEach((card) => recipeGrid.appendChild(card));

  searchRecipes();
}

sortSelect.addEventListener("change", sortRecipes);

// Delete Recipe from PostgreSQL
recipeGrid.addEventListener("click", async (event) => {
  const deleteButton = event.target.closest(".delete-recipe-button");

  if (!deleteButton) {
    return;
  }

  const card = deleteButton.closest(".my-recipe-card");

  const recipeId = card.dataset.id;
  const recipeName = card.dataset.name;

  const confirmed = confirm(`Are you sure you want to delete "${recipeName}"?`);

  if (!confirmed) {
    return;
  }

  try {
    deleteButton.disabled = true;
    deleteButton.textContent = "Deleting...";

    const result = await api.delete(
      `${MY_RECIPES_API}?action=delete&id=${recipeId}`,
    );

    if (!result.success) {
      throw new Error(result.message || "Unable to delete recipe.");
    }

    // Remove the card only after the database confirms deletion.
    card.remove();

    updateRecipeOverview();
    updateVisibleCount();
  } catch (error) {
    console.error("Error deleting recipe:", error);
    alert(error.message);

    deleteButton.disabled = false;
    deleteButton.textContent = "Delete";
  }
});

// Update Recipe Statistics
function updateRecipeOverview() {
  const cards = Array.from(recipeGrid.querySelectorAll(".my-recipe-card"));

  const count = cards.length;

  totalRecipes.textContent = count;

  if (count === 0) {
    averageCookingTime.textContent = "0 min";
    return;
  }

  const totalTime = cards.reduce(
    (sum, card) => sum + Number(card.dataset.time),
    0,
  );

  const average = Math.round(totalTime / count);

  averageCookingTime.textContent = `${average} min`;
}

// Update Visible Recipe Count
function updateVisibleCount() {
  const cards = Array.from(recipeGrid.querySelectorAll(".my-recipe-card"));

  const visibleCards = cards.filter(
    (card) => getComputedStyle(card).display !== "none",
  );

  resultCount.textContent = `${visibleCards.length} ${visibleCards.length === 1 ? "recipe" : "recipes"}`;

  noRecipesMessage.hidden = visibleCards.length !== 0;
}

// Initial Setup
loadRecipes();
