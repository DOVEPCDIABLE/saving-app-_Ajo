<?php
$page_title = 'Admin Dashboard';

// All admin files are in the /admin/ folder, so paths need to go up one level.
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Security: Ensure an admin is logged in.
if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

// Fetch dashboard statistics using new helper functions
$total_users = get_dashboard_stat('total_users');
$pending_approvals = get_dashboard_stat('pending_approvals');
$new_users_monthly = get_dashboard_stat('new_users_monthly');
$total_savings = get_dashboard_stat('total_savings');

// Fetch data for the charts
$weekly_registrations = get_weekly_registrations_data();
$pot_status_distribution = get_pot_status_distribution_data();
$recent_users = get_recent_users(5);


require_once __DIR__ . '/templates/header.php';
?>

<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="flex justify-between items-center p-6 bg-gray-800 border-b border-gray-700">
            <div>
                <h1 class="text-2xl font-bold">Dashboard</h1>
                <p class="text-sm text-gray-400">Here is today's report and performances</p>
            </div>
            <div class="flex items-center space-x-4">
                <button id="theme-toggle" class="p-2 rounded-full hover:bg-gray-700">
                    <svg id="theme-toggle-light-icon" class="w-6 h-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <svg id="theme-toggle-dark-icon" class="w-6 h-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                </button>
            </div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <!-- Stat Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                    <h3 class="text-sm font-medium text-gray-400">Total Users</h3>
                    <p class="text-3xl font-bold mt-2"><?= number_format($total_users) ?></p>
                </div>
                <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                    <h3 class="text-sm font-medium text-gray-400">Pending Approvals</h3>
                    <p class="text-3xl font-bold mt-2"><?= number_format($pending_approvals) ?></p>
                </div>
                <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                    <h3 class="text-sm font-medium text-gray-400">New Users (This Month)</h3>
                    <p class="text-3xl font-bold mt-2"><?= number_format($new_users_monthly) ?></p>
                </div>
                <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                    <h3 class="text-sm font-medium text-gray-400">Total Savings Value</h3>
                    <p class="text-3xl font-bold mt-2"><?= money_ngn($total_savings) ?></p>
                </div>
            </div>

            <!-- Charts -->
            <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 mt-6">
                <div class="lg:col-span-3 bg-gray-800 p-6 rounded-lg border border-gray-700">
                    <h3 class="font-bold text-lg mb-4">Weekly User Registrations</h3>
                    <canvas id="registrationsChart"></canvas>
                </div>
                <div class="lg:col-span-2 bg-gray-800 p-6 rounded-lg border border-gray-700">
                     <h3 class="font-bold text-lg mb-4">Pot Status Distribution</h3>
                    <canvas id="potStatusChart"></canvas>
                </div>
            </div>

            <!-- Recent Users Table -->
            <div class="mt-6 bg-gray-800 p-6 rounded-lg border border-gray-700">
                 <h3 class="font-bold text-lg mb-4">Recent Users</h3>
                 <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="border-b border-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">User ID</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Full Name</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Email</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Status</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Date Joined</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td class="py-4 px-4 whitespace-nowrap text-sm">#<?= $user['id'] ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm font-medium"><?= htmlspecialchars($user['full_name']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= htmlspecialchars($user['email']) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?= $user['status'] === 'active' ? 'bg-green-900 text-green-300' : 'bg-yellow-900 text-yellow-300' ?>">
                                        <?= ucfirst($user['status']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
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
