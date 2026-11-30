import { api } from "./api.js";

// DOM Elements
// Ingredients loaded from the database through the API
let ingredientDatabase = [];

const INGREDIENTS_API = "/api/ingredients.php";
const MY_RECIPES_API = "/api/my-recipes.php";

const recipeForm = document.getElementById("create-recipe-form");

const recipeName = document.getElementById("recipe-name");
const cookingTime = document.getElementById("cooking-time");
const numberOfServings = document.getElementById("number-of-servings");
const recipeDescription = document.getElementById("recipe-description");
const recipeInstructions = document.getElementById("recipe-instructions");

const ingredientList = document.getElementById("ingredient-list");
const addIngredientButton = document.getElementById("add-ingredient-button");

const formTitle = document.getElementById("recipe-form-title");
const formDescription = document.getElementById("recipe-form-description");
const saveButton = document.getElementById("save-recipe-button");

const showCreateIngredientButton = document.getElementById(
  "show-create-ingredient-button",
);

const createIngredientForm = document.getElementById("create-ingredient-form");

const cancelCreateIngredientButton = document.getElementById(
  "cancel-create-ingredient-button",
);

const saveNewIngredientButton = document.getElementById(
  "save-new-ingredient-button",
);

const newIngredientName = document.getElementById("new-ingredient-name");

const newIngredientCalories = document.getElementById(
  "new-ingredient-calories",
);

const newIngredientProtein = document.getElementById("new-ingredient-protein");

const newIngredientCarbs = document.getElementById("new-ingredient-carbs");

const newIngredientFat = document.getElementById("new-ingredient-fat");

const personalIngredientInputs = [
  newIngredientName,
  newIngredientCalories,
  newIngredientProtein,
  newIngredientCarbs,
  newIngredientFat,
];

// Get Recipe ID from URL
const urlParams = new URLSearchParams(window.location.search);
const editingRecipeId = urlParams.get("id");

let ingredientRowId = 0;

// Display a star for personal ingredients.
function getIngredientDisplayName(ingredient) {
  return ingredient.ingredient_type === "personal"
    ? `⭐ ${ingredient.name}`
    : ingredient.name;
}

// Create Personal Ingredient Form
function toggleCreateIngredientForm(show) {
  createIngredientForm.hidden = !show;
  showCreateIngredientButton.hidden = show;

  personalIngredientInputs.forEach((input) => {
    input.disabled = !show;
  });

  if (!show) {
    personalIngredientInputs.forEach((input) => {
      input.value = "";
    });
  }
}

// Save Personal Ingredient
async function createPersonalIngredient() {
  const ingredientData = {
    name: newIngredientName.value.trim(),
    calories: Number(newIngredientCalories.value),
    protein: Number(newIngredientProtein.value),
    carbs: Number(newIngredientCarbs.value),
    fat: Number(newIngredientFat.value),
  };

  // Validate input fields.
  if (
    !ingredientData.name ||
    newIngredientCalories.value === "" ||
    newIngredientProtein.value === "" ||
    newIngredientCarbs.value === "" ||
    newIngredientFat.value === ""
  ) {
    alert("Please complete all ingredient fields.");
    return;
  }

  const nutritionValues = [
    ingredientData.calories,
    ingredientData.protein,
    ingredientData.carbs,
    ingredientData.fat,
  ];

  if (nutritionValues.some((value) => !Number.isFinite(value) || value < 0)) {
    alert("Please enter valid non-negative nutrition values.");
    return;
  }

  try {
    saveNewIngredientButton.disabled = true;
    saveNewIngredientButton.textContent = "Saving...";

    const result = await api.post(
      `${INGREDIENTS_API}?action=create`,
      ingredientData,
    );

    if (!result.success) {
      throw new Error(result.message || "Unable to create ingredient.");
    }

    // Get the newly created ingredient from the API response.
    const savedIngredient =
      result.data?.ingredient ?? result.data ?? result.ingredient;

    if (!savedIngredient?.ingredient_id) {
      throw new Error("Ingredient was created, but its data was not returned.");
    }

    const ingredient = {
      id: Number(savedIngredient.ingredient_id),
      name: savedIngredient.name,
      ingredient_type: "personal",
      calories: Number(savedIngredient.calories_per_100g),
      protein: Number(savedIngredient.protein_per_100g),
      carbs: Number(savedIngredient.carbs_per_100g),
      fat: Number(savedIngredient.fat_per_100g),
    };

    // Add to the local ingredient database
    ingredientDatabase.push(ingredient);

    // Add the new ingredient to every existing dropdown
    const ingredientSelects =
      ingredientList.querySelectorAll(".ingredient-select");

    ingredientSelects.forEach((select) => {
      const option = document.createElement("option");

      option.value = ingredient.id;
      option.textContent = getIngredientDisplayName(ingredient);

      select.appendChild(option);
    });

    // Close the form
    toggleCreateIngredientForm(false);

    alert("Ingredient created successfully!");
  } catch (error) {
    console.error("Error creating ingredient:", error);
    alert(error.message);
  } finally {
    saveNewIngredientButton.disabled = false;
    saveNewIngredientButton.textContent = "Save Ingredient";
  }
}

