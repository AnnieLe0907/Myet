<?php

/**
 * Handle user authentication, including registration, login, logout,
 * and password reset with email and password validation.
 */

require_once __DIR__ . '/../models/User.php';

class AuthController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // Reset password
    public function resetPassword($email, $password, $confirmPassword)
    {
        $email = trim($email);

        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ];
        }

        // Validate password
        if (strlen($password) < 8) {
            return [
                'success' => false,
                'message' => 'Password must be at least 8 characters.'
            ];
        }

        if ($password !== $confirmPassword) {
            return [
                'success' => false,
                'message' => 'Passwords do not match.'
            ];
        }

        try {
            // Find the account
            $user = $this->userModel->findByEmail($email);

            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'No account was found with this email.'
                ];
            }

            if (empty($user['backup_email'])) {
                return [
                    'success' => false,
                    'message' => 'This account does not have a backup email. Please contact support for assistance.'
                ];
            }

            if (!$user['backup_email_verified']) {
                return [
                    'success' => false,
                    'message' => 'Your backup email has not been verified. Please contact support for assistance.'
                ];
            }

            // Hash the new password
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Update password
            $this->userModel->updatePassword(
                $user['user_id'],
                $passwordHash
            );

            return [
                'success' => true,
                'message' => 'Your password has been reset successfully. You can now log in.'
            ];

        } catch (PDOException $e) {
            error_log('Password reset error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Something went wrong. Please try again.'
            ];
        }
    }

    // Register a new user
    public function register(
        $email,
        $password,
        $confirmPassword,
        $backupEmail = ''
    ) {
        $email = trim($email);
        $backupEmail = trim($backupEmail);

        // Validate primary email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ];
        }

        // Validate backup email if provided
        if (
            $backupEmail !== '' &&
            !filter_var($backupEmail, FILTER_VALIDATE_EMAIL)
        ) {
            return [
                'success' => false,
                'message' => 'Please enter a valid backup email address.'
            ];
        }

        // Validate password length
        if (strlen($password) < 8) {
            return [
                'success' => false,
                'message' => 'Password must be at least 8 characters.'
            ];
        }

        // Check password confirmation
        if ($password !== $confirmPassword) {
            return [
                'success' => false,
                'message' => 'Passwords do not match.'
            ];
        }

        try {
            // Check whether the primary email already exists
            if ($this->userModel->emailExists($email)) {
                return [
                    'success' => false,
                    'message' => 'This email is already registered.'
                ];
            }

            // Check whether the backup email is already in use
            if (
                $backupEmail !== '' &&
                $this->userModel->backupEmailExists($backupEmail)
            ) {
                return [
                    'success' => false,
                    'message' => 'This backup email is already in use.'
                ];
            }

            // Hash password before storing it
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Create new user
            $this->userModel->create(
                $email,
                $backupEmail !== '' ? $backupEmail : null,
                $passwordHash
            );

            return [
                'success' => true,
                'message' => 'Account created successfully!'
            ];

        } catch (PDOException $e) {
            error_log('Registration error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to create your account. Please try again.'
            ];
        }
    }

    // Log in an existing user
    public function login($email, $password)
    {
        $email = trim($email);

        try {
            // Find user by email
            $user = $this->userModel->findByEmail($email);

            // Verify password
            if (
                !$user ||
                !password_verify($password, $user['password_hash'])
            ) {
                return [
                    'success' => false,
                    'message' => 'Invalid email or password.'
                ];
            }

            // Prevent session fixation
            session_regenerate_id(true);

            // Store user information in session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['email'] = $user['email'];

            return [
                'success' => true,
                'message' => 'Login successful!'
            ];

        } catch (PDOException $e) {
            error_log('Login error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Unable to log in. Please try again.'
            ];
        }
    }

    // Log out the current user
    public function logout()
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}
