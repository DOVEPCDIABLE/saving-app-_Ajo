<?php
/**
 * Webhook Handler for Payment Providers
 *
 * This script listens for incoming notifications from Monnify (for account funding)
 * and Flutterwave (for registration fees). It is responsible for verifying the
 * authenticity of the request and processing the payload to update the database.
 *
 * SECURITY: This endpoint is publicly accessible. All logic MUST start with
 * a signature verification step.
 */

// Include core application files
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php'; // We'll need functions for ledger entries etc.

// --- Helper function for logging ---
function log_webhook_activity($message) {
    // In a production environment, this would write to a dedicated log file.
    // For now, we use PHP's built-in error log.
    error_log('Webhook Log: ' . $message);
}

// --- Main Webhook Logic ---

log_webhook_activity("Received a new webhook request.");

// 1. Get the raw POST data from the request body
$payload = file_get_contents('php://input');

// 2. Determine the provider and verify the signature
// Monnify sends a 'monnify-signature' header
if (isset($_SERVER['HTTP_MONNIFY_SIGNATURE'])) {
    log_webhook_activity("Detected Monnify webhook.");
    $monnifySecret = getenv('MONNIFY_SECRET_KEY');

    // The function `verify_webhook` should be in functions.php
    // For now, let's define a simple hash_equals check.
    $isVerified = hash_equals(
        $_SERVER['HTTP_MONNIFY_SIGNATURE'],
        hash_hmac('sha256', $payload, $monnifySecret)
    );

    if ($isVerified) {
        log_webhook_activity("Monnify signature verified successfully.");
        // handleMonnifyWebhook($payload);
        http_response_code(200); // Acknowledge receipt
        echo "Monnify webhook processed.";
    } else {
        log_webhook_activity("Monnify signature verification failed.");
        http_response_code(401); // Unauthorized
        echo "Signature verification failed.";
    }
    exit();
}

// Flutterwave sends a 'verif-hash' header
if (isset($_SERVER['HTTP_VERIF_HASH'])) {
    log_webhook_activity("Detected Flutterwave webhook.");
    $flutterwaveSecret = getenv('FLUTTERWAVE_SECRET_HASH');

    if ($_SERVER['HTTP_VERIF_HASH'] == $flutterwaveSecret) {
        log_webhook_activity("Flutterwave signature verified successfully.");
        // handleFlutterwaveWebhook($payload);
        http_response_code(200); // Acknowledge receipt
        echo "Flutterwave webhook processed.";
    } else {
        log_webhook_activity("Flutterwave signature verification failed.");
        http_response_code(401); // Unauthorized
        echo "Signature verification failed.";
    }
    exit();
}


// If neither signature header is present, it's an invalid request.
log_webhook_activity("Webhook request received without a known signature header.");
http_response_code(400);
echo "Invalid request.";


/**
 * =================================================================
 * WEBHOOK PROCESSING FUNCTIONS
 * =================================================================
 *
 * In a real application, the logic below would be more complex, involving
 * database transactions to update user accounts, transactions, and ledgers.
 * These are placeholders to illustrate the flow.
 */

/**
 * Processes a verified webhook payload from Flutterwave.
 * Typically used for confirming registration fee payments.
 * @param string $payload The JSON payload from Flutterwave.
 */
function handleFlutterwaveWebhook(string $payload) {
    $data = json_decode($payload, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        log_webhook_activity("Failed to decode Flutterwave JSON payload.");
        http_response_code(400); // Bad Request
        exit();
    }

    // Check for the event type and successful status
    if (isset($data['event']) && $data['event'] === 'charge.completed' && isset($data['data']['status']) && $data['data']['status'] === 'successful') {
        $tx_ref = $data['data']['tx_ref'];
        $amount_paid = $data['data']['amount'];

        log_webhook_activity("Processing successful Flutterwave payment for tx_ref: {$tx_ref}");

        // TODO:
        // 1. Start DB Transaction
        // 2. Find the transaction in your DB with this tx_ref
        // 3. Verify the amount paid matches the expected registration fee
        // 4. Update the transaction status to 'success'
        // 5. Update the user's status from 'pending_fee' to 'active'
        // 6. Commit DB Transaction
    }
}

/**
 * Processes a verified webhook payload from Monnify.
 * Typically used for crediting a user's primary account balance.
 * @param string $payload The JSON payload from Monnify.
 */
function handleMonnifyWebhook(string $payload) {
    $data = json_decode($payload, true);

     if (json_last_error() !== JSON_ERROR_NONE) {
        log_webhook_activity("Failed to decode Monnify JSON payload.");
        http_response_code(400); // Bad Request
        exit();
    }
    
    // Check for the successful transaction event
    if (isset($data['eventType']) && $data['eventType'] === 'SUCCESSFUL_TRANSACTION' && isset($data['eventData'])) {
        $eventData = $data['eventData'];
        $reference = $eventData['paymentReference'];
        $accountRef = $eventData['product']['reference']; // This is your virtual account reference
        $amount_kobo = $eventData['amountPaid'] * 100;

        log_webhook_activity("Processing successful Monnify payment for reference: {$reference}");

        // TODO:
        // 1. Start DB Transaction
        // 2. Check if this paymentReference has already been processed to prevent duplicates.
        // 3. Find the user_id associated with the `accountRef`.
        // 4. Create a 'funding' transaction record.
        // 5. Create ledger entries: Dr CASH, Cr USER_BAL:<user_id>
        // 6. Commit DB Transaction
    }
}
