<?php
/**
 * General Helper Functions
 * SKSU Online Voting System
 */

require_once __DIR__ . '/app.php';

/**
 * Sanitize input
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Format datetime for display
 */
function formatDateTime($datetime) {
    return date('F j, Y g:i A', strtotime($datetime));
}

/**
 * Format date for display
 */
function formatDate($date) {
    return date('F j, Y', strtotime($date));
}

/**
 * Check if election is active
 */
function isElectionActive($startDatetime, $endDatetime) {
    $now = date('Y-m-d H:i:s');
    return ($now >= $startDatetime && $now <= $endDatetime);
}

/**
 * Check if election is upcoming
 */
function isElectionUpcoming($startDatetime) {
    $now = date('Y-m-d H:i:s');
    return ($now < $startDatetime);
}

/**
 * Check if election is closed
 */
function isElectionClosed($endDatetime) {
    $now = date('Y-m-d H:i:s');
    return ($now > $endDatetime);
}

/**
 * Get election status
 */
function getElectionStatus($startDatetime, $endDatetime) {
    if (isElectionActive($startDatetime, $endDatetime)) {
        return 'active';
    } elseif (isElectionUpcoming($startDatetime)) {
        return 'upcoming';
    } else {
        return 'closed';
    }
}

/**
 * Redirect with message
 */
function redirect($url, $message = null, $type = 'success') {
    if ($message) {
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = $type;
    }
    header("Location: $url");
    exit();
}

/**
 * Display flash message
 */
function displayMessage() {
    if (isset($_SESSION['message'])) {
        $type = $_SESSION['message_type'] ?? 'success';
        $alertClass = $type === 'error' ? 'alert-danger' : 'alert-success';
        echo "<div class='alert $alertClass alert-dismissible fade show' role='alert'>
                {$_SESSION['message']}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
}

/**
 * Generate random password
 */
function generatePassword($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $password = '';
    $maxIndex = strlen($characters) - 1;
    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[random_int(0, $maxIndex)];
    }
    return $password;
}

/**
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Get status badge class
 */
function getStatusBadge($status) {
    switch ($status) {
        case 'active':
            return 'badge bg-success';
        case 'upcoming':
            return 'badge bg-info';
        case 'closed':
            return 'badge bg-secondary';
        case 'inactive':
            return 'badge bg-danger';
        default:
            return 'badge bg-secondary';
    }
}

