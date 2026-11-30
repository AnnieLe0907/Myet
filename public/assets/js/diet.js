import { api } from "./api.js";

/*
 * Diet Tracking
 * Load recipes, meal logs, nutrition targets, and history from the PHP API
 * Handle meal CRUD (create, Read, Update, Delete), daily nutrition progress, and nutrition trend analysis
 */

const API_URL = "/api/diet.php";

// DOM Elements
const mealList = document.getElementById("meal-list");
const mealModal = document.getElementById("meal-modal");
const mealForm = document.getElementById("meal-form");

const addMealButton = document.getElementById("add-meal-button");
const closeModalButton = document.getElementById("close-modal-button");
const cancelModalButton = document.getElementById("cancel-modal-button");

const modalTitle = document.getElementById("modal-title");
const modalDescription = document.getElementById("modal-description");

const mealType = document.getElementById("meal-type");
const mealRecipe = document.getElementById("meal-recipe");
const mealServings = document.getElementById("meal-servings");
const mealDate = document.getElementById("meal-date");

const dietDate = document.getElementById("diet-date");

const today = new Date();
const localDate = [
  today.getFullYear(),
  String(today.getMonth() + 1).padStart(2, "0"),
  String(today.getDate()).padStart(2, "0"),
].join("-");

dietDate.value = localDate;

const mealSectionTitle = document.getElementById("meal-section-title");
const prevDayButton = document.getElementById("prev-day-button");
const nextDayButton = document.getElementById("next-day-button");
const historyPeriod = document.getElementById("history-period");

// Nutrition Goals DOM Elements
const editGoalsButton = document.getElementById("edit-goals-button");
const goalsModal = document.getElementById("goals-modal");
const goalsForm = document.getElementById("goals-form");

const closeGoalsModalButton = document.getElementById(
  "close-goals-modal-button",
);
const cancelGoalsModalButton = document.getElementById(
  "cancel-goals-modal-button",
);

const goalCaloriesInput = document.getElementById("goal-calories-input");
const goalProteinInput = document.getElementById("goal-protein-input");
const goalCarbsInput = document.getElementById("goal-carbs-input");
const goalFatInput = document.getElementById("goal-fat-input");

const goalCaloriesDisplay = document.getElementById("goal-calories");
const goalProteinDisplay = document.getElementById("goal-protein");
const goalCarbsDisplay = document.getElementById("goal-carbs");
const goalFatDisplay = document.getElementById("goal-fat");

const previewCalories = document.getElementById("preview-calories");
const previewProtein = document.getElementById("preview-protein");
const previewCarbs = document.getElementById("preview-carbs");
const previewFat = document.getElementById("preview-fat");

// Nutrition Profile DOM Elements
const profileForm = document.getElementById("profile-form");
const profileAge = document.getElementById("profile-age");
const profileSex = document.getElementById("profile-sex");
const profileHeight = document.getElementById("profile-height");
const profileWeight = document.getElementById("profile-weight");
const profileActivity = document.getElementById("profile-activity");
const profileGoal = document.getElementById("profile-goal");
const saveProfileButton = document.getElementById("save-profile-button");

let recipes = [];
let mealLogs = [];
let nutritionTargets = null;
let editingMealId = null;

const applyCurrentGoalsButton = document.getElementById(
  "apply-current-goals-button",
);

if (applyCurrentGoalsButton) {
  applyCurrentGoalsButton.addEventListener("click", async () => {
    const confirmed = confirm(
      "Apply your current nutrition goals to all past meal history? This will replace previous nutrition goals for past dates.",
    );

    if (!confirmed) {
      return;
    }

    try {
      applyCurrentGoalsButton.disabled = true;

      const result = await apiRequest("apply_current_goals", {
        method: "POST",
      });

      alert(result.message);

      await loadDailyOverview();
      await loadNutritionHistory();
    } catch (error) {
      alert(error.message || "Unable to apply current goals.");
    } finally {
      applyCurrentGoalsButton.disabled = false;
    }
  });
}

// API Helper
async function apiRequest(action, options = {}) {
  const method = options.method || "GET";
  let url = `${API_URL}?action=${encodeURIComponent(action)}`;

  if (options.params) {
    const params = new URLSearchParams(options.params);
    url += `&${params.toString()}`;
  }

  const requestOptions = {
    method,
  };

  if (options.body) {
    requestOptions.body = {
      action,
      ...options.body,
    };
  }

  return await api.request(url, requestOptions);
}

