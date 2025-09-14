<?php
$page_title = 'All Defaults';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

// Pagination and Search
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['default' => 1]]);
$search = htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8');
$per_page = 20;
$total_defaults = count_all_defaults($search);
$total_pages = ceil($total_defaults / $per_page);
$defaults = get_all_defaults($page, $per_page, $search);

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="flex justify-between items-center p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">All Defaults</h1>
            <form action="defaults.php" method="GET">
                <input type="text" name="search" placeholder="Search by user or pot name..." value="<?= $search ?>" class="bg-gray-700 text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </form>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="border-b border-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">User</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Pot Name</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Amount Missed</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Date Missed</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php if (empty($defaults)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-12 text-gray-400">No defaults found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($defaults as $default): ?>
                                <tr>
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="font-medium"><?= htmlspecialchars($default['full_name']) ?></div>
                                        <div class="text-sm text-gray-400"><?= htmlspecialchars($default['email']) ?></div>
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap font-medium text-gray-300"><?= htmlspecialchars($default['pot_name']) ?></td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm font-semibold text-red-400"><?= money_ngn($default['amount_kobo']) ?></td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= date('M d, Y', strtotime($default['defaulted_on'])) ?></td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm">
                                        <?php if ($default['resolved_on']): ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-900 text-green-300">
                                                Resolved
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-900 text-red-300">
                                                Unresolved
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/templates/footer.php'; ?>

