<?php

require_once 'config.php';
require_once 'includes/storage.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!hasValidCsrfToken()) {
        flashMessage('error', 'Your session expired. Please try signing in again.');
        header('Location: index.php');
        exit();
    }

    $username = $_POST["username"] ?? "";
    $password = $_POST["password"] ?? "";

    $attempts = $_SESSION['login_attempts'] ?? [];
    $recentAttempts = array_filter($attempts, function($attemptTime) {
        return $attemptTime > time() - 900;
    });

    if (count($recentAttempts) >= 5) {
        flashMessage('error', 'Too many sign-in attempts. Please wait 15 minutes and try again.');
    } elseif (authenticateAdmin($username, $password)) {
        session_regenerate_id(true);

        $_SESSION["admin"] = true;
        $_SESSION['username'] = ADMIN_USERNAME;
        $_SESSION['login_attempts'] = [];
        flashMessage('success', 'Logged in as admin.');
        auditEvent('login');

    } else {

        unset($_SESSION["admin"]);
        $_SESSION['login_attempts'] = array_values($recentAttempts);
        $_SESSION['login_attempts'][] = time();
        flashMessage('error', 'Invalid admin username or password.');
    }

    $redirect = $_POST["redirect"] ?? "index.php";

    if (strpos($redirect, "/HomeWeb/") === 0) {
        header("Location: " . $redirect);
    } else {
        header("Location: index.php");
    }

    exit();
}
