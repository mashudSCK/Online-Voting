<?php
/**
 * Session Management
 * SKSU Online Voting System
 */

require_once __DIR__ . '/app.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session timeout (30 minutes)
define('SESSION_TIMEOUT', 1800);

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Check session timeout
 */
function checkSessionTimeout() {
    if (isset($_SESSION['last_activity'])) {
        $elapsed = time() - $_SESSION['last_activity'];
        if ($elapsed > SESSION_TIMEOUT) {
            destroySession();
            return false;
        }
    }
    $_SESSION['last_activity'] = time();
    return true;
}

/**
 * Require login
 */
function requireLogin() {
    if (!isLoggedIn() || !checkSessionTimeout()) {
        header('Location: ' . app_url('/login.php'));
        exit();
    }
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header('Location: ' . app_url('/index.php'));
        exit();
    }
}

/**
 * Destroy session and logout
 */
function destroySession() {
    $_SESSION = [];
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    session_destroy();
}

/**
 * Set user session
 */
function setUserSession($user) {
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['organization_id'] = $user['organization_id'];
    $_SESSION['student_id'] = $user['student_id'] ?? null;
    $_SESSION['campus'] = $user['campus'] ?? null;
    $_SESSION['last_activity'] = time();
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user organization ID
 */
function getCurrentUserOrgId() {
    return $_SESSION['organization_id'] ?? null;
}

/**
 * Get current user campus
 */
function getCurrentUserCampus() {
    return $_SESSION['campus'] ?? null;
}

