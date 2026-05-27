<?php
/**
 * Entry Point — Redirects to dashboard or login
 */
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit();
