<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit();
}

$update_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$update = $update_id ? get_update_by_id($update_id) : null;
$page_title = $update ? 'Edit Update' : 'Create Update';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'])) {
        $data = [
            'id' => $update_id,
            'version' => trim(htmlspecialchars($_POST['version'])),
            'title' => trim(htmlspecialchars($_POST['title'])),
            'content' => trim($_POST['content']), // Allow some HTML/Markdown
            'is_published' => isset($_POST['is_published']) ? 1 : 0
        ];

        if ($update_id) {
            update_platform_update($data);
            set_flash_message('Update saved successfully.', 'success');
        } else {
            create_platform_update($data);
            set_flash_message('New update created successfully.', 'success');
        }
        header('Location: updates.php');
        exit();
    }
}

require_once __DIR__ . '/templates/header.php';
?>
<div class="flex h-screen bg-gray-900 text-white">
    <?php require_once __DIR__ . '/templates/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="p-6 bg-gray-800 border-b border-gray-700">
            <a href="updates.php" class="text-blue-400 hover:text-blue-300">&larr; Back to Updates</a>
            <h1 class="text-2xl font-bold mt-2"><?= $page_title ?></h1>
        </header>
        <main class="flex-1 overflow-y-auto p-6">
            <form method="POST" class="bg-gray-800 p-6 rounded-lg border border-gray-700 max-w-2xl">
                 <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-400">Version (e.g., 1.0.1)</label>
                        <input type="text" name="version" value="<?= htmlspecialchars($update['version'] ?? '') ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-400">Title</label>
                        <input type="text" name="title" value="<?= htmlspecialchars($update['title'] ?? '') ?>" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-400">Content (Markdown is supported)</label>
                        <textarea name="content" rows="10" class="mt-1 bg-gray-700 w-full rounded-lg p-2 border border-gray-600 font-mono"><?= htmlspecialchars($update['content'] ?? '') ?></textarea>
                    </div>
                    <div class="flex items-center">
                        <input type="checkbox" name="is_published" id="is_published" value="1" <?= (isset($update) && $update['is_published']) ? 'checked' : '' ?> class="h-4 w-4 text-blue-600 bg-gray-700 border-gray-600 rounded">
                        <label for="is_published" class="ml-2 block text-sm text-gray-300">Publish this update</label>
                    </div>
                </div>
                <div class="mt-6">
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded-lg font-semibold">Save Update</button>
                </div>
            </form>
        </main>
    </div>
</div>
<?php require_once __DIR__ . '/templates/footer.php'; ?>
