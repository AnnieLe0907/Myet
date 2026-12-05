# Myet – My Diet, My Kitchen, My Way

## 1. Project Overview

**Myet** is a web application designed to help users manage their pantry, discover recipes, and track their daily nutrition.

The application aims to reduce food waste and simplify meal planning by helping users make better use of ingredients they already have while maintaining a balanced diet.

## 2. Features

- **Dashboard:** Provides an overview of pantry information and alerts users about ingredients approaching their expiration dates.
- **Pantry Management:** Allows users to manage their ingredients and track expiration dates.
- **Recipe Discovery:** Helps users find recipes based on recipe names, available ingredients, and estimated cooking time.
- **My Recipes:** Allows registered users to create, view, edit, and delete their own recipes.
- **Diet Tracking:** Tracks daily meals, calorie intake, and macronutrients (protein, carbohydrates, and fat).
- **Nutrition Goals:** Calculates personalized daily nutrition targets based on user profile information and fitness goals.

## 3. Technologies

| Category | Technologies |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Database | PostgreSQL 16 |
| Development Environment | Docker, Docker Compose |
| Web Server | Apache |
| Development Tools | Visual Studio Code, Git, GitHub |

## 4. Requirements

Before running the application, make sure the following tools are installed:

- Docker Desktop
- Docker Compose
- Git
- A modern web browser

## 5. Installation and Setup

### Step 1: Clone the Repository

Clone the project from GitHub:

```bash
git clone https://github.com/AnnieLe0907/Myet.git
```

Navigate to the project directory:

```bash
cd Myet
```

### Step 2: Configure Environment Variables

Configure the database connection settings required by the application.

Make sure the `DATABASE_URL` environment variable is properly configured in the Docker environment.

Do not commit files containing database credentials or other sensitive information to GitHub.

### Step 3: Build and Run the Application

Run the following command from the project root directory:

```bash
docker compose up --build
```

Docker Compose will build the application containers and start the web server and PostgreSQL database.

### Step 4: Access the Application

Open a web browser and visit:

```text
http://localhost:8080
```

To stop the application, run:

```bash
docker compose down
```

**Note:** Database initialization requires the project's `schema.sql` and `seed.sql` files. Follow the database initialization configuration in Docker Compose when setting up the database for the first time.

## 6. Database Structure

Myet uses PostgreSQL to store application data.

The database includes the following main tables:

| Table | Description |
|---|---|
| users | Stores user account and profile information. |
| ingredients | Stores available ingredients. |
| recipes | Stores public and user-created recipes. |
| recipe_ingredients | Connects recipes with their ingredients. |
| pantry | Stores users' pantry ingredients and expiration dates. |
| nutrition_targets | Stores users' daily nutrition goals. |
| meal_logs | Records meals and daily nutrition consumption. |

The database schema is defined in `schema.sql`, while `seed.sql` provides initial ingredient and recipe data.

## 7. Project Structure

```text
Myet/
│
├── app/
│   ├── controllers/       # Handles application requests and logic
│   ├── models/            # Database operations and data management
│   ├── services/          # Shared application services
│   └── database.php       # Database connection
│
├── public/
│   ├── api/               # API endpoints
│   ├── assets/
│   │   ├── css/           # Stylesheets
│   │   └── js/            # JavaScript files
│   ├── pages/             # Application pages
│   └── index.php          # Application entry point
│
├── schema.sql             # Database schema
├── seed.sql               # Initial database data
├── Dockerfile
├── docker-compose.yml
├── render.yaml
└── README.md
```

## 8. Usage

1. Register an account or log in.
2. Add ingredients to your pantry and manage their expiration dates.
3. Explore recipes based on available ingredients.
4. Create and manage your own recipes.
5. Log meals and monitor daily calorie and macronutrient intake.
6. Set nutrition goals and track your progress.

## 9. Known Limitations

- **Password Reset:** The password reset functionality currently lacks email-based identity verification. It is intended for demonstration purposes and should not be used for real user accounts until a secure email verification process is implemented.

---

**Myet – My Diet, My Kitchen, My Way.**
