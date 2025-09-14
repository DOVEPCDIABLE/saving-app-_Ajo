<?php
$page_title = 'User Savings Pots';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

// Pagination and Search
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['default' => 1]]);
$search = htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8');
$per_page = 15;
$total_pots = count_all_savings_pots($search);
$total_pages = ceil($total_pots / $per_page);
$pots = get_all_savings_pots($page, $per_page, $search);

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="flex justify-between items-center p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">User Savings Pots</h1>
            <form action="pots.php" method="GET">
                <input type="text" name="search" placeholder="Search by pot or user name..." value="<?= $search ?>" class="bg-gray-700 text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </form>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="border-b border-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Pot Name</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">User</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Progress</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Total Saved</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach ($pots as $pot): ?>
                            <tr>
                                <td class="py-4 px-4 whitespace-nowrap font-medium"><?= htmlspecialchars($pot['name']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-medium"><?= htmlspecialchars($pot['full_name']) ?></div>
                                    <div class="text-sm text-gray-400"><?= htmlspecialchars($pot['email']) ?></div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= $pot['contributed_weeks'] ?> / <?= $pot['duration_weeks'] ?> weeks</td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm font-semibold"><?= money_ngn($pot['contributed_weeks'] * $pot['weekly_amount_kobo']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php 
                                            switch($pot['status']) {
                                                case 'active': echo 'bg-blue-900 text-blue-300'; break;
                                                case 'matured': echo 'bg-green-900 text-green-300'; break;
                                                case 'closed': echo 'bg-gray-700 text-gray-300'; break;
                                                case 'paused': echo 'bg-yellow-900 text-yellow-300'; break;
                                            }
                                        ?>">
                                        <?= ucfirst($pot['status']) ?>
                                    </span>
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

