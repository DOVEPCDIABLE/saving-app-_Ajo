<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

$plan_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$plan = $plan_id ? get_pot_plan_by_id($plan_id) : null;
$page_title = $plan ? 'Edit Savings Plan' : 'Create Savings Plan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'])) {
        $data = [
            'id' => $plan_id,
            'plan_name' => trim(htmlspecialchars($_POST['plan_name'])),
            'description' => trim(htmlspecialchars($_POST['description'])),
            'duration_weeks' => filter_input(INPUT_POST, 'duration_weeks', FILTER_VALIDATE_INT),
            'roi_percentage' => filter_input(INPUT_POST, 'roi_percentage', FILTER_VALIDATE_FLOAT),
            'weekly_amount_kobo' => filter_input(INPUT_POST, 'weekly_amount', FILTER_VALIDATE_INT) * 100,
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];

        if ($plan_id) { // Update existing plan
            update_pot_plan($data);
            set_flash_message('Plan updated successfully.', 'success');
        } else { // Create new plan
            create_pot_plan($data);
            set_flash_message('New plan created successfully.', 'success');
        }
        header('Location: pot_plans.php');
        exit();
    }
}

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="p-6 bg-gray-800 border-b border-gray-700">
            <a href="pot_plans.php" class="text-blue-400 hover:text-blue-300">&larr; Back to Plans</a>
            <h1 class="text-2xl font-bold mt-2"><?= $page_title ?></h1>
        </header>
        <main class="flex-1 overflow-y-auto p-6">
            <form method="POST" class="bg-gray-800 p-6 rounded-lg border border-gray-700 max-w-lg">
                 <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-400">Plan Name</label>
                        <input type="text" name="plan_name" value="<?= htmlspecialchars($plan['plan_name'] ?? '') ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-400">Description</label>
                        <textarea name="description" rows="3" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600"><?= htmlspecialchars($plan['description'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-400">Duration (in weeks)</label>
                        <input type="number" name="duration_weeks" value="<?= $plan['duration_weeks'] ?? '' ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600" required>
                    </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-400">ROI (%)</label>
                        <input type="number" name="roi_percentage" step="0.01" value="<?= $plan['roi_percentage'] ?? '0.00' ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600" required>
                    </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-400">Weekly Amount (<?= NGN_CURRENCY_SYMBOL ?>)</label>
                        <input type="number" name="weekly_amount" value="<?= ($plan['weekly_amount_kobo'] ?? 10000) / 100 ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600" required>
                    </div>
                    <div class="flex items-center">
                        <input type="checkbox" name="is_active" id="is_active" value="1" <?= (isset($plan) && $plan['is_active']) || !isset($plan) ? 'checked' : '' ?> class="h-4 w-4 text-blue-600 bg-gray-700 border-gray-600 rounded">
                        <label for="is_active" class="ml-2 block text-sm text-gray-300">Active</label>
                    </div>
                </div>
                <div class="mt-6">
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg font-semibold">Save Plan</button>
                </div>
            </form>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/templates/footer.php'; ?>

