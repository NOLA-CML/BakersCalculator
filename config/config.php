<?php

// Prevent direct access
if (!defined('APP_ACCESS')) {
    http_response_code(403);
    die('Direct access not allowed');
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'cooking');
define('DB_USER', 'cooking');
define('DB_PASS', '');