// Load User Nutrition Profile
async function loadUserProfile() {
  const result = await apiRequest("profile");
  const profile = result.profile || {};

  profileAge.value = profile.age ?? "";
  profileSex.value = profile.sex ?? "";
  profileHeight.value = profile.height ?? "";
  profileWeight.value = profile.weight ?? "";
  profileActivity.value = profile.activity_level ?? "";
  profileGoal.value = profile.goal ?? "";
}

// Save Profile and Generate Nutrition Goals
profileForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const profileData = {
    age: Number(profileAge.value),
    sex: profileSex.value,
    height: Number(profileHeight.value),
    weight: Number(profileWeight.value),
    activity_level: profileActivity.value,
    goal: profileGoal.value,
  };

  saveProfileButton.disabled = true;
  saveProfileButton.textContent = "Calculating...";

  try {
    const result = await apiRequest("save_profile", {
      method: "POST",
      body: profileData,
    });

    // Reload the saved profile and nutrition information.
    await loadUserProfile();
    await loadDailyOverview();
    await loadNutritionHistory();

    const targets = result.data?.targets;

    if (targets) {
      alert(
        "Profile saved successfully!\n\n" +
          `Daily Calories: ${formatNumber(targets.calories)} kcal\n` +
          `Protein: ${formatNumber(targets.protein)} g\n` +
          `Carbs: ${formatNumber(targets.carbs)} g\n` +
          `Fat: ${formatNumber(targets.fat)} g`,
      );
    } else {
      alert("Profile saved and nutrition goals generated successfully!");
    }
  } catch (error) {
    showError(error.message);
  } finally {
    saveProfileButton.disabled = false;
    saveProfileButton.textContent = "Save Profile & Calculate Goals";
  }
});

// Helpers
function formatNumber(value) {
  const number = Number(value) || 0;
  return Number(number.toFixed(2)).toString();
}

function createInfoRow(label, value, description) {
  const row = document.createElement("div");
  row.className = "history-info-row";

  const labelGroup = document.createElement("div");
  labelGroup.className = "history-info-label";

  const labelText = document.createElement("span");
  labelText.textContent = label;

  const infoWrapper = document.createElement("div");
  infoWrapper.className = "history-info-wrapper";

  const infoButton = document.createElement("button");
  infoButton.type = "button";
  infoButton.className = "history-info-button";
  infoButton.textContent = "ⓘ";
  infoButton.setAttribute("aria-label", `Information about ${label}`);
  infoButton.setAttribute("aria-expanded", "false");

  const popup = document.createElement("div");
  popup.className = "history-info-popup";
  popup.textContent = description;
  popup.hidden = true;

  infoButton.addEventListener("click", () => {
    const isOpen = !popup.hidden;
    popup.hidden = isOpen;
    infoButton.setAttribute("aria-expanded", String(!isOpen));
  });

  infoWrapper.append(infoButton, popup);
  labelGroup.append(labelText, infoWrapper);

  const valueText = document.createElement("span");
  valueText.className = "history-info-value";
  valueText.textContent = value;

  row.append(labelGroup, valueText);

  return row;
}

// Update Meal Section Date Title
function updateMealSectionTitle() {
  if (!mealSectionTitle || !dietDate.value) return;

  const selectedDate = new Date(`${dietDate.value}T00:00:00`);
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  const isToday = selectedDate.getTime() === today.getTime();

  if (isToday) {
    mealSectionTitle.textContent = "Today's Meals";
  } else {
    const formattedDate = selectedDate.toLocaleDateString("en-US", {
      year: "numeric",
      month: "long",
      day: "numeric",
    });

    mealSectionTitle.textContent = `Meals for ${formattedDate}`;
  }
}

// Navigate Between Days
function changeDietDate(days) {
  if (!dietDate.value) return;

  const date = new Date(`${dietDate.value}T00:00:00`);
  date.setDate(date.getDate() + days);

  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");

  dietDate.value = `${year}-${month}-${day}`;

  dietDate.dispatchEvent(new Event("change"));
}

function getMealNutrition(meal) {
  return {
    calories: Number(meal.calories_consumed ?? meal.calories ?? 0),
    protein: Number(meal.protein_consumed ?? meal.protein ?? 0),
    carbs: Number(meal.carbs_consumed ?? meal.carbs ?? 0),
    fat: Number(meal.fat_consumed ?? meal.fat ?? 0),
  };
}

