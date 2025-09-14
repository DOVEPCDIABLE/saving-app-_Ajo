<?php
$page_title = 'Reconciliation Tool';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

// Handle form submission
$provider = $_GET['provider'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$discrepancies = [];
$summary = '';

if (!empty($provider)) {
    $result = run_reconciliation($provider, $start_date, $end_date);
    $discrepancies = $result['discrepancies'];
    $summary = $result['summary'];
}

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">Reconciliation</h1>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                 <p class="text-sm text-gray-400 mb-4">This tool fetches transactions from a payment provider for a given period and compares them to your local database to find transactions that might be missing due to webhook failures.</p>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label for="provider" class="block text-sm font-medium text-gray-400">Provider</label>
                        <select name="provider" id="provider" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600">
                            <option value="">Select a provider</option>
                            <option value="paystack" <?= $provider == 'paystack' ? 'selected' : '' ?>>Paystack</option>
                            <!-- <option value="monnify">Monnify (coming soon)</option> -->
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
                        <button type="submit" class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg font-semibold">Run Reconciliation</button>
                    </div>
                </form>
            </div>

            <?php if (!empty($provider)): ?>
            <div class="mt-6 bg-gray-800 p-6 rounded-lg border border-gray-700">
                <h2 class="text-xl font-bold mb-4">Reconciliation Results</h2>
                <p class="text-gray-300 mb-4"><?= htmlspecialchars($summary) ?></p>

                <?php if (!empty($discrepancies)): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="border-b border-gray-700"><tr><th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Date</th><th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Provider Reference</th><th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Amount</th><th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">User Email</th><th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Reason</th></tr></thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach ($discrepancies as $item): ?>
                            <tr>
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= date('M d, Y h:ia', strtotime($item['paid_at'])) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap font-mono text-sm text-gray-400"><?= htmlspecialchars($item['reference']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap font-semibold"><?= money_ngn($item['amount']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap"><?= htmlspecialchars($item['customer_email']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-900 text-yellow-300">Missing in DB</span></td>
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

