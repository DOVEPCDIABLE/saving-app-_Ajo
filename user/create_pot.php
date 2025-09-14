<?php
$page_title = 'Choose a Goal';

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_user_logged_in()) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];
$active_plans = get_active_pot_plans();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $plan_id = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
        $start_date = $_POST['start_date'] ?? '';

        if (!$plan_id) {
            $errors[] = 'You must select a savings plan.';
        }
        if (empty($start_date)) {
            $errors[] = 'Please select a valid start date.';
        } elseif (new DateTime($start_date) < new DateTime('today')) {
             $errors[] = 'Start date cannot be in the past.';
        }

        if (empty($errors)) {
            // Use the simplified function that takes the plan ID directly
            $result = create_savings_pot_from_plan($user_id, $plan_id, $start_date);
            
            if ($result['success']) {
                set_flash_message('Your new savings goal has been created successfully!', 'success');
                header('Location: dashboard.php');
                exit();
            } else {
                $errors[] = $result['message'];
            }
        }
    }
}

require_once __DIR__ . '/../includes/templates/header.php';
?>

<div class="min-h-screen">
    <div class="max-w-md mx-auto pb-20">
        <header class="p-4 flex justify-between items-center"><a href="dashboard.php" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg></a><h1 class="text-lg font-bold"><?= htmlspecialchars($page_title) ?></h1><div class="w-10"></div></header>

        <div class="p-4">
             <?php if (!empty($errors)): ?>
                <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300"><ul class="list-disc pl-5"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            
            <form action="create_pot.php" method="POST" id="create-pot-form" class="space-y-6">
                <div>
                    <h2 class="font-bold text-xl mb-1">1. Select a Plan</h2>
                    <p class="text-sm text-secondary mb-4">Choose one of our curated savings plans to start immediately.</p>
                    <div class="space-y-3">
                        <?php if(empty($active_plans)): ?>
                             <div class="card rounded-2xl p-6 text-center">
                                <p class="text-secondary">No savings plans are available at the moment. Please check back later.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($active_plans as $plan): ?>
                            <div class="card plan-card rounded-2xl p-4 border-2 border-transparent cursor-pointer" data-plan-id="<?= $plan['id'] ?>">
                                <div class="font-bold"><?= htmlspecialchars($plan['plan_name']) ?></div>
                                <p class="text-sm text-secondary"><?= htmlspecialchars($plan['description']) ?></p>
                                <div class="flex justify-between items-center mt-2 text-sm">
                                    <span><span class="font-semibold"><?= $plan['duration_weeks'] ?></span> Weeks</span>
                                    <span><span class="font-semibold"><?= $plan['roi_percentage'] ?>%</span> ROI</span>
                                    <span><span class="font-semibold"><?= money_ngn($plan['weekly_amount_kobo']) ?></span>/week</span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="details-form-section" class="hidden">
                     <h2 class="font-bold text-xl mb-1">2. Set Your Start Date</h2>
                     <p class="text-sm text-secondary mb-4">Choose when you'd like your savings to begin.</p>
                    <div class="card rounded-2xl p-6 space-y-4">
                        <input type="hidden" name="plan_id" id="plan_id_input">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                        <div>
                            <label for="start_date" class="block text-sm font-medium text-secondary">Start Date</label>
                            <input type="date" name="start_date" id="start_date" min="<?= date('Y-m-d') ?>" class="mt-1 block w-full px-4 py-3 rounded-lg border border-color bg-transparent" required>
                        </div>
                    </div>
                    <div class="pt-6">
                        <button type="submit" class="w-full text-center py-4 rounded-2xl btn-accent font-semibold">Start Saving</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <?php require_once __DIR__ . '/../includes/templates/bottom_nav.php'; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const planCards = document.querySelectorAll('.plan-card');
    const detailsSection = document.getElementById('details-form-section');
    const planIdInput = document.getElementById('plan_id_input');

    planCards.forEach(card => {
        card.addEventListener('click', function() {
            planCards.forEach(c => c.classList.remove('border-blue-500', 'dark:border-blue-500'));
            this.classList.add('border-blue-500', 'dark:border-blue-500');
            planIdInput.value = this.dataset.planId;
            detailsSection.classList.remove('hidden');
            detailsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/templates/footer.php'; ?>

