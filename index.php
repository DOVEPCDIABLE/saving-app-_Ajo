<?php
/**
 * Application Entry Point
 *
 * This is the root index file for the application. Its only job is to
 * redirect users to the main application login page.
 *
 * Admins will access their portal through a separate URL (e.g., /admin/login.php).
 */

// Redirect to the user login page.
// Using a 302 redirect is appropriate for this temporary redirect.
header("Location: login.php", true, 302);

// Ensure no further code is executed after the redirect.
exit();
