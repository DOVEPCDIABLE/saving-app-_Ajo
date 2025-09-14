<?php
$page_title = 'User Management';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

// Handle User Status Change (Ban/Unban)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    if (verify_csrf_token($_POST['csrf_token'])) {
        $user_id_to_change = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $new_status = $_POST['new_status'] === 'suspended' ? 'suspended' : 'active';
        update_user_status_by_admin($user_id_to_change, $new_status);
        set_flash_message("User status has been updated.", 'success');
        header('Location: users.php');
        exit();
    }
}

// Pagination and Search
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['default' => 1]]);
// FIX: Ensure the search variable is a string before trimming
$search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_SPECIAL_CHARS) ?? '';
$search = trim($search_term);
$per_page = 15;
$total_users = count_all_users($search);
$total_pages = ceil($total_users / $per_page);
$users = get_all_users($page, $per_page, $search);

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="flex justify-between items-center p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">User Management</h1>
            <form action="users.php" method="GET">
                <input type="text" name="search" placeholder="Search by name or email..." value="<?= htmlspecialchars($search ?? '') ?>" class="bg-gray-700 text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </form>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <?php $flash = get_flash_message(); if($flash): ?>
            <div class="p-4 mb-6 rounded-md bg-green-800 text-green-200"><?= $flash['message'] ?></div>
            <?php endif; ?>
            <div class="bg-gray-800 p-6 rounded-lg border border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="border-b border-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">User</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Status</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Date Joined</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-400 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-medium"><?= htmlspecialchars($user['full_name']) ?></div>
                                    <div class="text-sm text-gray-400"><?= htmlspecialchars($user['email']) ?></div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?= $user['status'] === 'active' ? 'bg-green-900 text-green-300' : ($user['status'] === 'suspended' ? 'bg-red-900 text-red-300' : 'bg-yellow-900 text-yellow-300') ?>">
                                        <?= ucfirst(str_replace('_', ' ', $user['status'])) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-300"><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm space-x-2">
                                    <a href="user_edit.php?id=<?= $user['id'] ?>" class="text-blue-400 hover:text-blue-300">Edit</a>
                                    <form action="users.php" method="POST" class="inline-block" onsubmit="return confirm('Are you sure?');">
                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                        <?php if ($user['status'] !== 'suspended'): ?>
                                            <input type="hidden" name="new_status" value="suspended">
                                            <button type="submit" name="change_status" class="text-red-400 hover:text-red-300">Suspend</button>
                                        <?php else: ?>
                                            <input type="hidden" name="new_status" value="active">
                                            <button type="submit" name="change_status" class="text-green-400 hover:text-green-300">Unsuspend</button>
                                        <?php endif; ?>
                                    </form>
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

