<?php
$page_title = 'History';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$transactions = get_user_transactions($user_id);

// Define which transaction types are credits (incoming funds)
$credit_types = ['funding', 'refund'];

require_once __DIR__ . '/../includes/templates/header.php';
?>

<div class="min-h-screen">
    <div class="max-w-md mx-auto pb-20">
        
        <!-- Top Header -->
        <header class="p-4 flex justify-between items-center sticky top-0" style="background-color: var(--bg-primary);">
            <a href="dashboard.php" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <h1 class="text-lg font-bold"><?= htmlspecialchars($page_title) ?></h1>
            <div class="w-10"></div> <!-- Spacer -->
        </header>

        <!-- Transactions List -->
        <div class="p-4">
            <div class="card rounded-2xl p-4 space-y-3">
                <?php if (empty($transactions)): ?>
                    <div class="text-center py-12">
                        <svg class="mx-auto h-12 w-12 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                        <h3 class="mt-2 text-sm font-medium">No Transactions Yet</h3>
                        <p class="mt-1 text-sm text-secondary">When you fund your wallet or save, your transactions will appear here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($transactions as $tx): ?>
                        <?php
                            $is_credit = in_array($tx['type'], $credit_types);
                        ?>
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="font-medium capitalize"><?= htmlspecialchars(str_replace('_', ' ', $tx['type'])) ?></p>
                                <p class="text-xs text-secondary"><?= date('d M, Y, h:ia', strtotime($tx['created_at'])) ?></p>
                            </div>
                            <?php if ($is_credit): ?>
                                <p class="font-bold text-green-500">+<?= money_ngn($tx['amount_kobo']) ?></p>
                            <?php else: ?>
                                <p class="font-bold text-primary dark:text-gray-50">-<?= money_ngn($tx['amount_kobo']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <?php require_once __DIR__ . '/../includes/templates/bottom_nav.php'; ?>
</div>

<?php require_once __DIR__ . '/../includes/templates/footer.php'; ?>