saveNewIngredientButton.addEventListener("click", createPersonalIngredient);

// Initially disable hidden required inputs
toggleCreateIngredientForm(false);

showCreateIngredientButton.addEventListener("click", () => {
  toggleCreateIngredientForm(true);
});

cancelCreateIngredientButton.addEventListener("click", () => {
  toggleCreateIngredientForm(false);
});

// Load Ingredients from API
async function loadIngredients() {
  const result = await api.get(`${INGREDIENTS_API}?action=list`);

  if (!result.success) {
    throw new Error(result.message || "Failed to load ingredients.");
  }

  ingredientDatabase = result.ingredients.map((item) => ({
    id: Number(item.ingredient_id),
    name: item.name,
    ingredient_type: item.ingredient_type,
    calories: Number(item.calories_per_100g),
    protein: Number(item.protein_per_100g),
    carbs: Number(item.carbs_per_100g),
    fat: Number(item.fat_per_100g),
  }));

  console.log(`Loaded ${ingredientDatabase.length} ingredients.`);
}

// Add Ingredient Row
function addIngredientRow(ingredient = null) {
  ingredientRowId++;

  const row = document.createElement("div");
  row.className = "ingredient-row";

  const ingredientGroup = document.createElement("div");
  ingredientGroup.className = "form-group";

  const ingredientLabel = document.createElement("label");
  ingredientLabel.textContent = "Ingredient";

  const ingredientSelect = document.createElement("select");
  ingredientSelect.className = "ingredient-select";
  ingredientSelect.required = true;

  const defaultOption = document.createElement("option");
  defaultOption.value = "";
  defaultOption.textContent = "Select ingredient";
  ingredientSelect.appendChild(defaultOption);

  ingredientDatabase.forEach((item) => {
    const option = document.createElement("option");
    option.value = item.id;
    option.textContent = getIngredientDisplayName(item);

    if (ingredient && Number(ingredient.ingredient_id) === item.id) {
      option.selected = true;
    }

    ingredientSelect.appendChild(option);
  });

  ingredientGroup.append(ingredientLabel, ingredientSelect);

  const quantityGroup = document.createElement("div");
  quantityGroup.className = "form-group";

  const quantityLabel = document.createElement("label");
  quantityLabel.textContent = "Quantity (g)";

  const quantityInput = document.createElement("input");
  quantityInput.type = "number";
  quantityInput.className = "ingredient-quantity";
  quantityInput.min = "0.01";
  quantityInput.step = "0.01";
  quantityInput.placeholder = "e.g. 100";
  quantityInput.required = true;

  if (ingredient) {
    quantityInput.value = ingredient.quantity;
  }

  quantityGroup.append(quantityLabel, quantityInput);

  const removeButton = document.createElement("button");
  removeButton.type = "button";
  removeButton.className = "remove-ingredient-button";
  removeButton.textContent = "Remove";

  removeButton.addEventListener("click", () => {
    row.remove();
    updateNutrition();
  });

  ingredientSelect.addEventListener("change", updateNutrition);
  quantityInput.addEventListener("input", updateNutrition);

  row.append(ingredientGroup, quantityGroup, removeButton);

  ingredientList.appendChild(row);

  updateNutrition();
}

// Read Ingredients from Form
function getFormIngredients() {
  const rows = ingredientList.querySelectorAll(".ingredient-row");

  const selectedIngredients = [];

  rows.forEach((row) => {
    const ingredientId = Number(row.querySelector(".ingredient-select").value);

    const quantity = Number(row.querySelector(".ingredient-quantity").value);

    const ingredient = ingredientDatabase.find(
      (item) => item.id === ingredientId,
    );

    if (ingredient && quantity > 0) {
      selectedIngredients.push({
        ingredient_id: ingredient.id,
        quantity: quantity,
      });
    }
  });

  return selectedIngredients;
}

