<?php
/**
 * Paystack Payment Verification Page
 *
 * This is the callback URL that Paystack redirects to after a payment attempt.
 * It verifies the transaction status with Paystack's API and, if successful,
 * credits the user's wallet.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$reference = $_GET['reference'] ?? null;

if (!$reference) {
    set_flash_message('Payment reference was not found.', 'error');
    header('Location: fund_wallet.php');
    exit();
}

// Verify the transaction with Paystack
$verification_response = call_paystack_api('/transaction/verify/' . rawurlencode($reference), 'GET');

if ($verification_response && $verification_response['status'] === true && $verification_response['data']['status'] === 'success') {
    // Payment was successful
    $data = $verification_response['data'];
    $amount_kobo = $data['amount'];
    $provider_ref = $data['reference'];
    
    // Idempotency Check: Ensure we haven't processed this transaction before
    $stmt = db()->prepare("SELECT id FROM transactions WHERE provider = 'paystack' AND provider_ref = :ref");
    $stmt->execute([':ref' => $provider_ref]);
    if ($stmt->fetch()) {
        set_flash_message('Your wallet has already been credited for this transaction.', 'success');
        header('Location: dashboard.php');
        exit();
    }
    
    // Record the transaction and credit the user's wallet
    $db = db();
    try {
        $db->beginTransaction();

        // 1. Create the transaction record
        $sql = "INSERT INTO transactions (user_id, type, amount_kobo, status, provider, provider_ref)
                VALUES (:user_id, 'funding', :amount, 'success', 'paystack', :ref)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':user_id' => $user_id,
            ':amount' => $amount_kobo,
            ':ref' => $provider_ref,
        ]);
        
        // 2. Create the ledger entry to credit the user's balance
        $memo = 'Wallet funding via Paystack. Ref: ' . $provider_ref;
        $sql_ledger = "INSERT INTO ledger_entries (user_id, account_code, cr_kobo, memo, ext_ref)
                       VALUES (:user_id, 'USER_BAL', :cr_kobo, :memo, :ext_ref)";
        $stmt_ledger = $db->prepare($sql_ledger);
        $stmt_ledger->execute([
            ':user_id' => $user_id,
            ':cr_kobo' => $amount_kobo,
            ':memo' => $memo,
            ':ext_ref' => $provider_ref,
        ]);
        
        $db->commit();
        
        set_flash_message('Your wallet has been funded successfully with ' . money_ngn($amount_kobo) . '.', 'success');
        header('Location: dashboard.php');
        exit();

    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Paystack Verification DB Error: " . $e->getMessage());
        set_flash_message('A database error occurred while crediting your wallet. Please contact support.', 'error');
        header('Location: fund_wallet.php');
        exit();
    }
    
} else {
    // Payment failed or verification error
    $message = $verification_response['data']['gateway_response'] ?? 'Payment was not successful.';
    set_flash_message('Payment failed: ' . htmlspecialchars($message), 'error');
    header('Location: fund_wallet.php');
    exit();
}
