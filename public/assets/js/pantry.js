import { api } from "./api.js";

const API_URL = "/api/pantry.php";

// Form elements
const pantryForm = document.getElementById("pantry-form");
const formTitle = document.getElementById("pantry-form-title");
const formDescription = document.getElementById("pantry-form-description");

const ingredientName = document.getElementById("ingredient-name");
const quantity = document.getElementById("quantity");
const unit = document.getElementById("unit");
const purchaseDate = document.getElementById("purchase-date");
const expirationDate = document.getElementById("expiration-date");

const submitButton = document.getElementById("pantry-submit-button");
const cancelButton = document.getElementById("pantry-cancel-button");

const pantryTableBody = document.getElementById("pantry-table-body");
const pantryMessage = document.getElementById("pantry-message");

// Overview elements
const totalIngredients = document.getElementById("total-ingredients");
const expiringSoonCount = document.getElementById("expiring-soon-count");
const expiredCount = document.getElementById("expired-count");

let editingPantryId = null;

// Send request to Pantry API
async function pantryRequest(url, options = {}) {
  const requestOptions = { ...options };

  // Convert JSON string into an object for the central API client
  if (typeof requestOptions.body === "string") {
    requestOptions.body = JSON.parse(requestOptions.body);
  }

  const result = await api.request(url, requestOptions);

  if (!result.success) {
    throw new Error(result.message || "Something went wrong.");
  }

  return result;
}

// Display a message to the user
function showMessage(message, isError = false) {
  pantryMessage.textContent = message;
  pantryMessage.style.color = isError ? "#b42318" : "#467344";
}

// Format a date for display
function formatDate(dateString) {
  if (!dateString) {
    return "Not specified";
  }

  // Add local time to avoid UTC date shifting
  const date = new Date(dateString + "T00:00:00");

  return date.toLocaleDateString("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
  });
}

// Load available ingredients into the dropdown
async function loadIngredients() {
  try {
    const result = await pantryRequest(`${API_URL}?action=ingredients`);

    ingredientName.innerHTML = '<option value="">Select ingredient</option>';

    result.ingredients.forEach((ingredient) => {
      const option = document.createElement("option");

      option.value = ingredient.ingredient_id;

      option.textContent =
        ingredient.ingredient_type === "personal"
          ? `⭐ ${ingredient.name}`
          : ingredient.name;

      ingredientName.appendChild(option);
    });
  } catch (error) {
    ingredientName.innerHTML =
      '<option value="">Unable to load ingredients</option>';

    showMessage(error.message, true);
  }
}

// Load pantry items from the database
async function loadPantry() {
  pantryTableBody.innerHTML = `
        <tr>
            <td colspan="6">Loading pantry...</td>
        </tr>
    `;

  try {
    const result = await pantryRequest(API_URL);

    renderPantry(result.pantry);
  } catch (error) {
    pantryTableBody.innerHTML = `
            <tr>
                <td colspan="6">Unable to load pantry items.</td>
            </tr>
        `;

    showMessage(error.message, true);
  }
}

// Render pantry items in the table
function renderPantry(items) {
  pantryTableBody.innerHTML = "";

  if (items.length === 0) {
    pantryTableBody.innerHTML = `
            <tr>
                <td colspan="6">Your pantry is empty. Add an ingredient to get started!</td>
            </tr>
        `;
  }

  items.forEach((item) => {
    const row = document.createElement("tr");

    // Store database values for editing
    row.dataset.pantryId = item.pantry_id;
    row.dataset.ingredientId = item.ingredient_id;
    row.dataset.quantity = item.quantity;
    row.dataset.unit = item.unit;
    row.dataset.purchaseDate = item.purchase_date || "";
    row.dataset.expirationDate = item.expiration_date || "";

    const status = item.expiration_status || "UNKNOWN";

    const statusClass =
      {
        FRESH: "fresh",
        "EXPIRING SOON": "expiring-soon",
        EXPIRED: "expired",
      }[status] || "";

    const statusLabel =
      {
        FRESH: "Fresh",
        "EXPIRING SOON": "Expiring Soon",
        EXPIRED: "Expired",
        "NO EXPIRATION DATE": "No Expiration Date",
        UNKNOWN: "Unknown",
      }[status] || "Unknown";

    // Use textContent for user/database text to avoid HTML injection
    const ingredientCell = document.createElement("td");

    ingredientCell.textContent =
      item.ingredient_type === "personal"
        ? `⭐ ${item.ingredient_name}`
        : item.ingredient_name;

    const quantityCell = document.createElement("td");
    quantityCell.textContent = `${item.quantity} ${item.unit}`;

    const purchaseCell = document.createElement("td");
    purchaseCell.textContent = formatDate(item.purchase_date);

    const expirationCell = document.createElement("td");
    expirationCell.textContent = formatDate(item.expiration_date);

    const statusCell = document.createElement("td");
    const statusBadge = document.createElement("span");

    statusBadge.className = `pantry-status ${statusClass}`.trim();
    statusBadge.textContent = statusLabel;

    statusCell.appendChild(statusBadge);

    const actionsCell = document.createElement("td");
    actionsCell.className = "pantry-actions";

    const editButton = document.createElement("button");
    editButton.type = "button";
    editButton.className = "edit-button";
    editButton.textContent = "Edit";

    const deleteButton = document.createElement("button");
    deleteButton.type = "button";
    deleteButton.className = "delete-button";
    deleteButton.textContent = "Delete";

    actionsCell.append(editButton, deleteButton);

    row.append(
      ingredientCell,
      quantityCell,
      purchaseCell,
      expirationCell,
      statusCell,
      actionsCell,
    );

    pantryTableBody.appendChild(row);
  });

  updateOverview(items);
}

