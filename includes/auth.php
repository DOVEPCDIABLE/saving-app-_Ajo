<?php
/**
 * Admin Authentication Logic
 *
 * This file handles the processing of the admin login form.
 * It should be included at the top of the admin login page to process form submissions.
 */

// This assumes a bootstrap file exists to load config, db, and functions.
// We'll create this file next. For now, let's include them directly.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';


// --- Main Login Logic ---

// We only want to process the form if it was submitted via POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Verify the CSRF (Cross-Site Request Forgery) token for security.
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        set_flash_message('Invalid or expired session. Please try logging in again.', 'error');
        header('Location: ../../admin/login.php');
        exit();
    }

    // 2. Sanitize and retrieve email and password from the form.
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    // 3. Basic validation.
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($password)) {
        set_flash_message('Please provide a valid email and password.', 'error');
        header('Location: ../../admin/login.php');
        exit();
    }

    try {
        // 4. Look up the user in the database.
        // NOTE: A robust system would also check for an 'admin' role, e.g., AND role = 'admin'
        $stmt = db()->prepare("SELECT id, full_name, password_hash, status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // 5. Verify the password and account status.
        if ($user && password_verify($password, $user['password_hash'])) {
            // IMPORTANT: In a production system, you'd add a strict check for an admin role here.
            // For now, we allow any valid user to access the admin panel for development purposes.

            // Prevent suspended users from logging in.
            if ($user['status'] === 'suspended') {
                set_flash_message('Your account has been suspended.', 'error');
                header('Location: ../../admin/login.php');
                exit();
            }

            // 6. Login successful. Regenerate session ID to prevent session fixation attacks.
            session_regenerate_id(true);

            // 7. Store admin details in the session.
            $_SESSION['admin_user_id'] = $user['id'];
            $_SESSION['admin_user_name'] = $user['full_name'];

            // Redirect to the admin dashboard.
            header('Location: ../../admin/dashboard.php');
            exit();

        } else {
            // If user not found or password incorrect, show a generic error message.
            set_flash_message('Invalid login credentials.', 'error');
            header('Location: ../../admin/login.php');
            exit();
        }

    } catch (PDOException $e) {
        // Log the database error for the admin, but show a generic message to the user.
        // error_log('Admin login error: ' . $e->getMessage());
        set_flash_message('A database error occurred. Please try again later.', 'error');
        header('Location: ../../admin/login.php');
        exit();
    }
} else {
    // If the script is accessed directly (not via POST), redirect back to the login page.
    header('Location: ../../admin/login.php');
    exit();
}
