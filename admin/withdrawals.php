<?php
$page_title = 'Withdrawal Requests';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

// Handle Approval/Rejection actions from the form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token($_POST['csrf_token'])) {
    $withdrawal_id = filter_input(INPUT_POST, 'withdrawal_id', FILTER_VALIDATE_INT);
    
    if ($withdrawal_id) {
        if (isset($_POST['approve'])) {
            if (approve_withdrawal($withdrawal_id)) {
                set_flash_message('Withdrawal has been successfully approved and the pot has been closed.', 'success');
            } else {
                set_flash_message('Failed to approve withdrawal. It might have been processed already.', 'error');
            }
        } elseif (isset($_POST['reject'])) {
            if (reject_withdrawal($withdrawal_id)) {
                set_flash_message('Withdrawal has been rejected.', 'success');
            } else {
                set_flash_message('Failed to reject withdrawal.', 'error');
            }
        }
        // Redirect to prevent form resubmission on refresh
        header('Location: withdrawals.php');
        exit();
    }
}

// Fetch all withdrawal requests to display
$withdrawals = get_all_withdrawals();

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">Withdrawal Requests</h1>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <?php $flash = get_flash_message(); if($flash): ?>
            <div class="p-4 mb-6 rounded-md <?= $flash['type'] === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
            <?php endif; ?>
            <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                <div class="overflow-x-auto">
                    <?php if(empty($withdrawals)): ?>
                        <div class="text-center py-12">
                            <h3 class="text-lg font-medium">No Withdrawal Requests</h3>
                            <p class="mt-1 text-sm text-gray-400">There are currently no pending or processed withdrawal requests.</p>
                        </div>
                    <?php else: ?>
                    <table class="min-w-full">
                        <thead class="border-b border-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">User</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Pot / Amount</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Bank Details</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Date</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Status</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach($withdrawals as $wd): ?>
                            <tr>
                                <td class="py-4 px-4 whitespace-nowrap"><div class="font-medium"><?= htmlspecialchars($wd['full_name']) ?></div><div class="text-sm text-gray-400"><?= htmlspecialchars($wd['email']) ?></div></td>
                                <td class="py-4 px-4 whitespace-nowrap"><div class="font-medium"><?= htmlspecialchars($wd['pot_name']) ?></div><div class="text-sm font-bold text-gray-300"><?= money_ngn($wd['amount_kobo']) ?></div></td>
                                <td class="py-4 px-4 whitespace-nowrap"><div class="font-medium"><?= htmlspecialchars($wd['account_number']) ?></div><div class="text-sm text-gray-400"><?= htmlspecialchars($wd['bank_name']) ?></div></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= date('M d, Y', strtotime($wd['requested_at'])) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?php 
                                        switch($wd['status']) {
                                            case 'paid': echo 'bg-green-900 text-green-300'; break;
                                            case 'rejected': echo 'bg-red-900 text-red-300'; break;
                                            case 'requested': echo 'bg-yellow-900 text-yellow-300'; break;
                                            default: echo 'bg-gray-700 text-gray-300'; break;
                                        }
                                    ?>"><?= ucfirst($wd['status']) ?></span></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm space-x-2">
                                    <?php if($wd['status'] === 'requested'): ?>
                                    <form method="POST" class="inline-block" onsubmit="return confirm('Approve this withdrawal? This action is irreversible.');"><input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>"><input type="hidden" name="withdrawal_id" value="<?= $wd['id'] ?>"><button type="submit" name="approve" class="text-green-400 hover:text-green-300 font-semibold">Approve</button></form>
                                    <form method="POST" class="inline-block" onsubmit="return confirm('REJECT this withdrawal? This action is irreversible.');"><input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>"><input type="hidden" name="withdrawal_id" value="<?= $wd['id'] ?>"><button type="submit" name="reject" class="text-red-400 hover:text-red-300 font-semibold">Reject</button></form>
                                    <?php else: ?>
                                    <span class="text-gray-500">Processed</span>
                                    <?php endif; ?>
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

