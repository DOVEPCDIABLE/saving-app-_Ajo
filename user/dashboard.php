<?php
$page_title = 'Dashboard';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = get_user_by_id($user_id);

if (!$user) {
    header('Location: ../logout.php');
    exit();
}

$balance_kobo = user_balance($user_id);
$active_pots = get_user_pots($user_id, 'active');

require_once __DIR__ . '/../includes/templates/header.php';
?>

<div class="min-h-screen">
    <div class="max-w-md mx-auto pb-20"> <!-- Padding-bottom to avoid overlap with bottom nav -->
        
        <!-- Top Header -->
        <header class="p-4 flex justify-between items-center">
            <div class="flex items-center space-x-3">
                <img src="https://placehold.co/40x40/E2E8F0/4A5568?text=<?= substr($user['full_name'], 0, 1) ?>" alt="Avatar" class="w-10 h-10 rounded-full">
                <div>
                    <p class="text-sm text-secondary">Hello, <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?>!</p>
                    <h1 class="text-lg font-bold">Turn dreams into balance</h1>
                </div>
            </div>
            <button id="theme-toggle" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700">
                <!-- Sun Icon -->
                <svg id="theme-toggle-light-icon" class="w-6 h-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <!-- Moon Icon -->
                <svg id="theme-toggle-dark-icon" class="w-6 h-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
            </button>
        </header>

        <!-- Balance Card -->
        <div class="p-4">
            <div class="card rounded-2xl p-6">
                <p class="text-sm text-secondary">Current Balance (NGN)</p>
                <div class="flex items-center justify-between mt-2">
                    <p class="text-4xl font-bold"><?= money_ngn($balance_kobo) ?></p>
                    <a href="fund_wallet.php" class="bg-green-400 text-gray-900 w-10 h-10 rounded-full flex items-center justify-center text-2xl font-bold hover:bg-green-500">+</a>
                </div>
            </div>
        </div>

        <!-- My Goals Section -->
        <div class="p-4">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold">My Goals</h2>
                <a href="pots.php" class="text-sm text-secondary hover:text-blue-500">View All</a>
            </div>

            <div class="space-y-4">
                <?php if (empty($active_pots)): ?>
                    <div class="text-center py-8">
                        <p class="text-secondary">You haven't set any savings goals yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($active_pots as $pot): ?>
                    <a href="pots.php?pot_id=<?= $pot['id'] ?>" class="card flex items-center p-4 rounded-2xl space-x-4 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        <div class="bg-gray-200 dark:bg-gray-600 w-16 h-16 rounded-xl flex items-center justify-center">
                             <svg class="w-8 h-8 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        </div>
                        <div class="flex-1">
                            <p class="font-bold"><?= htmlspecialchars($pot['name']) ?></p>
                            <?php $progress = ($pot['contributed_weeks'] / $pot['duration_weeks']) * 100; ?>
                            <div class="w-full bg-gray-200 rounded-full h-1.5 dark:bg-gray-600 mt-2">
                                <div class="bg-green-400 h-1.5 rounded-full" style="width: <?= $progress ?>%"></div>
                            </div>
                            <p class="text-sm text-secondary mt-1">
                                <span class="font-semibold text-primary dark:text-gray-50"><?= money_ngn($pot['weekly_amount_kobo'] * $pot['contributed_weeks']) ?></span> / <?= money_ngn($pot['weekly_amount_kobo'] * $pot['duration_weeks']) ?>
                            </p>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

             <a href="create_pot.php" class="mt-6 block w-full text-center py-4 rounded-2xl btn-accent font-semibold">
                + New Goal
            </a>
        </div>
    </div>

    <?php require_once __DIR__ . '/../includes/templates/bottom_nav.php'; ?>
</div>

<script>
    // Theme Toggler Script
    const themeToggleBtn = document.getElementById('theme-toggle');
    const lightIcon = document.getElementById('theme-toggle-light-icon');
    const darkIcon = document.getElementById('theme-toggle-dark-icon');

    // Set initial icon visibility
    if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        lightIcon.classList.remove('hidden');
    } else {
        darkIcon.classList.remove('hidden');
    }

    themeToggleBtn.addEventListener('click', function() {
        // toggle icons
        lightIcon.classList.toggle('hidden');
        darkIcon.classList.toggle('hidden');

        // if set via local storage previously
        if (localStorage.getItem('theme')) {
            if (localStorage.getItem('theme') === 'light') {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            }
        // if NOT set via local storage previously
        } else {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
        }
    });
</script>

