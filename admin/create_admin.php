<?php
/**
 * Create Admin User Script
 *
 * This is a one-time setup script to create the first administrative user.
 * For security, you should DELETE THIS FILE after you have created your admin account.
 *
 * How to use:
 * 1. Set the desired admin credentials below.
 * 2. Run this script from your browser (e.g., http://localhost/ajo/admin/create_admin.php).
 * 3. Verify the admin was created in your `admins` database table.
 * 4. DELETE THIS FILE.
 */

// Set a long execution time to prevent timeouts on slow systems
ini_set('max_execution_time', 300);
// Display all errors for debugging purposes
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the core application files
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// --- SET YOUR ADMIN DETAILS HERE ---
$admin_full_name = 'Administrator';
$admin_email = 'admin@example.com';
$admin_password = 'SecurePassword123!'; // Change this to a strong password
$admin_role = 'admin'; // Can be 'admin' or 'auditor'
// -----------------------------------

header('Content-Type: text/plain');

echo "--- Admin Creation Script ---\n\n";

try {
    $db = db();

    // 1. Check if the admin already exists
    echo "Checking if admin with email '{$admin_email}' already exists...\n";
    $stmt = $db->prepare("SELECT id FROM admins WHERE email = :email");
    $stmt->execute([':email' => $admin_email]);

    if ($stmt->fetch()) {
        echo "❌ ERROR: An admin with this email address already exists.\n";
        echo "Please change the \$admin_email variable in this script or delete the existing admin from the database.\n";
        exit();
    }
    echo "✅ Admin does not exist. Proceeding with creation...\n\n";

    // 2. Hash the password securely
    echo "Hashing the password...\n";
    $password_hash = password_hash($admin_password, PASSWORD_ARGON2ID);
    if (!$password_hash) {
        echo "❌ ERROR: Failed to hash the password. Please check your PHP installation.\n";
        exit();
    }
    echo "✅ Password hashed successfully.\n\n";

    // 3. Insert the new admin into the database
    echo "Inserting new admin into the 'admins' table...\n";
    $sql = "INSERT INTO admins (full_name, email, password_hash, role) VALUES (:full_name, :email, :password_hash, :role)";
    $insert_stmt = $db->prepare($sql);
    $insert_stmt->execute([
        ':full_name'    => $admin_full_name,
        ':email'        => $admin_email,
        ':password_hash' => $password_hash,
        ':role'         => $admin_role
    ]);

    echo "✅ SUCCESS: Admin user '{$admin_full_name}' with email '{$admin_email}' was created successfully.\n\n";
    echo "=========================================================\n";
    echo "!! IMPORTANT SECURITY WARNING !!\n";
    echo "!! Please DELETE this file (create_admin.php) from your server NOW. !!\n";
    echo "=========================================================\n";

} catch (PDOException $e) {
    echo "❌ DATABASE ERROR: An error occurred.\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "\nPlease ensure the 'admins' table exists. You can create it using the 'create_admins_table.sql' script.\n";
} catch (Exception $e) {
    echo "❌ GENERAL ERROR: An unexpected error occurred.\n";
    echo "Message: " . $e->getMessage() . "\n";
}

?>