function normalizeMeal(meal) {
  return {
    id: Number(meal.log_id ?? meal.id),
    recipeId: meal.recipe_id === null ? null : Number(meal.recipe_id),
    recipe: meal.recipe_name ?? meal.name ?? "Deleted Recipe",
    type: meal.meal_type ?? meal.type,
    servings: Number(meal.servings),
    date: meal.log_date ?? meal.date,
    calories_consumed: Number(meal.calories_consumed ?? 0),
    protein_consumed: Number(meal.protein_consumed ?? 0),
    carbs_consumed: Number(meal.carbs_consumed ?? 0),
    fat_consumed: Number(meal.fat_consumed ?? 0),
  };
}

function showError(message) {
  alert(message);
}

// Load Recipes
async function loadRecipes() {
  const result = await apiRequest("recipes");

  recipes = Array.isArray(result) ? result : result.recipes || [];

  const previousValue = mealRecipe.value;

  mealRecipe.replaceChildren();

  recipes.forEach((recipe) => {
    const option = document.createElement("option");
    option.value = recipe.recipe_id;
    option.textContent = recipe.name;
    mealRecipe.appendChild(option);
  });

  if (recipes.some((recipe) => String(recipe.recipe_id) === previousValue)) {
    mealRecipe.value = previousValue;
  }

  updateNutritionPreview();
}

// Load Daily Overview
async function loadDailyOverview() {
  const result = await apiRequest("overview", {
    params: {
      date: dietDate.value,
    },
  });

  // The overview data is nested inside result.data
  const overview = result.data || {};

  mealLogs = (overview.meals || []).map(normalizeMeal);
  nutritionTargets = overview.target || null;

  renderMeals();
  updateDailyNutrition(overview.totals || null);
  updateNutritionGoalsDisplay();
}

// Load Nutrition History
function getHistoryDateRange(period) {
  const end = new Date(`${dietDate.value}T00:00:00`);
  const start = new Date(end);

  if (period === "month") {
    start.setDate(start.getDate() - 29);
  } else {
    start.setDate(start.getDate() - 6);
  }

  const toDateString = (date) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");

    return `${year}-${month}-${day}`;
  };

  return {
    start_date: toDateString(start),
    end_date: toDateString(end),
  };
}

async function loadNutritionHistory() {
  if (!historyPeriod) return;

  const range = getHistoryDateRange(historyPeriod.value);

  const result = await apiRequest("history", {
    params: range,
  });

  const history = result.history || result;

  console.log("Nutrition history:", history);
  console.log("First day:", history[0]);

  renderNutritionChart(history);
  analyzeNutritionHistory(history);
}

function renderNutritionChart(history) {
  const chartElement = document.getElementById("history-chart");

  if (!chartElement) return;

  chartElement.replaceChildren();

  if (!Array.isArray(history) || history.length === 0) {
    const message = document.createElement("p");
    message.className = "chart-empty-message";
    message.textContent = "No nutrition history available for this period yet.";
    chartElement.appendChild(message);
    return;
  }

  // Get daily calorie values
  const dailyCalories = history.map((day) => ({
    date: day.log_date,
    calories: Number(
      day.total_calories ?? day.calories_consumed ?? day.calories ?? 0,
    ),
  }));

  const maxCalories = Math.max(...dailyCalories.map((day) => day.calories), 1);

  dailyCalories.forEach((day) => {
    const column = document.createElement("div");
    column.className = "chart-column";

    const value = document.createElement("span");
    value.className = "chart-value";
    value.textContent = Math.round(day.calories);

    const barWrapper = document.createElement("div");
    barWrapper.className = "chart-bar-wrapper";

    const bar = document.createElement("div");
    bar.className = "chart-bar";

    const height = (day.calories / maxCalories) * 150;
    bar.style.height = `${height}px`;

    bar.title = `${day.date}: ${Math.round(day.calories)} kcal`;

    const date = document.createElement("span");
    date.className = "chart-date";

    const dateOnly = String(day.date).substring(0, 10);
    const [year, month, dayNumber] = dateOnly.split("-").map(Number);

    const dateObject = new Date(year, month - 1, dayNumber);

    date.textContent = dateObject.toLocaleDateString("en-US", {
      month: "short",
      day: "numeric",
    });

    barWrapper.appendChild(bar);
    column.append(value, barWrapper, date);
    chartElement.appendChild(column);
  });
}

