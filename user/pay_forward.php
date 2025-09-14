<?php
$page_title = 'Pay Forward';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pot_id = filter_input(INPUT_GET, 'pot_id', FILTER_VALIDATE_INT);

if (!$pot_id) {
    header('Location: pots.php');
    exit();
}

// Securely fetch the pot to ensure the user owns it
$pot = get_pot_by_id_and_user($pot_id, $user_id);

if (!$pot) {
    set_flash_message('The requested savings pot was not found.', 'error');
    header('Location: pots.php');
    exit();
}

$user_balance = user_balance($user_id);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $weeks_to_pay = filter_input(INPUT_POST, 'weeks_to_pay', FILTER_VALIDATE_INT);
        $remaining_weeks = $pot['duration_weeks'] - $pot['contributed_weeks'];

        if ($weeks_to_pay <= 0) {
            $errors[] = 'Please enter a valid number of weeks to pay.';
        } elseif ($weeks_to_pay > $remaining_weeks) {
            $errors[] = "You can only pay for up to {$remaining_weeks} remaining weeks.";
        }

        $total_cost = $weeks_to_pay * $pot['weekly_amount_kobo'];
        if ($total_cost > $user_balance) {
            $errors[] = "Insufficient wallet balance. You need " . money_ngn($total_cost) . " but you only have " . money_ngn($user_balance) . ".";
        }

        if (empty($errors)) {
            if (process_pay_forward($user_id, $pot_id, $weeks_to_pay, $pot['weekly_amount_kobo'])) {
                set_flash_message("Successfully paid for {$weeks_to_pay} week(s) for your '{$pot['name']}' goal.", 'success');
                header('Location: pots.php?pot_id=' . $pot_id);
                exit();
            } else {
                $errors[] = 'An unexpected error occurred during the transaction. Please try again.';
            }
        }
    }
}


require_once __DIR__ . '/../includes/templates/header.php';
?>
<div class="min-h-screen">
    <div class="max-w-md mx-auto pb-20">
        <header class="p-4 flex justify-between items-center">
            <a href="pots.php?pot_id=<?= $pot_id ?>" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <h1 class="text-lg font-bold"><?= htmlspecialchars($page_title) ?></h1>
            <div class="w-10"></div> <!-- Spacer -->
        </header>

        <div class="p-4">
             <?php if (!empty($errors)): ?>
            <div class="p-4 rounded-lg mb-4 bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300">
                <ul class="list-disc pl-5">
                    <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <form action="pay_forward.php?pot_id=<?= $pot_id ?>" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                <div class="card rounded-2xl p-6 text-center">
                    <h2 class="font-bold text-xl"><?= htmlspecialchars($pot['name']) ?></h2>
                    <p class="text-secondary text-sm mt-1">Weekly Amount: <span class="font-semibold text-primary dark:text-gray-50"><?= money_ngn($pot['weekly_amount_kobo']) ?></span></p>
                    <p class="text-secondary text-sm">Your Balance: <span class="font-semibold text-primary dark:text-gray-50"><?= money_ngn($user_balance) ?></span></p>
                </div>

                <div class="card rounded-2xl p-6 space-y-4">
                    <div>
                        <label for="weeks_to_pay" class="block text-sm font-medium text-secondary">How many weeks to pay?</label>
                        <input type="number" name="weeks_to_pay" id="weeks_to_pay" min="1" max="<?= $pot['duration_weeks'] - $pot['contributed_weeks'] ?>" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="e.g., 4" required>
                        <p class="text-xs text-secondary mt-1">You have <?= $pot['duration_weeks'] - $pot['contributed_weeks'] ?> weeks remaining.</p>
                    </div>

                    <div id="summary" class="hidden bg-gray-100 dark:bg-gray-700 p-4 rounded-lg">
                        <p class="text-center font-semibold">Total Cost: <span id="total-cost" class="text-lg"></span></p>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full text-center py-4 rounded-2xl btn-accent font-semibold">
                        Pay Now
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php require_once __DIR__ . '/../includes/templates/bottom_nav.php'; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const weeksInput = document.getElementById('weeks_to_pay');
    const summaryDiv = document.getElementById('summary');
    const totalCostSpan = document.getElementById('total-cost');
    const weeklyAmount = <?= $pot['weekly_amount_kobo'] / 100 ?>;

    weeksInput.addEventListener('input', function() {
        const weeks = parseInt(this.value, 10);
        if (weeks > 0) {
            const total = (weeks * weeklyAmount).toLocaleString('en-NG', {
                style: 'currency',
                currency: 'NGN'
            });
            totalCostSpan.textContent = total;
            summaryDiv.classList.remove('hidden');
        } else {
            summaryDiv.classList.add('hidden');
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/templates/footer.php'; ?>
