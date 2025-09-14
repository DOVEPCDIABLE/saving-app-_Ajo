<?php
$page_title = 'Edit User';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

$user_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$user_id || !($user = get_user_by_id($user_id))) {
    header('Location: users.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    if (verify_csrf_token($_POST['csrf_token'])) {
        $full_name = trim(htmlspecialchars($_POST['full_name']));
        $phone = trim(htmlspecialchars($_POST['phone']));
        $status = in_array($_POST['status'], ['active', 'pending_approval', 'suspended']) ? $_POST['status'] : 'pending_approval';
        
        update_user_details_by_admin($user_id, $full_name, $phone, $status);
        set_flash_message('User details updated successfully.', 'success');
        header('Location: user_edit.php?id=' . $user_id);
        exit();
    }
}

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="p-6 bg-gray-800 border-b border-gray-700">
            <a href="users.php" class="text-blue-400 hover:text-blue-300">&larr; Back to Users</a>
            <h1 class="text-2xl font-bold mt-2">Edit User: <?= htmlspecialchars($user['full_name']) ?></h1>
        </header>
        <main class="flex-1 overflow-y-auto p-6">
            <?php $flash = get_flash_message(); if($flash): ?>
            <div class="p-4 mb-6 rounded-md bg-green-800 text-green-200"><?= $flash['message'] ?></div>
            <?php endif; ?>
            <form method="POST" class="bg-gray-800 p-6 rounded-lg border border-gray-700 max-w-lg">
                 <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-400">Full Name</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600">
                    </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-400">Phone</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600">
                    </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-400">Status</label>
                        <select name="status" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600">
                            <option value="active" <?= $user['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="pending_approval" <?= $user['status'] == 'pending_approval' ? 'selected' : '' ?>>Pending Approval</option>
                            <option value="suspended" <?= $user['status'] == 'suspended' ? 'selected' : '' ?>>Suspended</option>
                        </select>
                    </div>
                </div>
                <div class="mt-6">
                    <button type="submit" name="update_user" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg font-semibold">Save Changes</button>
                </div>
            </form>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/templates/footer.php'; ?>