// Nutrition Goal Progress & Trend Analysis Algorithm
function analyzeNutritionHistory(history) {
  const summaryElement = getHistorySummaryElement();

  if (!Array.isArray(history) || history.length === 0) {
    summaryElement.textContent =
      "No nutrition history available for this period yet.";
    return;
  }

  // Step 1: Calculate total nutrition for the selected period
  const getDailyValue = (day, key) => {
    return Number(
      day[`total_${key}`] ?? day[`${key}_consumed`] ?? day[key] ?? 0,
    );
  };

  const totals = {
    calories: 0,
    protein: 0,
    carbs: 0,
    fat: 0,
  };

  history.forEach((day) => {
    totals.calories += getDailyValue(day, "calories");
    totals.protein += getDailyValue(day, "protein");
    totals.carbs += getDailyValue(day, "carbs");
    totals.fat += getDailyValue(day, "fat");
  });

  // Step 2: Calculate average daily nutrition
  const numberOfDays = history.length;

  const averages = {
    calories: totals.calories / numberOfDays,
    protein: totals.protein / numberOfDays,
    carbs: totals.carbs / numberOfDays,
    fat: totals.fat / numberOfDays,
  };

  const target = nutritionTargets;

  if (!target) {
    summaryElement.textContent =
      "Set a nutrition goal to analyze your progress.";
    return;
  }

  // Step 3: Calculate nutrition goal adherence
  const keys = ["calories", "protein", "carbs", "fat"];

  const adherence = keys.map((key) => {
    const dailyTarget = Number(target[key]) || 0;

    if (dailyTarget <= 0) return 0;

    const percentage = (averages[key] / dailyTarget) * 100;

    return percentage >= 90 && percentage <= 110 ? 1 : 0;
  });

  const adherenceRate =
    (adherence.reduce((sum, value) => sum + value, 0) / adherence.length) * 100;

  // Step 4: Classify average calorie intake
  const calorieTarget = Number(target.calories) || 0;

  const caloriePercentage =
    calorieTarget > 0 ? (averages.calories / calorieTarget) * 100 : 0;

  let status = "On Track";

  if (caloriePercentage < 90) {
    status = "Below Target";
  } else if (caloriePercentage > 110) {
    status = "Above Target";
  }

  // Step 5: Analyze calorie trends using days with meal logs
  const loggedDays = history.filter((day) => Number(day.meal_count) > 0);

  let trend = "Insufficient Data";
  let trendDescription =
    "Not enough recorded days to identify a calorie trend.";

  if (loggedDays.length >= 4) {
    const splitIndex = Math.floor(loggedDays.length / 2);

    const firstHalf = loggedDays.slice(0, splitIndex);
    const secondHalf = loggedDays.slice(splitIndex);

    const averageCalories = (days) =>
      days.reduce((sum, day) => sum + getDailyValue(day, "calories"), 0) /
      days.length;

    const firstAverage = averageCalories(firstHalf);
    const secondAverage = averageCalories(secondHalf);

    if (firstAverage > 0) {
      const percentageChange =
        ((secondAverage - firstAverage) / firstAverage) * 100;

      if (percentageChange > 5) {
        trend = "Increasing";
      } else if (percentageChange < -5) {
        trend = "Decreasing";
      } else {
        trend = "Stable";
      }

      trendDescription = `${trend} (${percentageChange > 0 ? "+" : ""}${formatNumber(percentageChange)}%)`;
    }
  }

  // Step 6: Display the analysis results
  summaryElement.replaceChildren();
  summaryElement.classList.add("history-summary-card");

  const heading = document.createElement("h3");
  heading.textContent = "Nutrition Progress";

  const metricsGrid = document.createElement("div");
  metricsGrid.className = "history-metrics-grid";

  const averageRow = createInfoRow(
    "Average daily calories",
    `${formatNumber(averages.calories)} kcal`,
    "The average calories recorded per day during the selected period, including days without meal logs.",
  );

  const adherenceRow = createInfoRow(
    "Nutrition goal adherence",
    `${formatNumber(adherenceRate)}%`,
    "The percentage of four nutrition metrics (calories, protein, carbs, and fat) whose average values are within 90% to 110% of their daily targets.",
  );

  const statusRow = createInfoRow(
    "Calorie status",
    status,
    "Compares your average daily calorie intake with your daily target. Below Target means less than 90%, On Track means 90% to 110%, and Above Target means more than 110%.",
  );

  const trendRow = createInfoRow(
    "Calorie trend",
    trendDescription,
    "Compares average calories between the first and second halves of days with meal logs. Increasing means calories rose by more than 5%, Decreasing means they fell by more than 5%, and Stable means the change was within 5%.",
  );

  metricsGrid.append(averageRow, adherenceRow, statusRow, trendRow);

  summaryElement.append(heading, metricsGrid);
}

