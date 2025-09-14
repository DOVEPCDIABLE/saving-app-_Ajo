<?php
/**
 * Application Configuration File
 *
 * This file is responsible for bootstrapping the application. It loads
 * the database configuration, sets up error reporting, configures the timezone,
 * and starts the session.
 */

// 1. Database Configuration
// Load the database credentials.
require_once __DIR__ . '/db.php';

// 2. Error Reporting
// Show all errors during development.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 3. Timezone Configuration
// Set the default timezone to West Africa Time (WAT), which is used in Nigeria.
date_default_timezone_set('Africa/Lagos');

// 4. Application Constants
define('APP_NAME', 'Ajo App');
define('APP_URL', 'http://localhost/ajo/');
define('NGN_CURRENCY_SYMBOL', '₦');

// 5. Session Management
// Start the session, which is needed for storing login state and messages.
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax'
    ]);
}

