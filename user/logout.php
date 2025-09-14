<?php
/**
 * User Logout Script
 *
 * This script handles the complete and secure logout process for a user.
 * It clears all session data, destroys the session, and redirects the user
 * to the login page.
 */

// Start the session management. This is necessary to access and destroy the session.
session_start();

// Unset all of the session variables.
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie from the browser.
// Note: This will destroy the session, and not just the session data!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session on the server.
session_destroy();

// Redirect the user to the login page.
// Adding a query parameter could be used to display a confirmation message on the login page.
header("Location: ../login.php");

// Ensure no further code is executed after the redirect.
exit();
