<?php
$page_title = 'Goal Details';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pot_id = filter_input(INPUT_GET, 'pot_id', FILTER_VALIDATE_INT);

if (!$pot_id) {
    header('Location: pots.php');
    exit();
}

$pot = get_pot_by_id_and_user($pot_id, $user_id);

if (!$pot) {
    set_flash_message('The requested savings goal was not found.', 'error');
    header('Location: pots.php');
    exit();
}

$contributions = get_pot_contributions($pot_id);
$total_saved = $pot['weekly_amount_kobo'] * $pot['contributed_weeks'];
$total_goal = $pot['weekly_amount_kobo'] * $pot['duration_weeks'];
$progress = ($total_goal > 0) ? ($total_saved / $total_goal) * 100 : 0;

require_once __DIR__ . '/../includes/templates/header.php';
?>

<div class="min-h-screen">
    <div class="max-w-md mx-auto pb-20">
        <!-- Top Header -->
        <header class="p-4 flex justify-between items-center sticky top-0" style="background-color: var(--bg-primary);">
            <a href="pots.php" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <h1 class="text-lg font-bold"><?= htmlspecialchars($pot['name']) ?></h1>
            <div class="w-10"></div> <!-- Spacer -->
        </header>

        <!-- Main Content -->
        <div class="p-4">
             <?php $flash_message = get_flash_message(); if ($flash_message): ?>
            <div class="p-4 rounded-lg mb-4 <?= $flash_message['type'] === 'success' ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300' : 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300' ?>">
                <p><?= htmlspecialchars($flash_message['message']) ?></p>
            </div>
            <?php endif; ?>
            
            <div class="card rounded-2xl p-6 text-center">
                <div class="bg-gray-200 dark:bg-gray-600 w-24 h-24 rounded-2xl flex items-center justify-center mx-auto">
                    <svg class="w-12 h-12 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </div>
                <p class="mt-4 text-2xl font-bold"><?= money_ngn($total_saved) ?></p>
                <p class="text-sm text-secondary">saved of <?= money_ngn($total_goal) ?></p>

                <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700 mt-4">
                    <div class="bg-green-400 h-2.5 rounded-full" style="width: <?= $progress ?>%"></div>
                </div>
                <p class="text-xs text-secondary mt-1"><?= round($progress) ?>% complete</p>
            </div>

            <!-- Transaction History -->
            <div class="mt-6">
                <div class="flex justify-between items-center mb-2">
                    <h3 class="font-semibold text-lg">Transaction History</h3>
                    <a href="transactions.php" class="text-sm text-secondary hover:text-blue-500">View All</a>
                </div>
                
                <div class="card rounded-2xl p-4 space-y-3">
                    <?php if (empty($contributions)): ?>
                        <p class="text-sm text-center text-secondary py-4">No contributions have been made to this goal yet.</p>
                    <?php else: ?>
                        <?php foreach($contributions as $item): ?>
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="font-medium capitalize"><?= htmlspecialchars(str_replace('_', ' ', $item['source'])) ?></p>
                                <p class="text-xs text-secondary"><?= date('d M, Y', strtotime($item['paid_at'])) ?></p>
                            </div>
                            <p class="font-bold text-green-500">+<?= money_ngn($item['amount_kobo']) ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($pot['status'] === 'active' && $pot['contributed_weeks'] < $pot['duration_weeks']): ?>
        <div class="p-4 sticky bottom-20">
             <a href="pay_forward.php?pot_id=<?= $pot['id'] ?>" class="block w-full text-center py-4 rounded-2xl btn-accent font-semibold">
                Top up goal balance
            </a>
        </div>
        <?php endif; ?>

    </div>
    <?php require_once __DIR__ . '/../includes/templates/bottom_nav.php'; ?>
</div>

<?php require_once __DIR__ . '/../includes/templates/footer.php'; ?>
