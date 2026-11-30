<?php

require_once __DIR__ . '/../../app/controllers/AuthController.php';

$auth = new AuthController();

$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $backupEmail = $_POST['backup_email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $result = $auth->register(
        $email,
        $password,
        $confirmPassword,
        $backupEmail
    );

    if ($result['success']) {
        $successMessage = $result['message'];
    } else {
        $errorMessage = $result['message'];
    }
}

require_once __DIR__ . '/../nav/header.php';

?>

<section class="auth-container">
    <div class="auth-card">

        <div class="auth-heading">
            <h1>Create an Account</h1>
            <p>Join Myet and start your healthy journey!</p>
        </div>

        <?php if ($errorMessage): ?>
            <div class="auth-message error">
                <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($successMessage): ?>

            <div class="auth-message success">
                <?= htmlspecialchars($successMessage) ?>
                <p>
                    <a href="/pages/login.php">
                        Log in to your account
                    </a>
                </p>
            </div>

        <?php else: ?>

            <form action="/pages/register.php" method="POST">

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="backup-email">
                        Backup Email (Optional)
                    </label>

                    <input type="email" id="backup-email" name="backup_email" placeholder="Enter a backup email"
                        value="<?= htmlspecialchars($_POST['backup_email'] ?? '') ?>">

                    <small>
                        Add a secondary email to help recover your account
                        in the future.
                    </small>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" placeholder="Create a password" minlength="8"
                            required>

                        <button type="button" class="toggle-password" id="toggle-password">
                            Show
                        </button>
                    </div>

                    <small>Must be at least 8 characters.</small>
                </div>

                <div class="form-group">
                    <label for="confirm-password">
                        Confirm Password
                    </label>

                    <div class="password-wrapper">
                        <input type="password" id="confirm-password" name="confirm_password"
                            placeholder="Confirm your password" minlength="8" required>

                        <button type="button" class="toggle-password" id="toggle-confirm-password">
                            Show
                        </button>
                    </div>
                </div>

                <button type="submit" class="auth-button">
                    Sign Up
                </button>

            </form>

        <?php endif; ?>

        <p class="auth-switch">
            Already have an account?
            <a href="/pages/login.php">Log In</a>
        </p>

    </div>
</section>

<script type="module">
    function setupPasswordToggle(buttonId, inputId) {
        const toggleButton = document.getElementById(buttonId);
        const input = document.getElementById(inputId);

        toggleButton.addEventListener("click", () => {
            if (input.type === "password") {
                input.type = "text";
                toggleButton.textContent = "Hide";
            } else {
                input.type = "password";
                toggleButton.textContent = "Show";
            }
        });
    }

    setupPasswordToggle("toggle-password", "password");
    setupPasswordToggle("toggle-confirm-password", "confirm-password");
</script>

<?php require_once __DIR__ . '/../nav/footer.php'; ?>