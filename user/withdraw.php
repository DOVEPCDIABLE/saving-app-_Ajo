<?php
$page_title = 'Withdraw Funds';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];

// Handle withdrawal request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_withdrawal'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $pot_id = filter_input(INPUT_POST, 'pot_id', FILTER_VALIDATE_INT);
        $bank_name = trim(htmlspecialchars($_POST['bank_name'] ?? ''));
        $account_number = trim(htmlspecialchars($_POST['account_number'] ?? ''));

        if (!$pot_id) $errors[] = 'Invalid savings pot selected.';
        if (empty($bank_name)) $errors[] = 'Bank name is required.';
        if (empty($account_number) || !ctype_digit($account_number)) $errors[] = 'A valid account number is required.';

        if (empty($errors)) {
            $result = request_withdrawal($user_id, $pot_id, $bank_name, $account_number);
            if ($result['success']) {
                set_flash_message($result['message'], 'success');
                header('Location: withdraw.php');
                exit();
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}


$matured_pots = get_matured_pots_for_user($user_id);
$user_withdrawals = get_user_withdrawals($user_id);

require_once __DIR__ . '/../includes/templates/header.php';
?>
<div class="min-h-screen">
    <div class="max-w-md mx-auto pb-20">
        <header class="p-4 flex justify-between items-center">
            <a href="dashboard.php" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <h1 class="text-lg font-bold"><?= htmlspecialchars($page_title) ?></h1>
            <div class="w-10"></div> <!-- Spacer -->
        </header>

        <div class="p-4 space-y-6">
            <?php $flash = get_flash_message(); if($flash): ?>
            <div class="p-4 rounded-lg <?= $flash['type'] === 'success' ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300' : 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300' ?>"><?= htmlspecialchars($flash['message']) ?></div>
            <?php endif; ?>
            
            <?php if(!empty($errors)): ?>
            <div class="p-4 rounded-lg bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300">
                <ul class="list-disc pl-5"><?php foreach($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
            </div>
            <?php endif; ?>

            <div class="card rounded-2xl p-6">
                <h2 class="font-bold text-lg mb-4">Matured Goals Ready for Withdrawal</h2>
                <?php if(empty($matured_pots)): ?>
                    <p class="text-sm text-center text-secondary py-4">You have no matured goals ready for withdrawal at this time.</p>
                <?php else: ?>
                <form action="withdraw.php" method="POST" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <div>
                        <label for="pot_id" class="block text-sm font-medium text-secondary">Select a Goal</label>
                        <select name="pot_id" id="pot_id" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent" required>
                            <?php foreach($matured_pots as $pot): ?>
                            <option value="<?= $pot['id'] ?>"><?= htmlspecialchars($pot['name']) ?> (<?= money_ngn($pot['duration_weeks'] * $pot['weekly_amount_kobo']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                     <div>
                        <label for="bank_name" class="block text-sm font-medium text-secondary">Bank Name</label>
                        <input type="text" name="bank_name" id="bank_name" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent" placeholder="e.g., Guaranty Trust Bank" required>
                    </div>
                    <div>
                        <label for="account_number" class="block text-sm font-medium text-secondary">Account Number</label>
                        <input type="text" name="account_number" id="account_number" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent" placeholder="0123456789" required>
                    </div>
                    <div class="pt-2">
                        <button type="submit" name="request_withdrawal" class="w-full text-center py-4 rounded-2xl btn-accent font-semibold">Submit Request</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
            
            <div class="card rounded-2xl p-6">
                <h2 class="font-bold text-lg mb-4">Your Withdrawal History</h2>
                <div class="space-y-3">
                     <?php if(empty($user_withdrawals)): ?>
                        <p class="text-sm text-center text-secondary py-4">You have not made any withdrawal requests.</p>
                    <?php else: ?>
                        <?php foreach($user_withdrawals as $wd): ?>
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="font-medium"><?= htmlspecialchars($wd['pot_name']) ?></p>
                                <p class="text-xs text-secondary"><?= date('d M, Y', strtotime($wd['requested_at'])) ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold"><?= money_ngn($wd['amount_kobo']) ?></p>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?= $wd['status'] === 'paid' ? 'bg-green-100 text-green-800' : ($wd['status'] === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                                    <?= ucfirst($wd['status']) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php require_once __DIR__ . '/../includes/templates/bottom_nav.php'; ?>
</div>
<?php require_once __DIR__ . '/../includes/templates/footer.php'; ?>

