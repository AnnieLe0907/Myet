<?php

// Start session if it has not been started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect users who are not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /pages/login.php');
    exit;
}