function getHistorySummaryElement() {
  let element = document.getElementById("nutrition-history-summary");

  if (!element) {
    element = document.createElement("div");
    element.id = "nutrition-history-summary";
    element.className = "nutrition-history-summary";

    if (historyPeriod) {
      historyPeriod.insertAdjacentElement("afterend", element);
    }
  }

  return element;
}

// Nutrition Preview
function updateNutritionPreview() {
  const servings = Number(mealServings.value);

  const selectedRecipe = recipes.find(
    (recipe) => String(recipe.recipe_id) === mealRecipe.value,
  );

  if (!selectedRecipe || !Number.isFinite(servings) || servings <= 0) {
    previewCalories.textContent = "—";
    previewProtein.textContent = "—";
    previewCarbs.textContent = "—";
    previewFat.textContent = "—";
    return;
  }

  previewCalories.textContent = `${formatNumber(Number(selectedRecipe.calories) * servings)} kcal`;

  previewProtein.textContent = `${formatNumber(Number(selectedRecipe.protein) * servings)} g`;

  previewCarbs.textContent = `${formatNumber(Number(selectedRecipe.carbs) * servings)} g`;

  previewFat.textContent = `${formatNumber(Number(selectedRecipe.fat) * servings)} g`;
}

// Modal Functions
// Nutrition Goals Modal
function openGoalsModal() {
  goalCaloriesInput.value = nutritionTargets?.calories ?? "";
  goalProteinInput.value = nutritionTargets?.protein ?? "";
  goalCarbsInput.value = nutritionTargets?.carbs ?? "";
  goalFatInput.value = nutritionTargets?.fat ?? "";

  goalsModal.hidden = false;
  goalCaloriesInput.focus();
}

function closeGoalsModal() {
  goalsModal.hidden = true;
  goalsForm.reset();
}

editGoalsButton.addEventListener("click", openGoalsModal);

closeGoalsModalButton.addEventListener("click", closeGoalsModal);

cancelGoalsModalButton.addEventListener("click", closeGoalsModal);

goalsModal.addEventListener("click", (event) => {
  if (event.target === goalsModal) {
    closeGoalsModal();
  }
});

// Save Custom Nutrition Goals
goalsForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const targets = {
    calories: Number(goalCaloriesInput.value),
    protein: Number(goalProteinInput.value),
    carbs: Number(goalCarbsInput.value),
    fat: Number(goalFatInput.value),
  };

  if (
    !Number.isFinite(targets.calories) ||
    targets.calories <= 0 ||
    !Number.isFinite(targets.protein) ||
    targets.protein < 0 ||
    !Number.isFinite(targets.carbs) ||
    targets.carbs < 0 ||
    !Number.isFinite(targets.fat) ||
    targets.fat < 0
  ) {
    showError("Please enter valid nutrition targets.");
    return;
  }

  const saveButton = document.getElementById("save-goals-button");

  saveButton.disabled = true;

  try {
    await apiRequest("save_target", {
      method: "POST",
      body: {
        ...targets,
        effective_date: localDate,
      },
    });

    closeGoalsModal();

    // Reload daily nutrition and updated targets
    await loadDailyOverview();
    await loadNutritionHistory();

    alert("Nutrition goals updated successfully!");
  } catch (error) {
    showError(error.message);
  } finally {
    saveButton.disabled = false;
  }
});

function openAddModal() {
  editingMealId = null;
  mealForm.reset();

  modalTitle.textContent = "Add Meal";
  modalDescription.textContent = "Add a meal to your daily log.";

  mealServings.value = 1;
  mealDate.value = dietDate.value;

  updateNutritionPreview();

  mealModal.hidden = false;
  mealType.focus();
}

