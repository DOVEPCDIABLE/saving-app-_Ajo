<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// If a user is already logged in, redirect them away from the login page.
if (is_user_logged_in()) {
    header('Location: user/dashboard.php');
    exit();
}

$errors = [];
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify the security token
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors['form'] = 'Invalid session token. Please refresh and try again.';
    } else {
        // 2. Sanitize and retrieve inputs
        $identifier = htmlspecialchars(trim($_POST['identifier'] ?? ''));
        $password = $_POST['password'];

        if (empty($identifier)) {
            $errors['identifier'] = 'Please enter your email or phone number.';
        }
        if (empty($password)) {
            $errors['password'] = 'Please enter your password.';
        }

        // 3. If inputs are valid, attempt to log in
        if (empty($errors)) {
            $user = get_user_by_identifier($identifier);

            // 4. Verify user exists and password is correct
            if ($user && password_verify($password, $user['password_hash'])) {
                
                // 5. Check user account status
                switch ($user['status']) {
                    case 'active':
                        // Success! Regenerate session and log them in.
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_full_name'] = $user['full_name'];
                        $_SESSION['last_login'] = time();
                        header('Location: user/dashboard.php');
                        exit();
                    
                    case 'pending_fee':
                    case 'pending_approval':
                        // User needs to pay or wait for approval.
                        set_flash_message('Your account is not yet active. Please complete the registration payment or wait for approval.');
                        header('Location: payment_method.php');
                        exit();

                    case 'suspended':
                        $errors['form'] = 'Your account has been suspended. Please contact support.';
                        break;
                    
                    default:
                        $errors['form'] = 'Invalid account status. Please contact support.';
                        break;
                }

            } else {
                // Invalid credentials
                $errors['form'] = 'Invalid email/phone or password.';
            }
        }
    }
}

$csrf_token = generate_csrf_token();
$page_title = 'Login - Ajo Savings';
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
            --primary-color: #2563EB;
            --primary-hover: #1D4ED8;
            --text-color: #111827;
            --muted-text: #6B7280;
            --border-color: #E5E7EB;
            --surface-color: #FFFFFF;
            --danger-bg: #FEF2F2;
            --danger-text: #B91C1C;
        }
        html, body {
            height: 100%;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: #F9FAFB;
            color: var(--text-color);
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 2rem;
        }
        .login-card {
            background-color: var(--surface-color);
            border-radius: 12px;
            padding: 2.5rem;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
            border: 1px solid var(--border-color);
        }
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .login-header h1 {
            font-size: 1.875rem;
            font-weight: 700;
            margin: 0 0 0.5rem 0;
        }
        .login-header p {
            color: var(--muted-text);
            margin: 0;
        }
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            font-size: 0.875rem;
        }
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
        }
        .btn {
            width: 100%;
            padding: 0.875rem 1rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: background-color 0.2s;
            background-color: var(--primary-color);
            color: white;
            margin-top: 0.5rem;
        }
        .btn:hover {
            background-color: var(--primary-hover);
        }
        .error-summary {
            background-color: var(--danger-bg);
            color: var(--danger-text);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
            font-size: 0.9rem;
        }
        .error-text {
            color: var(--danger-text);
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        .extra-links {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.875rem;
            color: var(--muted-text);
        }
        .extra-links a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        .extra-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>Welcome Back!</h1>
                <p>Sign in to continue to Ajo Savings</p>
            </div>
            
            <?php if (isset($errors['form'])): ?>
                <div class="error-summary"><?php echo htmlspecialchars($errors['form']); ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                
                <div class="form-group">
                    <label for="identifier" class="form-label">Email or Phone Number</label>
                    <input type="text" id="identifier" name="identifier" class="form-control" value="<?php echo htmlspecialchars($identifier); ?>" required>
                    <?php if (isset($errors['identifier'])): ?><p class="error-text"><?php echo $errors['identifier']; ?></p><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                     <?php if (isset($errors['password'])): ?><p class="error-text"><?php echo $errors['password']; ?></p><?php endif; ?>
                </div>

                <button type="submit" class="btn">Sign In</button>
            </form>

            <div class="extra-links">
                Don't have an account? <a href="register.php">Sign Up</a>
            </div>
        </div>
    </div>
</body>
</html>