// Update pantry statistics
function updateOverview(items) {
  totalIngredients.textContent = items.length;

  expiringSoonCount.textContent = items.filter(
    (item) => item.expiration_status === "EXPIRING SOON",
  ).length;

  expiredCount.textContent = items.filter(
    (item) => item.expiration_status === "EXPIRED",
  ).length;
}

// Enter edit mode
function editPantryItem(row) {
  editingPantryId = row.dataset.pantryId;

  ingredientName.value = row.dataset.ingredientId;
  quantity.value = row.dataset.quantity;
  unit.value = row.dataset.unit;
  purchaseDate.value = row.dataset.purchaseDate;
  expirationDate.value = row.dataset.expirationDate;

  formTitle.textContent = "Edit Ingredient";
  formDescription.textContent = "Update your ingredient information.";

  submitButton.textContent = "Save Changes";
  cancelButton.hidden = false;

  showMessage("");

  document.getElementById("pantry-form-section").scrollIntoView({
    behavior: "smooth",
  });
}

// Reset the form
function resetForm() {
  pantryForm.reset();

  editingPantryId = null;

  formTitle.textContent = "Add Ingredient";
  formDescription.textContent = "Add a new ingredient to your pantry.";

  submitButton.textContent = "+ Add Ingredient";
  cancelButton.hidden = true;

  showMessage("");
}

// Handle Edit and Delete buttons
pantryTableBody.addEventListener("click", async (event) => {
  const button = event.target.closest("button");

  if (!button) {
    return;
  }

  const row = button.closest("tr");

  if (!row) {
    return;
  }

  // Edit an existing pantry item
  if (button.classList.contains("edit-button")) {
    editPantryItem(row);
    return;
  }

  // Delete a pantry item
  if (button.classList.contains("delete-button")) {
    const pantryId = row.dataset.pantryId;

    const confirmed = confirm(
      "Are you sure you want to delete this ingredient?",
    );

    if (!confirmed) {
      return;
    }

    try {
      const result = await pantryRequest(API_URL, {
        method: "DELETE",
        body: JSON.stringify({
          pantry_id: pantryId,
        }),
      });

      showMessage(result.message);
      await loadPantry();

      if (editingPantryId === pantryId) {
        resetForm();
      }
    } catch (error) {
      showMessage(error.message, true);
    }
  }
});

// Add or update a pantry item
pantryForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  // At least one date is required
  if (!purchaseDate.value && !expirationDate.value) {
    showMessage(
      "Please enter at least a purchase date or expiration date.",
      true,
    );
    return;
  }

  const formData = {
    ingredient_id: ingredientName.value,
    quantity: quantity.value,
    unit: unit.value,
    purchase_date: purchaseDate.value,
    expiration_date: expirationDate.value,
  };

  try {
    submitButton.disabled = true;

    let result;

    if (editingPantryId) {
      // Update an existing pantry item
      result = await pantryRequest(API_URL, {
        method: "PUT",
        body: JSON.stringify({
          pantry_id: editingPantryId,
          ...formData,
        }),
      });
    } else {
      // Add a new pantry item
      result = await pantryRequest(API_URL, {
        method: "POST",
        body: JSON.stringify(formData),
      });
    }

    resetForm();
    showMessage(result.message);

    await loadPantry();
  } catch (error) {
    showMessage(error.message, true);
  } finally {
    submitButton.disabled = false;
  }
});

// Cancel editing
cancelButton.addEventListener("click", resetForm);

// Initialize Pantry page
async function initializePantry() {
  await loadIngredients();
  await loadPantry();
}

initializePantry();
