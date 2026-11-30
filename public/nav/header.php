<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['SCRIPT_NAME']);

$navItems = [
    'dashboard.php' => ['label' => 'Home', 'url' => '/pages/dashboard.php'],
    'recipes.php' => ['label' => 'Recipes', 'url' => '/pages/recipes.php'],
    'pantry.php' => ['label' => 'Pantry', 'url' => '/pages/pantry.php'],
    'diet-tracking.php' => ['label' => 'Diet Tracking', 'url' => '/pages/diet-tracking.php'],
    'my-recipes.php' => ['label' => 'My Recipes', 'url' => '/pages/my-recipes.php']
];

?>

<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);

$navItems = [
    'dashboard.php' => ['label' => 'Home', 'url' => '/pages/dashboard.php'],
    'recipes.php' => ['label' => 'Recipes', 'url' => '/pages/recipes.php'],
    'pantry.php' => ['label' => 'Pantry', 'url' => '/pages/pantry.php'],
    'diet-tracking.php' => ['label' => 'Diet Tracking', 'url' => '/pages/diet-tracking.php'],
    'my-recipes.php' => ['label' => 'My Recipes', 'url' => '/pages/my-recipes.php']
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Myet - My Diet, My Kitchen, My Way</title>

    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/navbar.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Agrave+Pro:wght@100..700&family=Oswald:wght@200..700&family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Quicksand:wght@300..700&family=Special+Gothic+Condensed+One&display=swap"
        rel="stylesheet">
</head>

<body>

    <header class="site-header">
        <div class="navbar-container">

            <a href="/pages/dashboard.php" class="logo">
                Myet
            </a>

            <nav class="main-nav">
                <?php foreach ($navItems as $file => $item): ?>
                    <a href="<?= htmlspecialchars($item['url']) ?>" class="<?= $currentPage === $file ? 'active' : '' ?>">
                        <?= htmlspecialchars($item['label']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- Switch to Home if is at login page -->
            <!-- Authentication Links -->
            <div class="auth-links">

                <?php if (isset($_SESSION['user_id'])): ?>

                    <span class="user-email">
                        <?= htmlspecialchars($_SESSION['email']) ?>
                    </span>

                    <a href="/pages/logout.php" class="login-link">
                        Log Out
                    </a>

                <?php else: ?>

                    <a href="/pages/login.php" class="login-link">
                        Log In
                    </a>

                    <a href="/pages/register.php" class="signup-link">
                        Sign Up
                    </a>

                <?php endif; ?>

            </div>

        </div>
    </header>