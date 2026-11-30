<?php

require_once __DIR__ . '/../../app/controllers/AuthController.php';

$auth = new AuthController();

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $result = $auth->login($email, $password);

    if ($result['success']) {
        header('Location: /pages/dashboard.php');
        exit;
    } else {
        $errorMessage = $result['message'];
    }
}

require_once __DIR__ . '/../nav/header.php';

?>

<section class="auth-container">
    <div class="auth-card">

        <div class="auth-heading">
            <h1>Welcome Back!</h1>
            <p>Log in to continue to Myet.</p>
        </div>

        <?php if ($errorMessage): ?>
            <div class="auth-message error">
                <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>

        <form action="/pages/login.php" method="POST">

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>

                    <button type="button" class="toggle-password" id="toggle-password">
                        Show
                    </button>
                </div>
            </div>

            <div class="forgot-password">
                <a href="/pages/forgot-password.php">
                    Forgot password?
                </a>
            </div>

            <button type="submit" class="auth-button">
                Log In
            </button>

        </form>

        <p class="auth-switch">
            Don't have an account?
            <a href="/pages/register.php">Sign Up</a>
        </p>

    </div>
</section>

<script type="module">
    const toggleButton = document.getElementById("toggle-password");

    toggleButton.addEventListener("click", () => {
        const input = document.getElementById("password");

        if (input.type === "password") {
            input.type = "text";
            toggleButton.textContent = "Hide";
        } else {
            input.type = "password";
            toggleButton.textContent = "Show";
        }
    });
</script>

<?php require_once __DIR__ . '/../nav/footer.php'; ?>