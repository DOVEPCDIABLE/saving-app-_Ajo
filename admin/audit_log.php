<?php
$page_title = 'Audit Log';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Security check: Only full admins should be able to view the audit log.
if (!is_admin_logged_in() || $_SESSION['admin_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

// Pagination and Search logic
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['default' => 1]]);
$search = htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8');
$per_page = 20;
$total_logs = count_all_audit_logs($search);
$total_pages = ceil($total_logs / $per_page);
$logs = get_all_audit_logs($page, $per_page, $search);

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="flex justify-between items-center p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">Audit Log</h1>
            <form action="audit_log.php" method="GET">
                <input type="text" name="search" placeholder="Search by admin, action, or entity..." value="<?= $search ?>" class="bg-gray-700 text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </form>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                <p class="text-sm text-gray-400 mb-4">This log shows an immutable record of all significant actions performed by administrators.</p>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="border-b border-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Admin</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Action</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Entity</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">IP Address</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-12 text-gray-400">No audit logs found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <div class="font-medium"><?= htmlspecialchars($log['admin_name']) ?></div>
                                        <div class="text-sm text-gray-400"><?= htmlspecialchars($log['admin_email']) ?></div>
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm font-semibold text-yellow-300">
                                        <?= htmlspecialchars(ucwords(str_replace('_', ' ', $log['action']))) ?>
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm">
                                        <span class="font-medium"><?= htmlspecialchars(ucfirst($log['entity_type'] ?? 'N/A')) ?></span> #<?= htmlspecialchars($log['entity_id'] ?? 'N/A') ?>
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-400"><?= htmlspecialchars($log['ip_address']) ?></td>
                                    <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= date('M d, Y, h:ia', strtotime($log['created_at'])) ?></td>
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