// Calculate Nutrition
function calculateRecipeNutrition(ingredients) {
  const totals = {
    calories: 0,
    protein: 0,
    carbs: 0,
    fat: 0,
  };

  ingredients.forEach((item) => {
    const ingredient = ingredientDatabase.find(
      (data) => data.id === Number(item.ingredient_id),
    );

    if (!ingredient) {
      return;
    }

    const factor = Number(item.quantity) / 100;

    totals.calories += ingredient.calories * factor;
    totals.protein += ingredient.protein * factor;
    totals.carbs += ingredient.carbs * factor;
    totals.fat += ingredient.fat * factor;
  });

  return totals;
}

// Update Nutrition Preview
function updateNutrition() {
  const ingredients = getFormIngredients();
  const servings = Number(numberOfServings.value);

  const totals = calculateRecipeNutrition(ingredients);

  const validServings = Number.isFinite(servings) && servings > 0;

  const perServing = {
    calories: validServings ? totals.calories / servings : 0,
    protein: validServings ? totals.protein / servings : 0,
    carbs: validServings ? totals.carbs / servings : 0,
    fat: validServings ? totals.fat / servings : 0,
  };

  document.getElementById("recipe-calories").textContent =
    `${perServing.calories.toFixed(1)} kcal`;

  document.getElementById("recipe-protein").textContent =
    `${perServing.protein.toFixed(1)} g`;

  document.getElementById("recipe-carbs").textContent =
    `${perServing.carbs.toFixed(1)} g`;

  document.getElementById("recipe-fat").textContent =
    `${perServing.fat.toFixed(1)} g`;
}

numberOfServings.addEventListener("input", updateNutrition);

// Load Recipe for Editing
async function loadRecipeForEditing(id) {
  try {
    const result = await api.get(
      `${MY_RECIPES_API}?action=get&id=${encodeURIComponent(id)}`,
    );

    if (!result.success) {
      throw new Error(result.message || "Unable to load recipe.");
    }

    const recipe = result.recipe;

    formTitle.textContent = "Edit Recipe";
    formDescription.textContent = "Update your recipe information.";
    saveButton.textContent = "Save Changes";

    recipeName.value = recipe.name;
    cookingTime.value = recipe.cooking_time;
    numberOfServings.value = recipe.number_of_servings;
    recipeDescription.value = recipe.description || "";
    recipeInstructions.value = recipe.instructions;

    ingredientList.replaceChildren();

    recipe.ingredients.forEach((ingredient) => {
      addIngredientRow(ingredient);
    });

    updateNutrition();
  } catch (error) {
    console.error("Error loading recipe:", error);
    alert(error.message);
    window.location.href = "/pages/my-recipes.php";
  }
}

// Save Recipe
recipeForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const ingredients = getFormIngredients();

  if (ingredients.length === 0) {
    alert("Please add at least one valid ingredient.");
    return;
  }

  const servings = Number(numberOfServings.value);

  if (!Number.isFinite(servings) || servings <= 0) {
    alert("Please enter a valid number of servings.");
    return;
  }

  const recipeData = {
    name: recipeName.value.trim(),
    cooking_time: Number(cookingTime.value),
    number_of_servings: servings,
    description: recipeDescription.value.trim(),
    instructions: recipeInstructions.value.trim(),
    ingredients: ingredients,
  };

  try {
    saveButton.disabled = true;
    saveButton.textContent = "Saving...";

    // Update an existing recipe or create a new one
    let result;

    if (editingRecipeId) {
      recipeData.recipe_id = Number(editingRecipeId);

      result = await api.put(`${MY_RECIPES_API}?action=update`, recipeData);
    } else {
      result = await api.post(`${MY_RECIPES_API}?action=create`, recipeData);
    }

    if (!result.success) {
      throw new Error(result.message || "Unable to save recipe.");
    }

    alert(
      editingRecipeId
        ? "Recipe updated successfully!"
        : "Recipe created successfully!",
    );

    window.location.href = "/pages/my-recipes.php";
  } catch (error) {
    console.error("Error saving recipe:", error);
    alert(error.message);
  } finally {
    saveButton.disabled = false;
    saveButton.textContent = editingRecipeId ? "Save Changes" : "Save Recipe";
  }
});

// Event Listeners
addIngredientButton.addEventListener("click", () => {
  addIngredientRow();
});

// Initial Setup
async function initializeRecipeForm() {
  try {
    await loadIngredients();

    if (ingredientDatabase.length === 0) {
      alert("No ingredients available.");
      return;
    }

    if (editingRecipeId) {
      await loadRecipeForEditing(editingRecipeId);
    } else {
      addIngredientRow();
    }
  } catch (error) {
    console.error("Error initializing recipe form:", error);
    alert("Unable to initialize the recipe form. Please try again.");
  }
}

initializeRecipeForm();
