<?php
/**
 * Configuration File
 * Database connection and session management
 * 
 * Student Attendance Management System
 */

// Start session
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'attendance_system');
define('DB_USER', 'root');
define('DB_PASS', '');       // Default XAMPP has no password
define('DB_CHARSET', 'utf8mb4');

// Application settings
define('APP_NAME', 'Attendplizz');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '/sams');



/**
 * Get PDO database connection
 * Uses singleton pattern to reuse connection
 */
function getDB() {
    static $pdo = null;
    
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // In production, log this error instead of displaying it
            die("Database connection failed. Please check your XAMPP MySQL service is running.<br>Error: " . $e->getMessage());
        }
    }
    
    return $pdo;
}

/**
 * Check if user is logged in
 * Redirects to login page if not authenticated
 */
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }
}

/**
 * Sanitize output to prevent XSS
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Set a flash message to display on next page load
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type,    // 'success', 'error', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Get the current page name for sidebar active state
 */
function getCurrentPage() {
    $path = $_SERVER['PHP_SELF'];
    if (strpos($path, '/students/') !== false) return 'students';
    if (strpos($path, '/attendance/') !== false) return 'attendance';
    if (strpos($path, '/reports/') !== false) return 'reports';
    if (strpos($path, 'dashboard.php') !== false) return 'dashboard';
    if (strpos($path, 'profile.php') !== false) return 'profile';
    return '';
}
