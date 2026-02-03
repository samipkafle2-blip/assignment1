<?php
/**
 * Common Functions
 * Real Estate Listing Platform
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header('Location: index.php?error=Access denied');
        exit;
    }
}

/**
 * Escape output to prevent XSS
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

/**
 * Format property type
 */
function formatPropertyType($type) {
    return ucfirst($type);
}

/**
 * Format status
 */
function formatStatus($status) {
    return ucfirst($status);
}

/**
 * Get property type options
 */
function getPropertyTypes() {
    return ['house', 'apartment', 'condo', 'villa', 'townhouse'];
}

/**
 * Get status options
 */
function getStatusOptions() {
    return ['sale', 'rent', 'sold'];
}

/**
 * Validate and sanitize input
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Get user role display name
 */
function getRoleDisplayName($role) {
    $roles = [
        'admin' => 'Administrator',
        'agent' => 'Real Estate Agent',
        'user' => 'User'
    ];
    return $roles[$role] ?? 'User';
}

/**
 * Get pending inquiries count for current user
 */
function getPendingInquiriesCount($conn) {
    if (!isLoggedIn()) {
        return 0;
    }
    
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM inquiries WHERE user_id = ? AND status = 'pending'");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch();
        return $result ? (int)$result['count'] : 0;
    } catch (PDOException $e) {
        return 0;
    }
}
?>
