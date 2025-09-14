<?php
$page_title = 'Fund Wallet';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

$errors = [];

// --- Get or Create the user's dedicated virtual account via Monnify API ---
$virtual_account = get_or_create_virtual_account($user_id);

// --- Handle Manual Proof Upload ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_funding_proof'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_INT);
        if ($amount === false || $amount <= 0) {
            $errors[] = 'Please enter a valid, positive amount.';
        }

        if (empty($errors)) {
            $upload_result = handle_file_upload('funding_proof', $user_id);
            if ($upload_result['success']) {
                $amount_kobo = $amount * 100;
                if (record_manual_funding_proof($user_id, $amount_kobo, $upload_result['filename'])) {
                    set_flash_message('Your proof has been uploaded and is pending review.', 'success');
                    header('Location: fund_wallet.php');
                    exit();
                } else {
                    $errors[] = 'Failed to record your proof in the database.';
                }
            } else {
                $errors = array_merge($errors, $upload_result['errors']);
            }
        }
    }
}

// --- Handle Paystack Payment Initialization ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_paystack'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $amount_paystack = filter_input(INPUT_POST, 'amount_paystack', FILTER_VALIDATE_INT);
        if ($amount_paystack === false || $amount_paystack < 100) { // Paystack has a minimum of NGN 100
            $errors[] = 'Please enter a valid amount (minimum ' . NGN_CURRENCY_SYMBOL . '100).';
        }

        if (empty($errors)) {
            $amount_kobo = $amount_paystack * 100;
            $reference = 'AJO-' . $user_id . '-' . time(); // Unique reference
            
            $paystack_response = initialize_paystack_transaction($user['email'], $amount_kobo, $reference);

            if ($paystack_response && isset($paystack_response['status']) && $paystack_response['status'] === true) {
                // Redirect to Paystack's payment page
                $payment_url = $paystack_response['data']['authorization_url'];
                header('Location: ' . $payment_url);
                exit();
            } else {
                $errors[] = 'Could not connect to the payment gateway. Please try again later.';
            }
        }
    }
}


require_once __DIR__ . '/../includes/templates/header.php';
?>

