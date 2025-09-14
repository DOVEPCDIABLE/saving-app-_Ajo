<?php
$page_title = 'Missed Payments';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

// Fetch all defaults for the logged-in user
$defaults = get_user_defaults($user_id);

require_once __DIR__ . '/../includes/templates/header.php';
?>

<div class="flex h-screen bg-gray-100">
    <?php require_once __DIR__ . '/../includes/templates/sidebar.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="flex justify-between items-center p-6 bg-white border-b-2 border-gray-200">
            <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($page_title) ?></h1>
        </header>

        <main class="flex-1 overflow-y-auto bg-gray-100 p-6">
            <div class="container mx-auto max-w-4xl">
                <div class="bg-white p-8 rounded-2xl shadow-lg w-full">
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Your Defaults History</h2>
                    <p class="text-sm text-gray-600 mb-6">This page shows a list of all weekly contributions you have missed. You can catch up on these payments from the specific pot's detail page.</p>

                    <?php if (empty($defaults)): ?>
                        <div class="text-center py-12 border-2 border-dashed border-gray-300 rounded-lg">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path vector-effect="non-scaling-stroke" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">No Missed Payments</h3>
                            <p class="mt-1 text-sm text-gray-500">Great job! You are up to date on all your savings.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pot Name</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Week No.</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount Missed</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Missed</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($defaults as $default): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                <a href="pots.php?pot_id=<?= $default['pot_id'] ?>" class="text-blue-600 hover:text-blue-800">
                                                    <?= htmlspecialchars($default['pot_name']) ?>
                                                </a>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($default['week_no']) ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-medium"><?= money_ngn($default['amount_kobo']) ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('M d, Y', strtotime($default['defaulted_on'])) ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                <?php if ($default['resolved_on']): ?>
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                        Resolved
                                                    </span>
                                                <?php else: ?>
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                        Unresolved
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/templates/footer.php'; ?>