function openEditModal(meal) {
  editingMealId = meal.id;

  modalTitle.textContent = "Edit Meal";
  modalDescription.textContent = "Update your meal information.";

  mealType.value = meal.type;
  mealRecipe.value = meal.recipeId ?? "";
  mealServings.value = meal.servings;
  mealDate.value = meal.date;

  updateNutritionPreview();

  mealModal.hidden = false;
  mealType.focus();
}

function closeModal() {
  mealModal.hidden = true;
  mealForm.reset();
  editingMealId = null;
}

addMealButton.addEventListener("click", openAddModal);
closeModalButton.addEventListener("click", closeModal);
cancelModalButton.addEventListener("click", closeModal);

mealModal.addEventListener("click", (event) => {
  if (event.target === mealModal) {
    closeModal();
  }
});

document.addEventListener("keydown", (event) => {
  if (event.key !== "Escape") return;

  if (!mealModal.hidden) {
    closeModal();
  }

  if (!goalsModal.hidden) {
    closeGoalsModal();
  }
});

mealRecipe.addEventListener("change", updateNutritionPreview);
mealServings.addEventListener("input", updateNutritionPreview);

// Add or Update Meal
mealForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const servings = Number(mealServings.value);
  const recipeId = Number(mealRecipe.value);

  if (!Number.isFinite(servings) || servings <= 0) {
    showError("Please enter a valid number of servings.");
    return;
  }

  if (!recipeId) {
    showError("Please select a recipe.");
    return;
  }

  const mealData = {
    recipe_id: recipeId,
    meal_type: mealType.value,
    date: mealDate.value,
    servings,
  };

  const submitButton = mealForm.querySelector('button[type="submit"]');

  if (submitButton) submitButton.disabled = true;

  try {
    if (editingMealId !== null) {
      await apiRequest("update_meal", {
        method: "POST",
        body: {
          log_id: editingMealId,
          ...mealData,
        },
      });
    } else {
      await apiRequest("add_meal", {
        method: "POST",
        body: mealData,
      });
    }

    const savedDate = mealData.date;

    closeModal();

    // Show the date of the meal that was just saved
    dietDate.value = savedDate;
    updateMealSectionTitle();

    await loadDailyOverview();
    await loadNutritionHistory();
  } catch (error) {
    showError(error.message);
  } finally {
    if (submitButton) submitButton.disabled = false;
  }
});

// Render Meal Logs
function renderMeals() {
  mealList.replaceChildren();

  if (mealLogs.length === 0) {
    const emptyMessage = document.createElement("p");
    emptyMessage.className = "empty-meal-message";
    emptyMessage.textContent = "No meals recorded for this date yet.";

    mealList.appendChild(emptyMessage);
    return;
  }

  mealLogs.forEach((meal) => {
    const nutrition = getMealNutrition(meal);

    const card = document.createElement("div");
    card.className = "meal-card";
    card.dataset.id = meal.id;

    const heading = document.createElement("div");
    heading.className = "meal-card-heading";

    const typeHeading = document.createElement("h3");
    typeHeading.textContent = meal.type;

    const calories = document.createElement("span");
    calories.textContent = `${formatNumber(nutrition.calories)} kcal`;

    heading.append(typeHeading, calories);

    const item = document.createElement("div");
    item.className = "meal-item";

    const information = document.createElement("div");

    const recipeName = document.createElement("h4");
    recipeName.textContent = meal.recipe;

    const details = document.createElement("p");
    details.textContent =
      `${formatNumber(meal.servings)} servings · ` +
      `Protein ${formatNumber(nutrition.protein)}g · ` +
      `Carbs ${formatNumber(nutrition.carbs)}g · ` +
      `Fat ${formatNumber(nutrition.fat)}g`;

    information.append(recipeName, details);

    const actions = document.createElement("div");
    actions.className = "meal-actions";

    const editButton = document.createElement("button");
    editButton.type = "button";
    editButton.className = "edit-meal-button";
    editButton.textContent = "Edit";
    editButton.addEventListener("click", () => {
      openEditModal(meal);
    });

    const deleteButton = document.createElement("button");
    deleteButton.type = "button";
    deleteButton.className = "delete-meal-button";
    deleteButton.textContent = "Delete";
    deleteButton.addEventListener("click", () => {
      deleteMeal(meal.id);
    });

    actions.append(editButton, deleteButton);
    item.append(information, actions);
    card.append(heading, item);

    mealList.appendChild(card);
  });
}

