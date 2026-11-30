<?php
require_once __DIR__ . '/../../app/controllers/AuthController.php';

$auth = new AuthController();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $result = $auth->resetPassword(
        $email,
        $password,
        $confirmPassword
    );

    $message = $result['message'];
    $messageType = $result['success'] ? 'success' : 'error';
}

require_once __DIR__ . '/../nav/header.php';
?>

<main class="auth-container">
    <div class="auth-card">
        <h2>Forgot Password?</h2>

        <p>
            Enter your registered email and choose a new password.
        </p>

        <?php if ($message): ?>
            <div class="message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Registered Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label for="password">New Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    required
                >
            </div>

            <button type="submit" class="auth-button">
                Reset Password
            </button>
        </form>

        <p class="auth-link">
            Remember your password?
            <a href="/pages/login.php">Back to Login</a>
        </p>
    </div>
</main>

<?php require_once __DIR__ . '/../nav/footer.php'; ?>
