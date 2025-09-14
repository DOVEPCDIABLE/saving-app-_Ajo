<?php
$page_title = 'Platform Settings';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Security check: Only full admins can change settings.
if (!is_admin_logged_in() || $_SESSION['admin_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

// Handle form submission to update settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token($_POST['csrf_token'])) {
    // Prepare the settings data for update
    $settings_to_update = [
        'registration_fee_kobo' => filter_input(INPUT_POST, 'registration_fee', FILTER_VALIDATE_INT) * 100,
        'weekly_debit_day' => filter_input(INPUT_POST, 'weekly_debit_day', FILTER_VALIDATE_INT)
    ];

    // Call the update function and set a flash message
    if (update_settings($settings_to_update)) {
        set_flash_message('Settings updated successfully.', 'success');
        log_admin_action($_SESSION['admin_id'], 'update_platform_settings', 'settings', null, $settings_to_update);
    } else {
        set_flash_message('Failed to update settings.', 'error');
    }
    // Redirect to prevent form resubmission
    header('Location: settings.php');
    exit();
}

// Fetch current settings to display in the form
$settings = get_all_settings();
$days_of_week = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="p-6 bg-gray-800 border-b border-gray-700">
            <h1 class="text-2xl font-bold">Platform Settings</h1>
        </header>
        <main class="flex-1 overflow-y-auto p-6">
            <?php $flash = get_flash_message(); if($flash): ?>
            <div class="p-4 mb-6 rounded-md <?= $flash['type'] === 'success' ? 'bg-green-800 text-green-200' : 'bg-red-800 text-red-200' ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
            <?php endif; ?>
            <form method="POST" class="bg-gray-800 p-6 rounded-lg border border-gray-700 max-w-lg">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                <div class="space-y-6">
                    <div>
                        <label for="registration_fee" class="block text-sm font-medium text-gray-400">Registration Fee (<?= NGN_CURRENCY_SYMBOL ?>)</label>
                        <input type="number" name="registration_fee" id="registration_fee" value="<?= ($settings['registration_fee_kobo'] ?? 100000) / 100 ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600" required>
                        <p class="mt-1 text-xs text-gray-500">The one-time fee new users must pay to activate their account.</p>
                    </div>
                    <div>
                        <label for="weekly_debit_day" class="block text-sm font-medium text-gray-400">Global Weekly Debit Day</label>
                        <select name="weekly_debit_day" id="weekly_debit_day" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600">
                            <?php foreach($days_of_week as $day_index => $day_name): ?>
                                <option value="<?= $day_index ?>" <?= (isset($settings['weekly_debit_day']) && $settings['weekly_debit_day'] == $day_index) ? 'selected' : '' ?>>
                                    <?= $day_name ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="mt-1 text-xs text-gray-500">The day of the week automatic savings contributions will be processed.</p>
                    </div>
                </div>
                <div class="mt-8 border-t border-gray-700 pt-6">
                    <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 rounded-lg font-semibold">Save Settings</button>
                </div>
            </form>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/templates/footer.php'; ?>

