<?php
// Bootstrap file for common includes
// This file should be included at the top of every page

// Define app access if not already defined
if (!defined('APP_ACCESS')) {
    define('APP_ACCESS', true);
}

// Include configuration
require_once __DIR__ . '/../config/config.php';

// Include all classes
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/BakingCalculator.php';
require_once __DIR__ . '/../classes/RecipeAuth.php';

// Include helper functions
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/navigation.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}