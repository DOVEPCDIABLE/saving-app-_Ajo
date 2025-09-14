<?php
/**
 * Payment Method Selection Page
 *
 * This page allows a newly registered user (with status 'pending_fee')
 * to choose how they want to pay the one-time registration fee.
 * Options are: Manual Bank Transfer (with proof upload) or Flutterwave.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// 1. Security Check: Ensure user is logged in.
if (!is_user_logged_in()) {
    header('Location: login.php');
    exit();
}

// 2. Fetch user data to ensure they are in the correct status.
$stmt = db()->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute([':id' => $_SESSION['user_id']]);
$user = $stmt->fetch();

// If user is not found or has already paid, redirect to dashboard.
if (!$user || $user['status'] !== 'pending_fee') {
    header('Location: user/dashboard.php');
    exit();
}

// Fetch the dynamic registration fee from settings
$registration_fee_kobo = get_setting('registration_fee_kobo', 100000); // Default to 1000 NGN if not set


// 3. Handle Manual Payment Proof Upload
$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_proof'])) {
    // CSRF Check
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        // File Upload Validation
        if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['payment_proof'];
            $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
            $max_size = 5 * 1024 * 1024; // 5 MB

            if (!in_array($file['type'], $allowed_types)) {
                $errors[] = 'Invalid file type. Please upload a JPG, PNG, or PDF.';
            } elseif ($file['size'] > $max_size) {
                $errors[] = 'File is too large. Maximum size is 5MB.';
            } else {
                // Securely save the file
                $upload_dir = __DIR__ . '/uploads/proofs/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                // Create a unique filename to prevent overwrites
                $filename = 'proof_' . $user['id'] . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
                $destination = $upload_dir . $filename;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    // Update user status and record the proof
                    try {
                        $db = db();
                        $db->beginTransaction();

                        // Update user status
                        $update_stmt = $db->prepare("UPDATE users SET status = 'pending_approval' WHERE id = :id");
                        $update_stmt->execute([':id' => $user['id']]);

                        // Record the payment proof submission
                        $proof_stmt = $db->prepare("INSERT INTO transactions (user_id, type, amount_kobo, status, provider, provider_ref, proof_image_url) VALUES (:user_id, 'registration_fee', :amount, 'pending', 'manual', :ref, :proof_url)");
                        $proof_stmt->execute([
                            ':user_id' => $user['id'],
                            ':amount' => $registration_fee_kobo, // Use the dynamic fee
                            ':ref' => 'manual_upload_' . time(),
                            ':proof_url' => $filename
                        ]);

                        $db->commit();

                        set_flash_message('Your payment proof has been uploaded successfully. Please wait for an administrator to review it.', 'success');
                        header('Location: payment_method.php');
                        exit();

                    } catch (PDOException $e) {
                        $db->rollBack();
                        error_log('Proof Upload Error: ' . $e->getMessage());
                        $errors[] = 'An error occurred while saving your proof. Please try again.';
                    }
                } else {
                    $errors[] = 'Failed to save the uploaded file.';
                }
            }
        } else {
            $errors[] = 'Please select a file to upload.';
        }
    }
}

$flash_message = get_flash_message();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Registration - <?= htmlspecialchars(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .tab-active {
            border-bottom-color: #2563EB;
            color: #2563EB;
            font-weight: 600;
        }
    </style>
</head>
<body class="bg-gray-50">

<div class="min-h-screen flex flex-col items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div>
            <h2 class="mt-6 text-center text-3xl font-bold tracking-tight text-gray-900">Complete Your Registration</h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                A one-time registration fee of <strong><?= money_ngn($registration_fee_kobo) ?></strong> is required to activate your account.
            </p>
        </div>

        <?php if ($flash_message): ?>
            <div class="p-4 rounded-md <?= $flash_message['type'] === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                <p><?= htmlspecialchars($flash_message['message'] ?? '') ?></p>
            </div>
        <?php endif; ?>

        <?php if ($user['status'] === 'pending_approval'): ?>
            <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-4 rounded-md" role="alert">
                <p class="font-bold">Pending Review</p>
                <p>Your payment proof is currently under review. You will be notified via email once it has been approved. You can <a href="logout.php" class="font-medium text-blue-600 hover:text-blue-500">logout</a> for now.</p>
            </div>
        <?php else: ?>
            <div class="bg-white p-8 rounded-2xl shadow-md w-full">
                <div class="border-b border-gray-200">
                    <nav class="-mb-px flex space-x-6" id="payment-tabs">
                        <button data-tab="manual" class="py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 tab-active">
                            Bank Transfer
                        </button>
                        <button data-tab="flutterwave" class="py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">
                            Pay with Card
                        </button>
                    </nav>
                </div>

                <!-- Manual Payment Tab -->
                <div id="manual-content" class="mt-6">
                    <p class="text-sm text-gray-600 mb-4">Please make a transfer to the account details below and upload your proof of payment.</p>
                    <div class="bg-gray-50 p-4 rounded-lg space-y-2 border border-gray-200">
                        <p><strong>Account Number:</strong> 1234567890</p>
                        <p><strong>Bank Name:</strong> Wema Bank</p>
                        <p><strong>Account Name:</strong> Ajo Savings Inc.</p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="mt-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative" role="alert">
                            <ul class="list-disc pl-5">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form class="mt-6 space-y-6" action="payment_method.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                        <div>
                            <label for="payment_proof" class="block text-sm font-medium text-gray-700">Upload Proof</label>
                            <div class="mt-1">
                                <input id="payment_proof" name="payment_proof" type="file" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            </div>
                        </div>

                        <div>
                            <button type="submit" name="submit_proof" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-xl text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                Submit Proof for Review
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Flutterwave Tab -->
                <div id="flutterwave-content" class="mt-6 hidden">
                    <p class="text-sm text-center text-gray-600 mb-4">You will be redirected to Flutterwave's secure checkout to complete your payment.</p>
                     <div>
                        <button onclick="alert('Flutterwave integration not yet implemented.')" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-xl text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                            Pay Now with Flutterwave
                        </button>
                    </div>
                </div>

            </div>
        <?php endif; ?>
         <p class="mt-4 text-center text-sm text-gray-500">
            Not ready? <a href="logout.php" class="font-medium text-blue-600 hover:text-blue-500">Logout</a>
        </p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tabs = document.querySelectorAll('#payment-tabs button');
        const manualContent = document.getElementById('manual-content');
        const flutterwaveContent = document.getElementById('flutterwave-content');

        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                // Deactivate all tabs
                tabs.forEach(t => t.classList.remove('tab-active'));

                // Activate clicked tab
                this.classList.add('tab-active');

                // Show content
                if (this.dataset.tab === 'manual') {
                    manualContent.classList.remove('hidden');
                    flutterwaveContent.classList.add('hidden');
                } else {
                    manualContent.classList.add('hidden');
                    flutterwaveContent.classList.remove('hidden');
                }
            });
        });
    });
</script>

</body>
</html>

