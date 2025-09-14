<?php
$page_title = 'All Transactions';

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
$total_transactions = count_all_transactions($search);
$total_pages = ceil($total_transactions / $per_page);
$transactions = get_all_transactions($page, $per_page, $search);

$credit_types = ['funding', 'refund'];

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="flex justify-between items-center p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">All Transactions</h1>
            <form action="transactions.php" method="GET">
                <input type="text" name="search" placeholder="Search by user, type, ref..." value="<?= $search ?>" class="bg-gray-700 text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </form>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="border-b border-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">User</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Type</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Amount</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Provider / Ref</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Status</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach ($transactions as $tx): ?>
                            <tr>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-medium"><?= htmlspecialchars($tx['full_name']) ?></div>
                                    <div class="text-sm text-gray-400"><?= htmlspecialchars($tx['email']) ?></div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm capitalize"><?= str_replace('_', ' ', $tx['type']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm font-semibold <?= in_array($tx['type'], $credit_types) ? 'text-green-400' : 'text-red-400' ?>">
                                    <?= in_array($tx['type'], $credit_types) ? '+' : '-' ?><?= money_ngn($tx['amount_kobo']) ?>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-medium capitalize"><?= htmlspecialchars($tx['provider']) ?></div>
                                    <div class="text-sm text-gray-400 truncate" style="max-width: 150px;"><?= htmlspecialchars($tx['provider_ref'] ?? 'N/A') ?></div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php 
                                            switch($tx['status']) {
                                                case 'success': echo 'bg-green-900 text-green-300'; break;
                                                case 'failed': echo 'bg-red-900 text-red-300'; break;
                                                case 'pending': echo 'bg-yellow-900 text-yellow-300'; break;
                                                default: echo 'bg-gray-700 text-gray-300'; break;
                                            }
                                        ?>">
                                        <?= ucfirst($tx['status']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= date('M d, Y h:ia', strtotime($tx['created_at'])) ?></td>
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

