<?php
$current_page = basename($_SERVER['PHP_SELF']);
$admin_name = $_SESSION['admin_name'] ?? 'Admin';

// Define navigation sections and items
$nav_menu = [
    'Main Menu' => [
        'dashboard.php' => 'Dashboard',
        'users.php' => 'User Management',
    ],
    'Approvals & Reviews' => [
        'pending_payments.php' => 'Pending Payments',
        'withdrawals.php' => 'Withdrawals',
    ],
    'User Activity' => [
        'pots.php' => 'Savings Pots',
        'transactions.php' => 'Transactions',
        'defaults.php' => 'Defaults',
    ],
    'Platform' => [
        'pot_plans.php' => 'Savings Plans',
        'reports.php' => 'Reports',
        'reconciliation.php' => 'Reconciliation',
        'audit_log.php' => 'Audit Log',
        'updates.php' => 'Platform Updates', // New link added here
        'settings.php' => 'Settings',
    ]
];
?>
<div class="hidden lg:flex lg:flex-shrink-0">
    <div class="flex flex-col w-64 bg-gray-800">
        <div class="flex items-center h-16 flex-shrink-0 px-4 bg-gray-900 text-white text-xl font-bold">
            <?= htmlspecialchars(APP_NAME) ?>
        </div>
        <div class="flex-1 flex flex-col overflow-y-auto">
            <nav class="flex-1 px-2 py-4">
                <?php foreach ($nav_menu as $section => $items): ?>
                    <div class="mt-4 first:mt-0">
                        <h3 class="px-2 text-xs font-semibold text-gray-400 uppercase tracking-wider"><?= $section ?></h3>
                        <div class="mt-1 space-y-1">
                            <?php foreach ($items as $file => $name): ?>
                                <a href="<?= htmlspecialchars($file) ?>" class="<?= $current_page == $file ? 'bg-gray-900 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' ?> group flex items-center px-2 py-2 text-sm font-medium rounded-md">
                                    <?= htmlspecialchars($name) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="flex-shrink-0 flex bg-gray-900 p-4 border-t border-gray-700">
            <div class="flex-shrink-0 group block">
                <div class="flex items-center">
                    <div><img class="inline-block h-9 w-9 rounded-full" src="https://placehold.co/40x40/718096/E2E8F0?text=A" alt=""></div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-white"><?= htmlspecialchars($admin_name) ?></p>
                        <a href="logout.php" class="text-xs font-medium text-gray-400 group-hover:text-gray-200">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

