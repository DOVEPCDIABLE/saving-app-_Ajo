<?php
/**
 * Database Connection Test Script (using includes/db.php)
 *
 * This script checks if the application can successfully connect to the MySQL
 * database using the credentials defined in the includes/db.php file.
 */

// 1. Include the necessary configuration and function files.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/plain');

echo "--- Database Connection Test (using includes/db.php) ---\n\n";

echo "Attempting to connect to the database...\n\n";

try {
    // 2. Attempt to get a database connection.
    $pdo = db();
    
    // 3. If the connection object is received, it was successful.
    echo "✅ SUCCESS: Database connection established successfully.\n\n";
    
    $server_version = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
    $connection_status = $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS);
    
    echo "Server Version: " . htmlspecialchars($server_version) . "\n";
    echo "Connection Status: " . htmlspecialchars($connection_status) . "\n";
    
} catch (PDOException $e) {
    // 4. If a PDOException was caught, the connection failed.
    echo "❌ ERROR: Database connection failed.\n\n";
    echo "Please check the following:\n";
    echo "1. Is the MySQL server running in XAMPP?\n";
    echo "2. Does the database 'savings_app' exist in phpMyAdmin?\n";
    echo "3. Are the credentials in your 'includes/db.php' file correct?\n\n";
    
    echo "----------------------------------------\n";
    echo "Error Details:\n";
    echo "Code: " . $e->getCode() . "\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "----------------------------------------\n";
}

