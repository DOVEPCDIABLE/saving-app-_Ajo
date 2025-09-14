<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// If a user is already logged in, redirect them away from the registration page.
if (is_user_logged_in()) {
    header('Location: user/dashboard.php');
    exit();
}

$errors = [];
$full_name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors['form'] = 'Invalid session token. Please refresh and try again.';
    } else {
        // 2. Sanitize and retrieve inputs
        $full_name = htmlspecialchars(trim($_POST['full_name'] ?? ''));
        $email_from_post = trim($_POST['email'] ?? '');
        $email = filter_var($email_from_post, FILTER_VALIDATE_EMAIL);
        $phone = htmlspecialchars(trim($_POST['phone'] ?? ''));
        $password = $_POST['password'];
        $password_confirm = $_POST['password_confirm'];

        // 3. Validate Inputs
        if (empty($full_name)) {
            $errors['full_name'] = 'Full name is required.';
        }
        if ($email === false) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if (get_user_by_email($email)) {
             $errors['email'] = 'This email address is already registered.';
        }
        if (empty($phone)) {
            $errors['phone'] = 'Phone number is required.';
        }
        if (empty($password)) {
            $errors['password'] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $password_confirm) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }

        // 4. If no errors, create user
        if (empty($errors)) {
            $result = register_new_user($full_name, $email, $phone, $password);

            if ($result['success']) {
                // Automatically log the new user in
                session_regenerate_id(true);
                $_SESSION['user_id'] = $result['user_id'];
                $_SESSION['user_email'] = $email;
                
                // Redirect to payment page
                set_flash_message('Registration successful! Please complete the payment to activate your account.', 'success');
                header('Location: payment_method.php');
                exit();
            } else {
                $errors['form'] = 'An unexpected error occurred. Please try again.';
            }
        }
    }
}

$csrf_token = generate_csrf_token();
$page_title = 'Create an Account - Ajo Savings';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563EB; --primary-hover: #1D4ED8; --text-color: #111827;
            --muted-text: #6B7280; --border-color: #E5E7EB; --surface-color: #FFFFFF;
            --danger-bg: #FEF2F2; --danger-text: #B91C1C;
        }
        html, body { height: 100%; }
        body {
            font-family: 'Inter', sans-serif; background-color: #F9FAFB; color: var(--text-color);
            margin: 0; display: flex; justify-content: center; align-items: center; padding: 2rem 0;
        }
        .register-container { width: 100%; max-width: 480px; padding: 2rem; }
        .register-card {
            background-color: var(--surface-color); border-radius: 12px; padding: 2.5rem;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
            border: 1px solid var(--border-color);
        }
        .register-header { text-align: center; margin-bottom: 2rem; }
        .register-header h1 { font-size: 1.875rem; font-weight: 700; margin: 0 0 0.5rem 0; }
        .register-header p { color: var(--muted-text); margin: 0; }
        .form-group { margin-bottom: 1.25rem; }
        .form-label { display: block; margin-bottom: 0.5rem; font-weight: 500; font-size: 0.875rem; }
        .form-control {
            width: 100%; padding: 0.75rem 1rem; font-size: 1rem; border: 1px solid var(--border-color);
            border-radius: 8px; box-sizing: border-box; transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-control:focus {
            outline: none; border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
        }
        .btn {
            width: 100%; padding: 0.875rem 1rem; font-size: 1rem; font-weight: 600;
            border-radius: 8px; border: none; cursor: pointer; transition: background-color 0.2s;
            background-color: var(--primary-color); color: white; margin-top: 0.5rem;
        }
        .btn:hover { background-color: var(--primary-hover); }
        .error-summary {
            background-color: var(--danger-bg); color: var(--danger-text); padding: 1rem;
            border-radius: 8px; margin-bottom: 1.5rem; text-align: center; font-size: 0.9rem;
        }
        .error-text { color: var(--danger-text); font-size: 0.875rem; margin-top: 0.25rem; }
        .extra-links {
            text-align: center; margin-top: 1.5rem; font-size: 0.875rem; color: var(--muted-text);
        }
        .extra-links a { color: var(--primary-color); text-decoration: none; font-weight: 500; }
        .extra-links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h1>Create Your Account</h1>
                <p>Start your savings journey with Ajo.</p>
            </div>
            
            <?php if (isset($errors['form'])): ?>
                <div class="error-summary"><?php echo htmlspecialchars($errors['form']); ?></div>
            <?php endif; ?>

            <form action="register.php" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                
                <div class="form-group">
                    <label for="full_name" class="form-label">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($full_name); ?>" required>
                    <?php if (isset($errors['full_name'])): ?><p class="error-text"><?php echo $errors['full_name']; ?></p><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
                    <?php if (isset($errors['email'])): ?><p class="error-text"><?php echo $errors['email']; ?></p><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($phone); ?>" required>
                    <?php if (isset($errors['phone'])): ?><p class="error-text"><?php echo $errors['phone']; ?></p><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                    <?php if (isset($errors['password'])): ?><p class="error-text"><?php echo $errors['password']; ?></p><?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="password_confirm" class="form-label">Confirm Password</label>
                    <input type="password" id="password_confirm" name="password_confirm" class="form-control" required>
                     <?php if (isset($errors['password_confirm'])): ?><p class="error-text"><?php echo $errors['password_confirm']; ?></p><?php endif; ?>
                </div>

                <button type="submit" class="btn">Create Account</button>
            </form>

            <div class="extra-links">
                Already have an account? <a href="login.php">Sign In</a>
            </div>
        </div>
    </div>
</body>
</html>

