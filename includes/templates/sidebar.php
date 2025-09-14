<?php
// Get the current page filename to apply the active class
$current_page = basename($_SERVER['PHP_SELF']);

$nav_items = [
    'dashboard.php' => 'Dashboard',
    'pots.php' => 'My Savings Pots',
    'transactions.php' => 'Transactions',
    'settings.php' => 'Settings',
    'defaults.php' => 'Defaults',
];
?>
<div class="hidden md:flex md:flex-shrink-0">
    <div class="flex flex-col w-64">
        <div class="flex items-center h-16 flex-shrink-0 px-4 bg-blue-800 text-white text-2xl font-bold">
            <?= htmlspecialchars(APP_NAME) ?>
        </div>
        <div class="flex-1 flex flex-col overflow-y-auto bg-blue-700">
            <nav class="flex-1 px-2 py-4 space-y-1">
                <?php foreach ($nav_items as $file => $name): ?>
                    <?php
                        $is_active = ($current_page === $file);
                        $link_classes = $is_active
                            ? 'bg-blue-800 text-white'
                            : 'text-blue-100 hover:bg-blue-600 hover:text-white';
                    ?>
                    <a href="<?= htmlspecialchars($file) ?>" class="<?= $link_classes ?> group flex items-center px-2 py-2 text-sm font-medium rounded-md">
                        <?= htmlspecialchars($name) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </div>
</div>

