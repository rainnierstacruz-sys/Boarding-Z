<?php
// config/session.php - Session management helpers

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user role
 */
function getUserRole() {
    return $_SESSION['role'] ?? 'user';
}

/**
 * Get current user ID
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin($redirect = 'user/login.php') {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: $redirect");
        exit();
    }
}

/**
 * Require admin role
 */
function requireAdmin($redirect = 'admin/login.php') {
    if (!isLoggedIn() || getUserRole() !== 'admin') {
        header("Location: $redirect");
        exit();
    }
}

/**
 * Regenerate session ID for security
 */
function regenerateSession() {
    session_regenerate_id(true);
}