<div class="min-h-screen">
    <div class="max-w-md mx-auto pb-20">
        
        <!-- Top Header -->
        <header class="p-4 flex justify-between items-center">
            <a href="dashboard.php" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <h1 class="text-lg font-bold"><?= htmlspecialchars($page_title) ?></h1>
            <div class="w-10"></div> <!-- Spacer -->
        </header>

        <!-- Main Content -->
        <div class="p-4">
            <?php $flash_message = get_flash_message(); if ($flash_message): ?>
            <div class="p-4 rounded-lg mb-4 <?= $flash_message['type'] === 'success' ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300' : 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300' ?>">
                <p><?= htmlspecialchars($flash_message['message']) ?></p>
            </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
            <div class="p-4 rounded-lg mb-4 bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300">
                <ul class="list-disc pl-5">
                    <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Tab Navigation -->
            <div class="mb-4 border-b border-color">
                <nav class="-mb-px flex space-x-4" id="payment-tabs">
                    <button data-tab="monnify" class="py-4 px-1 border-b-2 font-semibold" style="color: var(--accent-color); border-color: var(--accent-color);">Virtual Account</button>
                    <button data-tab="paystack" class="py-4 px-1 border-b-2 font-medium border-transparent text-secondary hover:text-primary dark:hover:border-gray-600">Card / Bank</button>
                    <button data-tab="manual" class="py-4 px-1 border-b-2 font-medium border-transparent text-secondary hover:text-primary dark:hover:border-gray-600">Manual Upload</button>
                </nav>
            </div>

            <!-- Monnify Tab -->
            <div id="monnify-content">
                <div class="card rounded-2xl p-6">
                    <h3 class="font-bold">Your Dedicated Account</h3>
                    <p class="text-sm text-secondary mt-1">Transfer to this account from any bank. Your wallet will be credited automatically.</p>
                    
                    <?php if ($virtual_account): ?>
                    <div class="bg-gray-100 dark:bg-gray-700 p-4 rounded-lg space-y-3 mt-4">
                        <p><strong>Account Number:</strong> <span class="text-xl font-bold" style="color: var(--accent-color);"><?= htmlspecialchars($virtual_account['account_number']) ?></span></p>
                        <p><strong>Bank Name:</strong> <span class="font-semibold"><?= htmlspecialchars($virtual_account['bank_name']) ?></span></p>
                        <p><strong>Account Name:</strong> <span class="font-semibold"><?= htmlspecialchars($user['full_name']) ?></span></p>
                    </div>
                    <?php else: ?>
                    <div class="bg-red-100 dark:bg-red-900 border-l-4 border-red-500 text-red-700 dark:text-red-300 p-4 rounded-md mt-4" role="alert">
                        <p class="font-bold">Could Not Generate Account</p>
                        <p>We're unable to generate your virtual account right now. Please try again later or use another funding method.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Paystack Tab -->
            <div id="paystack-content" class="hidden">
                <form class="card rounded-2xl p-6 space-y-6" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <div>
                        <label for="amount_paystack" class="block text-sm font-medium text-secondary">Amount to Fund (<?= NGN_CURRENCY_SYMBOL ?>)</label>
                        <input type="number" name="amount_paystack" id="amount_paystack" min="100" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="e.g., 5000" required>
                    </div>
                    <div>
                        <button type="submit" name="submit_paystack" class="w-full text-center py-4 rounded-2xl btn-accent font-semibold">
                            Proceed to Payment
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Manual Upload Tab -->
            <div id="manual-content" class="hidden space-y-4">
                 <div class="card rounded-2xl p-6">
                    <h3 class="font-bold">Company Account Details</h3>
                    <div class="bg-gray-100 dark:bg-gray-700 p-4 rounded-lg space-y-2 mt-4">
                        <p><strong>Account Number:</strong> 0123456789</p>
                        <p><strong>Bank Name:</strong> Guaranty Trust Bank</p>
                    </div>
                 </div>
                 <form class="card rounded-2xl p-6 space-y-4" method="POST" enctype="multipart/form-data">
                     <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                     <div>
                        <label for="amount" class="block text-sm font-medium text-secondary">Amount Sent (<?= NGN_CURRENCY_SYMBOL ?>)</label>
                        <input type="number" name="amount" id="amount" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div>
                        <label for="funding_proof" class="block text-sm font-medium text-secondary">Upload Proof</label>
                        <input id="funding_proof" name="funding_proof" type="file" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-blue-50 dark:file:bg-gray-600 dark:file:text-gray-300 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <div>
                        <button type="submit" name="submit_funding_proof" class="w-full text-center py-4 rounded-2xl btn-accent font-semibold">
                            Submit for Review
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <?php require_once __DIR__ . '/../includes/templates/bottom_nav.php'; ?>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tabs = document.querySelectorAll('#payment-tabs button');
        const contents = document.querySelectorAll('div[id$="-content"]');

        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                // Deactivate all tabs
                tabs.forEach(t => {
                    t.style.borderColor = 'transparent';
                    t.style.color = 'var(--text-secondary)';
                    t.classList.remove('font-semibold');
                    t.classList.add('font-medium');
                });

                // Activate clicked tab
                this.style.borderColor = 'var(--accent-color)';
                this.style.color = 'var(--accent-color)';
                this.classList.add('font-semibold');
                this.classList.remove('font-medium');
                
                // Show content
                contents.forEach(content => {
                    if (content.id === this.dataset.tab + '-content') {
                        content.classList.remove('hidden');
                    } else {
                        content.classList.add('hidden');
                    }
                });
            });
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/templates/footer.php'; ?>