// Delete Meal
async function deleteMeal(id) {
  const confirmed = confirm("Are you sure you want to delete this meal?");

  if (!confirmed) return;

  try {
    await apiRequest("delete_meal", {
      method: "POST",
      body: {
        log_id: id,
      },
    });

    await loadDailyOverview();
    await loadNutritionHistory();
  } catch (error) {
    showError(error.message);
  }
}

// Display Nutrition Goals
function updateNutritionGoalsDisplay() {
  if (!nutritionTargets) {
    goalCaloriesDisplay.textContent = "Not set";
    goalProteinDisplay.textContent = "Not set";
    goalCarbsDisplay.textContent = "Not set";
    goalFatDisplay.textContent = "Not set";
    return;
  }

  goalCaloriesDisplay.textContent = `${formatNumber(nutritionTargets.calories)} kcal`;

  goalProteinDisplay.textContent = `${formatNumber(nutritionTargets.protein)} g`;

  goalCarbsDisplay.textContent = `${formatNumber(nutritionTargets.carbs)} g`;

  goalFatDisplay.textContent = `${formatNumber(nutritionTargets.fat)} g`;
}

// Update Daily Nutrition Overview
function updateDailyNutrition(serverTotals = null) {
  const dailyTotals = {
    calories: Number(serverTotals?.calories ?? 0),
    protein: Number(serverTotals?.protein ?? 0),
    carbs: Number(serverTotals?.carbs ?? 0),
    fat: Number(serverTotals?.fat ?? 0),
  };

  // Use the meal snapshots if the API does not return totals.
  if (!serverTotals) {
    mealLogs.forEach((meal) => {
      const nutrition = getMealNutrition(meal);

      dailyTotals.calories += nutrition.calories;
      dailyTotals.protein += nutrition.protein;
      dailyTotals.carbs += nutrition.carbs;
      dailyTotals.fat += nutrition.fat;
    });
  }

  const keys = ["calories", "protein", "carbs", "fat"];
  const cards = document.querySelectorAll(".nutrition-card");

  keys.forEach((key, index) => {
    const card = cards[index];
    if (!card) return;

    const total = dailyTotals[key];
    const target = Number(nutritionTargets?.[key] ?? 0);

    const value = card.querySelector(".nutrition-value");
    const targetText = card.querySelector(".nutrition-target");
    const remainingText = card.querySelector(".nutrition-remaining");
    const progressFill = card.querySelector(".progress-fill");

    const unit = key === "calories" ? "kcal" : "g";

    if (value) {
      value.textContent = `${formatNumber(total)} ${unit}`;
    }

    if (targetText) {
      targetText.textContent =
        target > 0
          ? `Daily Goal: ${formatNumber(target)} ${unit}`
          : "Daily Goal: Not set";
    }

    if (remainingText) {
      if (target <= 0) {
        remainingText.textContent = "Set a nutrition goal";
      } else if (total > target) {
        remainingText.innerHTML = `<strong class="nutrition-remaining-value over-goal">${formatNumber(total - target)}${unit} over goal</strong>`;
      } else {
        remainingText.innerHTML = `<strong class="nutrition-remaining-value">${formatNumber(target - total)}${unit} remaining</strong>`;
      }
    }

    if (progressFill) {
      const percentage = target > 0 ? Math.min((total / target) * 100, 100) : 0;

      progressFill.style.width = `${percentage}%`;
    }
  });
}

// Date and History Events
dietDate.addEventListener("change", async () => {
  updateMealSectionTitle();

  try {
    await loadDailyOverview();
    await loadNutritionHistory();
  } catch (error) {
    showError(error.message);
  }
});

// Previous Day
if (prevDayButton) {
  prevDayButton.addEventListener("click", () => {
    changeDietDate(-1);
  });
}

// Next Day
if (nextDayButton) {
  nextDayButton.addEventListener("click", () => {
    changeDietDate(1);
  });
}

if (historyPeriod) {
  historyPeriod.addEventListener("change", async () => {
    try {
      await loadNutritionHistory();
    } catch (error) {
      showError(error.message);
    }
  });
}

// Initialize Page
async function initializeDietTracking() {
  try {
    await loadRecipes();

    try {
      await loadUserProfile();
    } catch (error) {
      showError("Could not load your nutrition profile: " + error.message);
    }

    await loadDailyOverview();
    await loadNutritionHistory();
    updateMealSectionTitle();
  } catch (error) {
    showError(error.message);
  }
}

initializeDietTracking();
