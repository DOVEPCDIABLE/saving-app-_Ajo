<?php
$page_title = $page_title ?? 'User Area';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - <?= htmlspecialchars(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- In-page Styles for App UI -->
    <style>
        /* Light Mode Variables (Default) */
        :root {
            --bg-primary: #F3F4F6; /* gray-100 */
            --bg-secondary: #FFFFFF; /* white */
            --text-primary: #111827; /* gray-900 */
            --text-secondary: #6B7280; /* gray-500 */
            --border-color: #E5E7EB; /* gray-200 */
            --accent-color: #2563EB; /* blue-600 */
            --accent-text: #FFFFFF;
            --card-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        /* Dark Mode Variables */
        .dark {
            --bg-primary: #111827; /* gray-900 */
            --bg-secondary: #1F2937; /* gray-800 */
            --text-primary: #F9FAFB; /* gray-50 */
            --text-secondary: #9CA3AF; /* gray-400 */
            --border-color: #374151; /* gray-700 */
            --accent-color: #3B82F6; /* blue-500 */
            --accent-text: #FFFFFF;
            --card-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.2), 0 4px 6px -2px rgba(0, 0, 0, 0.1);
        }

        body {
            background-color: var(--bg-primary);
            color: var(--text-primary);
            transition: background-color 0.3s, color 0.3s;
            font-family: 'Inter', sans-serif;
        }

        .card {
            background-color: var(--bg-secondary);
            border: 1px solid var(--border-color);
            box-shadow: var(--card-shadow);
            transition: background-color 0.3s, border-color 0.3s;
        }

        .text-secondary {
            color: var(--text-secondary);
        }

        .border-color {
            border-color: var(--border-color);
        }

        .btn-accent {
            background-color: var(--accent-color);
            color: var(--accent-text);
        }

        /* Bottom Navigation for Mobile */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 60px;
            background-color: var(--bg-secondary);
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: space-around;
            align-items: center;
            z-index: 50;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
        }

        .dark .bottom-nav {
            box-shadow: 0 -2px 10px rgba(0,0,0,0.3);
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            color: var(--text-secondary);
            font-size: 0.75rem;
            line-height: 1rem;
            padding: 4px;
            text-decoration: none;
        }

        .nav-item.active {
            color: var(--accent-color);
        }

        /* Announcement Ticker */
        .ticker-wrap {
            width: 100%;
            overflow: hidden;
            background-color: var(--accent-color);
            color: var(--accent-text);
            padding: 10px 0;
            font-size: 0.875rem;
        }

        .ticker {
            display: inline-block;
            white-space: nowrap;
            padding-left: 100%;
            animation: ticker 25s linear infinite;
        }

        @keyframes ticker {
            0% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }
    </style>
    
    <script>
        // Theme switcher logic
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="h-full">

<?php
// This logic fetches user data to display a relevant announcement.
// It relies on the including page to have already loaded functions.php.
$announcement = '';
if (function_exists('is_user_logged_in') && is_user_logged_in()) {
    $header_user = function_exists('get_user_by_id') ? get_user_by_id($_SESSION['user_id']) : null;
    if ($header_user) {
        switch ($header_user['status']) {
            case 'pending_approval':
                $announcement = 'Your payment proof is currently under review. Account activation may take up to 24 hours.';
                break;
            case 'active':
                // You can add any general announcement for active users here.
                // $announcement = 'Welcome back! Tip: You can create multiple savings pots for different goals.';
                break;
             case 'suspended':
                $announcement = 'Your account has been suspended. Please contact support for assistance.';
                break;
        }
    }
}
?>

<?php if ($announcement): ?>
<div class="ticker-wrap">
    <div class="ticker"><?= htmlspecialchars($announcement) ?></div>
</div>
<?php endif; ?>

