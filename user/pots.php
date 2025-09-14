<?php
$page_title = 'My Goals';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

// Fetch all pots for the list view
$all_pots = get_user_pots($user_id);

require_once __DIR__ . '/../includes/templates/header.php';
?>
<div class="min-h-screen">
    <div class="max-w-md mx-auto pb-20">
        <header class="p-4 flex justify-between items-center">
            <a href="dashboard.php" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <h1 class="text-lg font-bold"><?= htmlspecialchars($page_title) ?></h1>
            <a href="create_pot.php" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700 font-bold text-2xl">+</a>
        </header>

        <!-- Pots List View -->
        <div class="p-4">
             <?php $flash_message = get_flash_message(); if ($flash_message): ?>
            <div class="p-4 rounded-lg mb-4 <?= $flash_message['type'] === 'success' ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300' : 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300' ?>">
                <p><?= htmlspecialchars($flash_message['message']) ?></p>
            </div>
            <?php endif; ?>

            <div class="space-y-4">
                <?php if (empty($all_pots)): ?>
                    <div class="text-center py-12 card rounded-2xl">
                        <p class="text-secondary">You haven't set any savings goals yet.</p>
                        <a href="create_pot.php" class="mt-4 inline-block px-6 py-3 rounded-xl btn-accent font-semibold">Create Your First Goal</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($all_pots as $pot): ?>
                    <!-- UPDATED LINK to point to pot_details.php -->
                    <a href="pot_details.php?pot_id=<?= $pot['id'] ?>" class="card flex items-center p-4 rounded-2xl space-x-4 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        <div class="bg-gray-200 dark:bg-gray-600 w-16 h-16 rounded-xl flex items-center justify-center">
                             <svg class="w-8 h-8 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        </div>
                        <div class="flex-1">
                            <div class="flex justify-between">
                                <p class="font-bold"><?= htmlspecialchars($pot['name']) ?></p>
                                <?php if($pot['status'] == 'matured'): ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Matured</span>
                                <?php elseif($pot['status'] == 'paused'): ?>
                                     <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Paused</span>
                                <?php endif; ?>
                            </div>
                            <?php 
                                $total_saved = $pot['weekly_amount_kobo'] * $pot['contributed_weeks'];
                                $total_goal = $pot['weekly_amount_kobo'] * $pot['duration_weeks'];
                                $progress = ($total_goal > 0) ? ($total_saved / $total_goal) * 100 : 0; 
                            ?>
                            <div class="w-full bg-gray-200 rounded-full h-1.5 dark:bg-gray-600 mt-2">
                                <div class="bg-green-400 h-1.5 rounded-full" style="width: <?= $progress ?>%"></div>
                            </div>
                            <p class="text-sm text-secondary mt-1">
                                <span class="font-semibold text-primary dark:text-gray-50"><?= money_ngn($total_saved) ?></span> / <?= money_ngn($total_goal) ?>
                            </p>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php require_once __DIR__ . '/../includes/templates/bottom_nav.php'; ?>
</div>

<?php require_once __DIR__ . '/../includes/templates/footer.php'; ?>

