<?php
$page_title = 'Savings Plans Management';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

// Fetch all created pot plans
$plans = get_all_pot_plans();

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="flex justify-between items-center p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">Savings Plans</h1>
            <a href="pot_plan_edit.php" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg font-semibold">Create New Plan</a>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <?php $flash = get_flash_message(); if($flash): ?>
            <div class="p-4 mb-6 rounded-md <?= $flash['type'] === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?>"><?= htmlspecialchars($flash['message']) ?></div>
            <?php endif; ?>
            <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="border-b border-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Plan Name</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Duration</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">ROI</th>
                                <!-- FIX: Updated table header -->
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Weekly Amount</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Status</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach ($plans as $plan): ?>
                            <tr>
                                <td class="py-4 px-4 whitespace-nowrap font-medium"><?= htmlspecialchars($plan['plan_name']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= $plan['duration_weeks'] ?> Weeks</td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= $plan['roi_percentage'] ?>%</td>
                                <!-- FIX: Changed min_weekly_amount_kobo to weekly_amount_kobo -->
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= money_ngn($plan['weekly_amount_kobo']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $plan['is_active'] ? 'bg-green-900 text-green-300' : 'bg-gray-700 text-gray-300' ?>">
                                        <?= $plan['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm">
                                    <a href="pot_plan_edit.php?id=<?= $plan['id'] ?>" class="text-blue-400 hover:text-blue-300">Edit</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/templates/footer.php'; ?>

