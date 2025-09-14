<?php
$page_title = 'Reports';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

// Handle form submission
$report_type = $_GET['report_type'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$report_data = [];
$report_title = '';

if (!empty($report_type)) {
    switch ($report_type) {
        case 'user_registrations':
            $report_title = 'User Registrations Report';
            $report_data = get_user_registrations_report($start_date, $end_date);
            break;
        case 'financial_summary':
            $report_title = 'Financial Summary Report';
            $report_data = get_financial_summary_report($start_date, $end_date);
            break;
    }
}


require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">Reports</h1>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label for="report_type" class="block text-sm font-medium text-gray-400">Report Type</label>
                        <select name="report_type" id="report_type" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600">
                            <option value="">Select a report</option>
                            <option value="user_registrations" <?= $report_type == 'user_registrations' ? 'selected' : '' ?>>User Registrations</option>
                            <option value="financial_summary" <?= $report_type == 'financial_summary' ? 'selected' : '' ?>>Financial Summary</option>
                        </select>
                    </div>
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-400">Start Date</label>
                        <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($start_date) ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600">
                    </div>
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-400">End Date</label>
                        <input type="date" name="end_date" id="end_date" value="<?= htmlspecialchars($end_date) ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600">
                    </div>
                    <div>
                        <button type="submit" class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg font-semibold">Generate Report</button>
                    </div>
                </form>
            </div>

            <?php if (!empty($report_data)): ?>
            <div class="mt-6 bg-gray-800 p-6 rounded-lg border border-gray-700">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold"><?= htmlspecialchars($report_title) ?></h2>
                    <a href="export_csv.php?<?= http_build_query($_GET) ?>" class="px-4 py-2 bg-green-600 hover:bg-green-700 rounded-lg font-semibold text-sm">Export to CSV</a>
                </div>

                <!-- Display Financial Summary -->
                <?php if ($report_type === 'financial_summary'): ?>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-gray-700 p-4 rounded-lg"><h3 class="text-gray-400">Total Funding</h3><p class="text-2xl font-bold"><?= money_ngn($report_data['total_funding']) ?></p></div>
                        <div class="bg-gray-700 p-4 rounded-lg"><h3 class="text-gray-400">Total Registration Fees</h3><p class="text-2xl font-bold"><?= money_ngn($report_data['total_reg_fees']) ?></p></div>
                        <div class="bg-gray-700 p-4 rounded-lg"><h3 class="text-gray-400">Total Withdrawals</h3><p class="text-2xl font-bold"><?= money_ngn($report_data['total_withdrawals']) ?></p></div>
                    </div>
                <?php endif; ?>

                <!-- Display User Registrations -->
                <?php if ($report_type === 'user_registrations'): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="border-b border-gray-700"><tr><th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Name</th><th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Email</th><th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Status</th><th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Date Joined</th></tr></thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach ($report_data as $user): ?>
                            <tr>
                                <td class="py-4 px-4 whitespace-nowrap font-medium"><?= htmlspecialchars($user['full_name']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-gray-300"><?= htmlspecialchars($user['email']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $user['status'] === 'active' ? 'bg-green-900 text-green-300' : 'bg-yellow-900 text-yellow-300' ?>"><?= ucfirst($user['status']) ?></span></td>
                                <td class="py-4 px-4 whitespace-nowrap text-gray-300"><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/templates/footer.php'; ?>

