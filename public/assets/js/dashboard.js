import { api } from "./api.js";

// Call Pantry API, get alert list, calculate expiration date, display alert

const ALERT_API = "/api/pantry.php?action=alerts";

const alertList = document.getElementById("dashboard-alert-list");

// Format expiration date into a readable message
function getExpirationMessage(expirationDate) {
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  const expiration = new Date(expirationDate + "T00:00:00");

  const difference = Math.round((expiration - today) / (1000 * 60 * 60 * 24));

  if (difference < 0) {
    const daysAgo = Math.abs(difference);

    return daysAgo === 1 ? "Expired yesterday" : `Expired ${daysAgo} days ago`;
  }

  if (difference === 0) {
    return "Expires today";
  }

  if (difference === 1) {
    return "Expires tomorrow";
  }

  return `Expires in ${difference} days`;
}

// Display pantry alerts
function renderAlerts(alerts) {
  alertList.innerHTML = "";

  if (alerts.length === 0) {
    const message = document.createElement("p");
    message.textContent =
      "No pantry alerts. Your ingredients are looking good!";

    alertList.appendChild(message);
    return;
  }

  alerts.forEach((item) => {
    const alertItem = document.createElement("div");

    const isExpired = item.expiration_status === "EXPIRED";

    alertItem.className = isExpired
      ? "alert-item expired"
      : "alert-item expiring";

    const ingredientName = document.createElement("span");
    ingredientName.textContent = item.ingredient_name;

    const expirationMessage = document.createElement("span");
    expirationMessage.textContent = getExpirationMessage(item.expiration_date);

    alertItem.append(ingredientName, expirationMessage);

    alertList.appendChild(alertItem);
  });
}

// Load alerts from the Pantry API
async function loadDashboardAlerts() {
  try {
    const result = await api.get(ALERT_API);

    renderAlerts(result.alerts);
  } catch (error) {
    // User is not logged in
    if (error.status === 401) {
      alertList.innerHTML = "";

      const message = document.createElement("p");
      message.textContent = "Log in to view your pantry alerts. ";

      const loginLink = document.createElement("a");
      loginLink.href = "/pages/login.php";
      loginLink.textContent = "Log in";

      message.appendChild(loginLink);
      alertList.appendChild(message);

      return;
    }

    console.error("Dashboard alerts error:", error);

    alertList.textContent =
      "Unable to load pantry alerts. Please try again later.";
  }
}

// Initialize Dashboard
loadDashboardAlerts();
