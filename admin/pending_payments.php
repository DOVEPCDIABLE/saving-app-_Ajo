<?php
$page_title = 'Pending Payments';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

// Handle Approval or Rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'])) {
        $transaction_id = filter_input(INPUT_POST, 'transaction_id', FILTER_VALIDATE_INT);

        if (isset($_POST['approve'])) {
            if (approve_manual_payment($transaction_id)) {
                set_flash_message('Payment has been successfully approved.', 'success');
            } else {
                set_flash_message('Failed to approve payment. An error occurred.', 'error');
            }
        } elseif (isset($_POST['reject'])) {
            if (reject_manual_payment($transaction_id)) {
                set_flash_message('Payment has been rejected.', 'success');
            } else {
                set_flash_message('Failed to reject payment. An error occurred.', 'error');
            }
        }
        header('Location: pending_payments.php');
        exit();
    }
}


$pending_payments = get_pending_manual_payments();

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="flex justify-between items-center p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">Pending Manual Payments</h1>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <?php $flash = get_flash_message(); if($flash): ?>
            <div class="p-4 mb-6 rounded-md <?= $flash['type'] === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
            <?php endif; ?>
            <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                <div class="overflow-x-auto">
                    <?php if (empty($pending_payments)): ?>
                        <div class="text-center py-12">
                            <h3 class="text-lg font-medium">No Pending Payments</h3>
                            <p class="mt-1 text-sm text-gray-400">There are no manual payment proofs awaiting review.</p>
                        </div>
                    <?php else: ?>
                        <table class="min-w-full">
                            <thead class="border-b border-gray-700">
                                <tr>
                                    <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">User</th>
                                    <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Type</th>
                                    <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Amount</th>
                                    <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Date Submitted</th>
                                    <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-700">
                                <?php foreach ($pending_payments as $payment): ?>
                                <tr>
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="font-medium"><?= htmlspecialchars($payment['full_name']) ?></div>
                                        <div class="text-sm text-gray-400"><?= htmlspecialchars($payment['email']) ?></div>
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300 capitalize"><?= str_replace('_', ' ', $payment['type']) ?></td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm font-semibold"><?= money_ngn($payment['amount_kobo']) ?></td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= date('M d, Y, h:ia', strtotime($payment['created_at'])) ?></td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm space-x-2">
                                        <?php if ($payment['proof_image_url']): ?>
                                        <a href="../uploads/proofs/<?= htmlspecialchars($payment['proof_image_url']) ?>" target="_blank" class="text-blue-400 hover:text-blue-300">View Proof</a>
                                        <?php endif; ?>
                                        <form action="pending_payments.php" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to APPROVE this payment?');">
                                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                            <input type="hidden" name="transaction_id" value="<?= $payment['id'] ?>">
                                            <button type="submit" name="approve" class="text-green-400 hover:text-green-300">Approve</button>
                                        </form>
                                        <form action="pending_payments.php" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to REJECT this payment?');">
                                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                            <input type="hidden" name="transaction_id" value="<?= $payment['id'] ?>">
                                            <button type="submit" name="reject" class="text-red-400 hover:text-red-300">Reject</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/templates/footer.php'; ?>

