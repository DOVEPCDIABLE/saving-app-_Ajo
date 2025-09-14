<?php
/**
 * Database Configuration File
 *
 * This file contains the credentials for connecting to your MySQL database.
 * IMPORTANT: This file contains sensitive data. Ensure it is not publicly accessible
 * in a production environment.
 */

// --- Main Database Credentials ---

// Hostname (usually '127.0.0.1' or 'localhost' for XAMPP)
define('DB_HOST', '127.0.0.1');

// The name of your database in phpMyAdmin.
define('DB_DATABASE', 'savings_app');

// Your MySQL username (usually 'root' for a default XAMPP installation).
define('DB_USERNAME', 'root');

// Your MySQL password (usually blank for a default XAMPP installation).
define('DB_PASSWORD', '');


// --- Monnify API Credentials ---
// **IMPORTANT**: Fill these in with your actual keys from your Monnify dashboard.
define('MONNIFY_API_KEY', 'MK_TEST_D3071CNARV');
define('MONNIFY_SECRET_KEY', 'D9ZZZBH3Z92X8KJLQ8BASLRCKZ1UMXVS');
define('MONNIFY_CONTRACT_CODE', '1169683591');

// Use the sandbox URL for testing, switch to live URL for production.
define('MONNIFY_API_URL', 'https://sandbox.monnify.com/api'); // For sandbox
// define('MONNIFY_API_URL', 'https://api.monnify.com/api'); // For production


// --- Paystack API Credentials ---
// **IMPORTANT**: Fill these in with your actual keys from your Paystack dashboard.
define('PAYSTACK_SECRET_KEY', 'YOUR_PAYSTACK_SECRET_KEY');
define('PAYSTACK_PUBLIC_KEY', 'YOUR_PAYSTACK_PUBLIC_KEY');

