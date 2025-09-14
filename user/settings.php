<?php
$page_title = 'Settings';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

$profile_errors = [];
$password_errors = [];

// Handle Profile Information Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $profile_errors[] = 'Invalid security token.';
    } else {
        $full_name = trim(htmlspecialchars($_POST['full_name'] ?? ''));
        $phone = trim(htmlspecialchars($_POST['phone'] ?? ''));

        if (empty($full_name)) $profile_errors[] = 'Full name is required.';
        if (empty($phone)) $profile_errors[] = 'Phone number is required.';

        if (empty($profile_errors)) {
            if (update_user_profile($user_id, $full_name, $phone)) {
                set_flash_message('Profile updated successfully!', 'success');
                header('Location: settings.php');
                exit();
            } else {
                $profile_errors[] = 'Could not update profile. Please try again.';
            }
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $password_errors[] = 'Invalid security token.';
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $password_errors[] = 'All password fields are required.';
        } elseif ($new_password !== $confirm_password) {
            $password_errors[] = 'New passwords do not match.';
        } elseif (strlen($new_password) < 8) {
            $password_errors[] = 'New password must be at least 8 characters long.';
        }

        if (empty($password_errors)) {
            $result = change_user_password($user_id, $current_password, $new_password);
            if ($result['success']) {
                set_flash_message($result['message'], 'success');
                header('Location: settings.php');
                exit();
            } else {
                $password_errors[] = $result['message'];
            }
        }
    }
}


require_once __DIR__ . '/../includes/templates/header.php';
?>

<div class="min-h-screen">
    <div class="max-w-md mx-auto pb-20">
        
        <header class="p-4 flex justify-between items-center sticky top-0" style="background-color: var(--bg-primary);">
            <a href="dashboard.php" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <h1 class="text-lg font-bold"><?= htmlspecialchars($page_title) ?></h1>
            <div class="w-10"></div> <!-- Spacer -->
        </header>

        <div class="p-4 space-y-6">
            <?php $flash_message = get_flash_message(); if ($flash_message): ?>
            <div class="p-4 rounded-lg <?= $flash_message['type'] === 'success' ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300' : 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300' ?>">
                <p><?= htmlspecialchars($flash_message['message']) ?></p>
            </div>
            <?php endif; ?>

            <!-- Profile Information -->
            <div class="card rounded-2xl p-6">
                <h2 class="font-bold text-lg mb-4">Profile Information</h2>
                <?php if (!empty($profile_errors)): ?>
                <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300 text-sm">
                    <ul class="list-disc pl-5"><?php foreach ($profile_errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
                </div>
                <?php endif; ?>
                <form action="settings.php" method="POST" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <div>
                        <label for="email" class="block text-sm font-medium text-secondary">Email Address</label>
                        <input type="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-gray-100 dark:bg-gray-700 cursor-not-allowed" readonly>
                    </div>
                    <div>
                        <label for="full_name" class="block text-sm font-medium text-secondary">Full Name</label>
                        <input type="text" name="full_name" id="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium text-secondary">Phone Number</label>
                        <input type="tel" name="phone" id="phone" value="<?= htmlspecialchars($user['phone']) ?>" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div class="pt-2">
                        <button type="submit" name="update_profile" class="w-full text-center py-3 rounded-xl btn-accent font-semibold">Save Changes</button>
                    </div>
                </form>
            </div>

            <!-- Change Password -->
            <div class="card rounded-2xl p-6">
                <h2 class="font-bold text-lg mb-4">Change Password</h2>
                <?php if (!empty($password_errors)): ?>
                <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300 text-sm">
                    <ul class="list-disc pl-5"><?php foreach ($password_errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
                </div>
                <?php endif; ?>
                <form action="settings.php" method="POST" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <div>
                        <label for="current_password" class="block text-sm font-medium text-secondary">Current Password</label>
                        <input type="password" name="current_password" id="current_password" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div>
                        <label for="new_password" class="block text-sm font-medium text-secondary">New Password</label>
                        <input type="password" name="new_password" id="new_password" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-secondary">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div class="pt-2">
                        <button type="submit" name="change_password" class="w-full text-center py-3 rounded-xl btn-accent font-semibold">Update Password</button>
                    </div>
                </form>
            </div>
            
            <!-- Logout -->
            <div class="p-4">
                 <a href="../logout.php" class="w-full block text-center py-3 rounded-xl font-semibold text-red-600 bg-red-100 dark:bg-red-900 dark:text-red-300 hover:bg-red-200 dark:hover:bg-red-800">
                    Logout
                </a>
            </div>
        </div>
    </div>
    <?php require_once __DIR__ . '/../includes/templates/bottom_nav.php'; ?>
</div>
<?php require_once __DIR__ . '/../includes/templates/footer.php'; ?>

