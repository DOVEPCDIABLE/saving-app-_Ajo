<?php
/**
 * Core Application Functions
 *
 * This file contains essential helper functions for the application,
 * including database connection, session management, security, and more.
 */

/**
 * Establishes and returns a PDO database connection.
 * Uses a static variable to ensure only one connection is made per request.
 *
 * @return PDO The PDO database connection object.
 */
function db(): PDO
{
    static $pdo;
    if ($pdo) {
        return $pdo;
    }

    $host = DB_HOST;
    $db   = DB_DATABASE;
    $user = DB_USERNAME;
    $pass = DB_PASSWORD;
    $charset = 'utf8';

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (\PDOException $e) {
        die('Database connection failed: ' . $e->getMessage());
    }

    return $pdo;
}

/**
 * Generates a Cross-Site Request Forgery (CSRF) token.
 *
 * @return string The generated CSRF token.
 */
function generate_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifies a submitted CSRF token.
 *
 * @param string|null $token The token from the form submission.
 * @return bool True if the token is valid, false otherwise.
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Checks if a user is currently logged in.
 *
 * @return bool True if the user is logged in, false otherwise.
 */
function is_user_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Checks if an administrator is currently logged in.
 *
 * @return bool True if the admin is logged in, false otherwise.
 */
function is_admin_logged_in(): bool
{
    return isset($_SESSION['admin_id']);
}

/**
 * Sets a flash message in the session.
 *
 * @param string $message The message to display.
 * @param string $type The type of message (e.g., 'success', 'error').
 */
function set_flash_message(string $message, string $type = 'info'): void
{
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * Retrieves and clears a flash message from the session.
 *
 * @return array|null The message and its type, or null if none exists.
 */
function get_flash_message(): ?array
{
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Retrieves a user's data by their email OR phone number.
 *
 * @param string $identifier The user's email or phone number.
 * @return array|false The user's data, or false if not found.
 */
function get_user_by_identifier(string $identifier)
{
    $stmt = db()->prepare("SELECT * FROM users WHERE email = :identifier OR phone = :identifier LIMIT 1");
    $stmt->execute([':identifier' => $identifier]);
    return $stmt->fetch();
}

/**
 * Retrieves a user's data from the database by their ID.
 *
 * @param int $id The user's ID.
 * @return array|false The user's data as an associative array, or false if not found.
 */
function get_user_by_id(int $id)
{
    $stmt = db()->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}


/**
 * Registers a new user in the database.
 *
 * @param string $full_name
 * @param string $email
 * @param string $phone
 * @param string $password
 * @return array An array with success status and the new user ID.
 */
function register_new_user(string $full_name, string $email, string $phone, string $password): array
{
    $password_hash = password_hash($password, PASSWORD_ARGON2ID);
    
    $sql = "INSERT INTO users (full_name, email, phone, password_hash, status) VALUES (:full_name, :email, :phone, :password_hash, 'pending_fee')";
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':full_name' => $full_name,
            ':email' => $email,
            ':phone' => $phone,
            ':password_hash' => $password_hash
        ]);
        return ['success' => true, 'user_id' => db()->lastInsertId()];
    } catch (PDOException $e) {
        error_log('User Registration Error: ' . $e->getMessage());
        return ['success' => false];
    }
}

/**
 * Retrieves a user's data from the database by their email.
 *
 * @param string $email The user's email.
 * @return array|false The user's data as an associative array, or false if not found.
 */
function get_user_by_email(string $email)
{
    $stmt = db()->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    return $stmt->fetch();
}
// --- NEW DASHBOARD FUNCTIONS ---

/**
 * Formats an integer amount in kobo into a readable NGN string.
 *
 * @param int $kobo The amount in kobo.
 * @return string The formatted NGN string (e.g., '₦1,234.56').
 */
function money_ngn(int $kobo): string
{
    return NGN_CURRENCY_SYMBOL . number_format($kobo / 100, 2);
}

/**
 * Calculates the user's primary account balance from the ledger.
 * The balance is the sum of all credits minus all debits to their USER_BAL account.
 *
 * @param int $userId The ID of the user.
 * @return int The user's balance in kobo.
 */
function user_balance(int $userId): int
{
    // Note: The logic for a liability account like USER_BAL is SUM(credits - debits).
    // A "funding" transaction is a CR to USER_BAL. A "contribution" is a DR.
    $stmt = db()->prepare("SELECT COALESCE(SUM(cr_kobo - dr_kobo), 0) FROM ledger_entries WHERE user_id = :uid AND account_code = 'USER_BAL'");
    $stmt->execute([':uid' => $userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Fetches all savings pots for a given user.
 * Can optionally filter by status (e.g., 'active', 'matured').
 *
 * @param int $userId The ID of the user.
 * @param string|null $status Optional status to filter by.
 * @return array An array of savings pots.
 */
function get_user_pots(int $userId, ?string $status = null): array
{
    $sql = "SELECT * FROM savings_pots WHERE user_id = :uid";
    $params = [':uid' => $userId];

    if ($status) {
        $sql .= " AND status = :status";
        $params[':status'] = $status;
    }
    $sql .= " ORDER BY created_at DESC";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}


// --- NEW POT CREATION FUNCTIONS ---

/**
 * Calculates the first valid debit date on or after a given start date.
 * The debit day is globally configured (hardcoded as Friday for now).
 *
 * @param string $startDateString The user-selected start date ('Y-m-d').
 * @return string The calculated next due date in 'Y-m-d' format.
 */
function calculate_next_due_date(string $startDateString): string
{
    // In a real app, this would come from a `settings` table.
    // 0=Sun, 1=Mon, 2=Tue, 3=Wed, 4=Thu, 5=Fri, 6=Sat
    $debit_weekday = 5; // Friday

    $next_due = new DateTime($startDateString);
    $start_weekday = (int) $next_due->format('w');

    if ($start_weekday != $debit_weekday) {
        $days_to_add = ($debit_weekday - $start_weekday + 7) % 7;
        $next_due->modify("+$days_to_add days");
    }

    return $next_due->format('Y-m-d');
}

/**
 * Creates a new savings pot for a user.
 *
 * @param int $userId The ID of the user creating the pot.
 * @param string $name The name of the pot.
 * @param int $weeklyAmountKobo The weekly contribution amount in kobo.
 * @param int $durationWeeks The total duration of the savings plan in weeks.
 * @param string $startDate The desired start date.
 * @return bool True on success, false on failure.
 */
function create_savings_pot(int $userId, string $name, int $weeklyAmountKobo, int $durationWeeks, string $startDate): bool
{
    $next_due_date = calculate_next_due_date($startDate);

    $sql = "INSERT INTO savings_pots (user_id, name, weekly_amount_kobo, duration_weeks, start_date, next_due_date) 
            VALUES (:user_id, :name, :weekly_amount, :duration, :start_date, :next_due)";
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':name' => $name,
            ':weekly_amount' => $weeklyAmountKobo,
            ':duration' => $durationWeeks,
            ':start_date' => $startDate,
            ':next_due' => $next_due_date,
        ]);
        return true;
    } catch (PDOException $e) {
        error_log('Create Pot Error: ' . $e->getMessage());
        return false;
    }
}

// --- NEW TRANSACTION FUNCTIONS ---

/**
 * Fetches all transactions for a given user.
 *
 * @param int $userId The ID of the user.
 * @return array An array of the user's transactions.
 */
function get_user_transactions(int $userId): array
{
    // For this query, we can create a simple memo on the fly.
    // In a more complex system, a `memo` or `description` column
    // would be pre-populated in the `transactions` table.
    $sql = "SELECT 
                t.*,
                CASE 
                    WHEN t.type = 'registration_fee' THEN 'One-time account activation fee'
                    ELSE 'General Transaction'
                END as memo
            FROM transactions t
            WHERE t.user_id = :user_id
            ORDER BY t.created_at DESC";

    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Get Transactions Error: ' . $e->getMessage());
        return []; // Return an empty array on error
    }
}

// --- NEW POT DETAIL FUNCTIONS ---

/**
 * Fetches a single savings pot by its ID, ensuring it belongs to the specified user.
 *
 * @param int $potId The ID of the pot to fetch.
 * @param int $userId The ID of the user who must own the pot.
 * @return array|false The pot data as an array, or false if not found or ownership fails.
 */
function get_pot_by_id(int $potId, int $userId)
{
    $sql = "SELECT * FROM savings_pots WHERE id = :pot_id AND user_id = :user_id";
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([':pot_id' => $potId, ':user_id' => $userId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log('Get Pot by ID Error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Fetches all contribution records for a specific savings pot.
 *
 * @param int $potId The ID of the pot.
 * @return array An array of contribution records.
 */
function get_pot_contributions(int $potId): array
{
    // This function assumes a `pot_contributions` table exists.
    // We will create it in a subsequent step.
    // For now, it will return an empty array to prevent errors.
    $table_exists_stmt = db()->query("SHOW TABLES LIKE 'pot_contributions'");
    if ($table_exists_stmt->rowCount() == 0) {
        return []; // Return empty if table doesn't exist yet.
    }

    $sql = "SELECT * FROM pot_contributions WHERE pot_id = :pot_id ORDER BY week_no ASC";
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([':pot_id' => $potId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Get Pot Contributions Error: ' . $e->getMessage());
        return [];
    }
}


// --- NEW WALLET FUNDING FUNCTIONS ---

/**
 * Retrieves a user's primary virtual account, or creates one if it doesn't exist.
 * This function now makes a live API call to Monnify.
 *
 * @param int $userId The ID of the user.
 * @return array|false The account details or false on error.
 */
function get_or_create_virtual_account(int $userId)
{
    // 1. Check if an account already exists in our DB to avoid repeated API calls.
    $stmt = db()->prepare("SELECT * FROM primary_accounts WHERE user_id = :user_id");
    $stmt->execute([':user_id' => $userId]);
    $account = $stmt->fetch();
    if ($account) {
        return $account;
    }

    // 2. If not, call Monnify API to create a reserved account.
    $user = get_user_by_id($userId);
    if (!$user) return false;

    $account_reference = 'USER-' . $userId . '-' . time();
    $payload = [
        "accountReference" => $account_reference,
        "accountName" => $user['full_name'],
        "currencyCode" => "NGN",
        "contractCode" => MONNIFY_CONTRACT_CODE,
        "customerEmail" => $user['email'],
        "customerName" => $user['full_name'],
        "getAllAvailableBanks" => false,
        "preferredBanks" => ["WEMA BANK"] // Monnify often uses Wema, you can change this
    ];

    $monnify_response = call_monnify_api('/v2/bank-transfer/reserved-accounts', 'POST', $payload);

    if (!$monnify_response || !isset($monnify_response['responseBody']['accounts'][0])) {
        error_log("Failed to create Monnify virtual account for user ID: $userId. Response: " . json_encode($monnify_response));
        return false;
    }

    // 3. Save the new account details to our database.
    try {
        $new_account_details = $monnify_response['responseBody']['accounts'][0];
        $account_number = $new_account_details['accountNumber'];
        $bank_name = $new_account_details['bankName'];

        $sql = "INSERT INTO primary_accounts (user_id, provider, account_number, bank_name, account_reference, status)
                VALUES (:user_id, 'monnify', :acc_num, :bank, :acc_ref, 'active')";
        
        $insert_stmt = db()->prepare($sql);
        $insert_stmt->execute([
            ':user_id' => $userId,
            ':acc_num' => $account_number,
            ':bank' => $bank_name,
            ':acc_ref' => $account_reference,
        ]);

        // Return the newly created account details immediately for display.
        return [
            'account_number' => $account_number,
            'bank_name' => $bank_name,
            'account_reference' => $account_reference,
        ];
    } catch (PDOException $e) {
        error_log('DB Error saving virtual account: ' . $e->getMessage());
        return false;
    }
}


/**
 * Handles the server-side logic for uploading a file.
 *
 * @param string $file_input_name The 'name' attribute of the file input in the form.
 * @param int $user_id The ID of the user uploading the file, for naming.
 * @return array An array with success status, filename, and any errors.
 */
function handle_file_upload(string $file_input_name, int $user_id): array
{
    if (empty($_FILES[$file_input_name]) || $_FILES[$file_input_name]['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'errors' => ['Please select a file to upload.']];
    }

    $file = $_FILES[$file_input_name];
    $errors = [];
    $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
    $max_size = 5 * 1024 * 1024; // 5 MB

    if (!in_array($file['type'], $allowed_types)) {
        $errors[] = 'Invalid file type. Please upload a JPG, PNG, or PDF.';
    }
    if ($file['size'] > $max_size) {
        $errors[] = 'File is too large. Maximum size is 5MB.';
    }

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }

    $upload_dir = __DIR__ . '/../uploads/proofs/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    $filename = 'proof_' . $user_id . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
    $destination = $upload_dir . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'filename' => $filename];
    }

    return ['success' => false, 'errors' => ['Failed to save the uploaded file.']];
}

/**
 * Records a manual funding transaction with proof for admin review.
 *
 * @param int $userId The user's ID.
 * @param int $amountKobo The amount in kobo.
 * @param string $proofFilename The filename of the uploaded proof.
 * @return bool True on success, false on failure.
 */
function record_manual_funding_proof(int $userId, int $amountKobo, string $proofFilename): bool
{
    $sql = "INSERT INTO transactions (user_id, type, amount_kobo, status, provider, proof_image_url)
            VALUES (:user_id, 'funding', :amount, 'pending', 'manual', :proof_url)";
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':amount' => $amountKobo,
            ':proof_url' => $proofFilename
        ]);
        return true;
    } catch (PDOException $e) {
        error_log('Record Funding Proof Error: ' . $e->getMessage());
        return false;
    }
}

// --- MONNIFY API HELPER FUNCTIONS ---

/**
 * Gets a Monnify API authentication token, caching it in the session.
 *
 * @return string|false The auth token or false on failure.
 */
function get_monnify_auth_token()
{
    if (isset($_SESSION['monnify_token']) && isset($_SESSION['monnify_token_expires_at']) && time() < $_SESSION['monnify_token_expires_at']) {
        return $_SESSION['monnify_token'];
    }

    $auth_url = MONNIFY_API_URL . '/v1/auth/login';
    $auth_header = 'Basic ' . base64_encode(MONNIFY_API_KEY . ':' . MONNIFY_SECRET_KEY);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $auth_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: ' . $auth_header]);

    $response_body = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!$response_body || $http_code >= 300) {
        error_log("Monnify Auth Error ($http_code): " . $response_body);
        return false;
    }

    $response_data = json_decode($response_body, true);
    if (isset($response_data['responseBody']['accessToken'])) {
        $token = $response_data['responseBody']['accessToken'];
        $expiresIn = $response_data['responseBody']['expiresIn'];

        $_SESSION['monnify_token'] = $token;
        $_SESSION['monnify_token_expires_at'] = time() + $expiresIn - 60; // Refresh 60s early

        return $token;
    }
    return false;
}

/**
 * Makes a generic, authenticated call to the Monnify API.
 *
 * @param string $endpoint The API endpoint (e.g., '/v2/bank-transfer/reserved-accounts').
 * @param string $method The HTTP method ('POST', 'GET', etc.).
 * @param array $data The data payload for POST/PUT requests.
 * @return array|false The decoded JSON response or false on failure.
 */
function call_monnify_api(string $endpoint, string $method = 'POST', array $data = [])
{
    $token = get_monnify_auth_token();
    if (!$token) {
        return false;
    }

    $url = MONNIFY_API_URL . $endpoint;
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

    $headers = [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ];

    if ($method === 'POST' || $method === 'PUT') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response_body = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!$response_body) {
        error_log("Monnify API call failed: No response from server for endpoint: $endpoint");
        return false;
    }

    $response_data = json_decode($response_body, true);

    if ($http_code >= 300 || (isset($response_data['requestSuccessful']) && !$response_data['requestSuccessful'])) {
        error_log("Monnify API Error ($http_code) for endpoint $endpoint: " . $response_body);
        return false;
    }

    return $response_data;
}


// --- PAYSTACK API HELPER FUNCTIONS ---

/**
 * Makes an authenticated call to the Paystack API.
 *
 * @param string $endpoint The API endpoint (e.g., '/transaction/initialize').
 * @param string $method The HTTP method ('POST', 'GET').
 * @param array $data The data payload for the request.
 * @return array|false The decoded JSON response or false on failure.
 */
function call_paystack_api(string $endpoint, string $method = 'POST', array $data = [])
{
    $url = 'https://api.paystack.co' . $endpoint;
    $ch = curl_init();

    $headers = [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json',
    ];

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    if (!empty($data)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response_body = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!$response_body || $http_code >= 300) {
        error_log("Paystack API Error ($http_code): " . $response_body);
        return false;
    }

    return json_decode($response_body, true);
}

/**
 * Initializes a transaction with Paystack and returns the payment URL.
 *
 * @param string $email The user's email.
 * @param int $amountKobo The amount to charge in kobo.
 * @param string $reference A unique transaction reference.
 * @return array|null The API response containing the authorization_url or null on failure.
 */
function initialize_paystack_transaction(string $email, int $amountKobo, string $reference): ?array
{
    $payload = [
        'email' => $email,
        'amount' => $amountKobo,
        'reference' => $reference,
        'callback_url' => APP_URL . 'user/verify_payment.php',
    ];

    return call_paystack_api('/transaction/initialize', 'POST', $payload);
}

// --- NEW DEFAULTS FUNCTIONS ---

/**
 * Fetches all default records for a specific user.
 * It joins with the savings_pots table to get the pot's name.
 *
 * @param int $userId The ID of the user.
 * @return array An array of default records.
 */
function get_user_defaults(int $userId): array
{
    $sql = "SELECT 
                d.*,
                p.name as pot_name
            FROM 
                defaults d
            JOIN 
                savings_pots p ON d.pot_id = p.id
            WHERE 
                p.user_id = :user_id
            ORDER BY 
                d.defaulted_on DESC";

    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get User Defaults Error: " . $e->getMessage());
        return [];
    }
}

// --- NEW PAY FORWARD FUNCTIONS ---

/**
 * Securely fetches a single savings pot, ensuring it belongs to the specified user.
 *
 * @param int $potId The ID of the pot to fetch.
 * @param int $userId The ID of the user who should own the pot.
 * @return array|false The pot data or false if not found or not owned by the user.
 */
function get_pot_by_id_and_user(int $potId, int $userId)
{
    $stmt = db()->prepare("SELECT * FROM savings_pots WHERE id = :pot_id AND user_id = :user_id");
    $stmt->execute([':pot_id' => $potId, ':user_id' => $userId]);
    return $stmt->fetch();
}

/**
 * Processes a pay-forward transaction for a specified number of weeks.
 *
 * @param int $userId The user's ID.
 * @param int $potId The pot's ID.
 * @param int $weeksToPay The number of weeks to pay for.
 * @param int $weeklyAmountKobo The amount per week in kobo.
 * @return bool True on success, false on failure.
 */
function process_pay_forward(int $userId, int $potId, int $weeksToPay, int $weeklyAmountKobo): bool
{
    $db = db();
    $totalAmountKobo = $weeksToPay * $weeklyAmountKobo;

    try {
        $db->beginTransaction();

        // 1. Debit the user's main balance
        $debitMemo = "Pay-forward for {$weeksToPay} week(s) on pot ID {$potId}";
        $stmt = $db->prepare("INSERT INTO ledger_entries (user_id, account_code, dr_kobo, memo) VALUES (:user_id, 'USER_BAL', :amount, :memo)");
        $stmt->execute([':user_id' => $userId, ':amount' => $totalAmountKobo, ':memo' => $debitMemo]);

        // 2. Credit the pot's holding balance
        $creditMemo = "Credit from pay-forward for {$weeksToPay} week(s)";
        $stmt = $db->prepare("INSERT INTO ledger_entries (user_id, pot_id, account_code, cr_kobo, memo) VALUES (:user_id, :pot_id, 'POT_HOLD', :amount, :memo)");
        $stmt->execute([':user_id' => $userId, ':pot_id' => $potId, ':amount' => $totalAmountKobo, ':memo' => $creditMemo]);

        // 3. Create individual contribution records for each week
        $pot = get_pot_by_id_and_user($potId, $userId); // Fetch current state
        $currentContributedWeeks = $pot['contributed_weeks'];

        $contribSql = "INSERT INTO pot_contributions (pot_id, week_no, due_date, amount_kobo, paid_at, source, status, reference)
                       VALUES (:pot_id, :week_no, :due_date, :amount, NOW(), 'pay_forward', 'paid', :ref)";
        $contribStmt = $db->prepare($contribSql);

        for ($i = 1; $i <= $weeksToPay; $i++) {
            $weekNumber = $currentContributedWeeks + $i;
            // The due date is calculated based on the week number from the start
            $dueDate = date('Y-m-d', strtotime($pot['start_date'] . " + " . ($weekNumber - 1) . " weeks"));
            $dueDate = calculate_next_due_date($dueDate); // Align to the correct debit day

            $contribStmt->execute([
                ':pot_id' => $potId,
                ':week_no' => $weekNumber,
                ':due_date' => $dueDate,
                ':amount' => $weeklyAmountKobo,
                ':ref' => 'pfwd-' . $userId . '-' . $potId . '-' . time() . '-' . $i,
            ]);
        }

        // 4. Update the savings pot with the new week count and next due date
        $newContributedWeeks = $currentContributedWeeks + $weeksToPay;
        $finalDueDate = date('Y-m-d', strtotime($pot['start_date'] . " + " . ($newContributedWeeks) . " weeks"));
        $newNextDueDate = calculate_next_due_date($finalDueDate);
        
        $updateStmt = $db->prepare("UPDATE savings_pots SET contributed_weeks = :new_weeks, next_due_date = :new_due_date WHERE id = :pot_id");
        $updateStmt->execute([
            ':new_weeks' => $newContributedWeeks,
            ':new_due_date' => $newNextDueDate,
            ':pot_id' => $potId
        ]);

        $db->commit();
        return true;

    } catch (PDOException $e) {
        $db->rollBack();
        error_log('Pay Forward Error: ' . $e->getMessage());
        return false;
    }
}
// --- NEW SETTINGS FUNCTIONS ---

/**
 * Updates a user's profile information (full name and phone number).
 *
 * @param int $userId The ID of the user to update.
 * @param string $fullName The new full name.
 * @param string $phone The new phone number.
 * @return bool True on success, false on failure.
 */
function update_user_profile(int $userId, string $fullName, string $phone): bool
{
    try {
        $stmt = db()->prepare("UPDATE users SET full_name = :full_name, phone = :phone WHERE id = :user_id");
        return $stmt->execute([
            ':full_name' => $fullName,
            ':phone' => $phone,
            ':user_id' => $userId
        ]);
    } catch (PDOException $e) {
        error_log("Profile Update Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Changes a user's password after verifying their current one.
 *
 * @param int $userId The user's ID.
 * @param string $currentPassword The user's submitted current password.
 * @param string $newPassword The desired new password.
 * @return array An array indicating success status and a message.
 */
function change_user_password(int $userId, string $currentPassword, string $newPassword): array
{
    try {
        // 1. Fetch the current stored password hash
        $stmt = db()->prepare("SELECT password_hash FROM users WHERE id = :user_id");
        $stmt->execute([':user_id' => $userId]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => 'User not found.'];
        }

        // 2. Verify the current password against the stored hash
        if (!password_verify($currentPassword, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Incorrect current password.'];
        }

        // 3. Hash the new password and update the database
        $new_password_hash = password_hash($newPassword, PASSWORD_ARGON2ID);
        $updateStmt = db()->prepare("UPDATE users SET password_hash = :new_hash WHERE id = :user_id");
        $updateStmt->execute([
            ':new_hash' => $new_password_hash,
            ':user_id' => $userId
        ]);

        return ['success' => true, 'message' => 'Password changed successfully.'];

    } catch (PDOException $e) {
        error_log("Change Password Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'A database error occurred.'];
    }
}

// --- NEW ADMIN FUNCTIONS ---

/**
 * Retrieves an admin's data from the database by their email.
 *
 * @param string $email The admin's email.
 * @return array|false The admin's data as an associative array, or false if not found.
 */
function get_admin_by_email(string $email)
{
    try {
        $stmt = db()->prepare("SELECT * FROM admins WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get Admin Error: " . $e->getMessage());
        return false;
    }
}

// --- NEW ADMIN DASHBOARD FUNCTIONS ---

/**
 * A centralized function to fetch various dashboard statistics.
 *
 * @param string $stat The name of the stat to fetch.
 * @return int|float The calculated statistic.
 */
function get_dashboard_stat(string $stat)
{
    $db = db();
    try {
        switch ($stat) {
            case 'total_users':
                return (int) $db->query("SELECT COUNT(id) FROM users")->fetchColumn();
            case 'pending_approvals':
                return (int) $db->query("SELECT COUNT(id) FROM users WHERE status = 'pending_approval'")->fetchColumn();
            case 'new_users_monthly':
                return (int) $db->query("SELECT COUNT(id) FROM users WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn();
            case 'total_savings':
                // Sum of all credits to POT_HOLD accounts
                return (int) $db->query("SELECT COALESCE(SUM(cr_kobo), 0) FROM ledger_entries WHERE account_code = 'POT_HOLD'")->fetchColumn();
            default:
                return 0;
        }
    } catch (PDOException $e) {
        error_log("Dashboard Stat Error ($stat): " . $e->getMessage());
        return 0;
    }
}

/**
 * Fetches data for the weekly user registrations chart.
 *
 * @return array Data formatted for Chart.js (Date => Count).
 */
function get_weekly_registrations_data(): array
{
    $sql = "SELECT DATE(created_at) as registration_day, COUNT(id) as count
            FROM users
            WHERE created_at >= NOW() - INTERVAL 7 DAY
            GROUP BY registration_day
            ORDER BY registration_day ASC";
    
    $data = [];
    $period = new DatePeriod(
        new DateTime('-6 days'),
        new DateInterval('P1D'),
        new DateTime('+1 day')
    );
    foreach ($period as $date) {
        $data[$date->format('M d')] = 0;
    }

    try {
        $stmt = db()->query($sql);
        while ($row = $stmt->fetch()) {
            $day = date('M d', strtotime($row['registration_day']));
            if(isset($data[$day])) {
                $data[$day] = (int)$row['count'];
            }
        }
    } catch (PDOException $e) {
        error_log("Weekly Registrations Error: " . $e->getMessage());
    }
    return $data;
}

/**
 * Fetches data for the pot status distribution chart.
 *
 * @return array Data formatted for Chart.js (Status => Count).
 */
function get_pot_status_distribution_data(): array
{
    $sql = "SELECT status, COUNT(id) as count FROM savings_pots GROUP BY status";
    $data = ['active' => 0, 'matured' => 0, 'paused' => 0];

    try {
        $stmt = db()->query($sql);
        while ($row = $stmt->fetch()) {
            if (isset($data[$row['status']])) {
                $data[$row['status']] = (int)$row['count'];
            }
        }
    } catch (PDOException $e) {
        error_log("Pot Status Distribution Error: " . $e->getMessage());
    }
    return $data;
}

/**
 * Fetches the most recent users to display in a table.
 *
 * @param int $limit The number of users to fetch.
 * @return array An array of user data.
 */
function get_recent_users(int $limit = 5): array
{
    try {
        $stmt = db()->prepare("SELECT id, full_name, email, status, created_at FROM users ORDER BY id DESC LIMIT :limit");
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get Recent Users Error: " . $e->getMessage());
        return [];
    }
}

// --- NEW ADMIN USER MANAGEMENT FUNCTIONS ---

/**
 * Fetches a paginated list of all users, with optional search.
 *
 * @param int $page The current page number.
 * @param int $per_page The number of users per page.
 * @param string|null $search A search term for name or email.
 * @return array The list of users.
 */
function get_all_users(int $page = 1, int $per_page = 15, ?string $search = null): array
{
    $offset = ($page - 1) * $per_page;
    $sql = "SELECT id, full_name, email, status, created_at FROM users";
    $params = [];

    if ($search) {
        $sql .= " WHERE full_name LIKE :search OR email LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY id DESC LIMIT :limit OFFSET :offset";
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        if ($search) {
            $stmt->bindParam(':search', $params[':search']);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get All Users Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Counts the total number of users, with optional search.
 *
 * @param string|null $search A search term for name or email.
 * @return int The total number of users.
 */
function count_all_users(?string $search = null): int
{
    $sql = "SELECT COUNT(id) FROM users";
    $params = [];

    if ($search) {
        $sql .= " WHERE full_name LIKE :search OR email LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Count Users Error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Updates a user's status by an admin.
 *
 * @param int $userId The ID of the user.
 * @param string $status The new status ('active', 'suspended').
 * @return bool True on success.
 */
function update_user_status_by_admin(int $userId, string $status): bool
{
    try {
        $stmt = db()->prepare("UPDATE users SET status = :status WHERE id = :user_id");
        return $stmt->execute([':status' => $status, ':user_id' => $userId]);
    } catch (PDOException $e) {
        error_log("Admin Update Status Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Updates a user's details by an admin.
 *
 * @param int $userId The ID of the user.
 * @param string $fullName The new full name.
 * @param string $phone The new phone number.
 * @param string $status The new status.
 * @return bool True on success.
 */
function update_user_details_by_admin(int $userId, string $fullName, string $phone, string $status): bool
{
    try {
        $stmt = db()->prepare("UPDATE users SET full_name = :full_name, phone = :phone, status = :status WHERE id = :user_id");
        return $stmt->execute([
            ':full_name' => $fullName,
            ':phone' => $phone,
            ':status' => $status,
            ':user_id' => $userId
        ]);
    } catch (PDOException $e) {
        error_log("Admin Update Details Error: " . $e->getMessage());
        return false;
    }
}

// --- NEW ADMIN PENDING PAYMENTS FUNCTIONS ---

/**
 * Fetches all manual transactions that are pending review.
 *
 * @return array A list of pending transactions with user details.
 */
function get_pending_manual_payments(): array
{
    $sql = "SELECT t.*, u.full_name, u.email 
            FROM transactions t
            JOIN users u ON t.user_id = u.id
            WHERE t.provider = 'manual' AND t.status = 'pending'
            ORDER BY t.created_at ASC";
    try {
        $stmt = db()->query($sql);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get Pending Payments Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Approves a manual payment, updating statuses and crediting the user's wallet.
 *
 * @param int $transactionId The ID of the transaction to approve.
 * @return bool True on success, false on failure.
 */
function approve_manual_payment(int $transactionId): bool
{
    $db = db();
    // First, get transaction details
    $stmt = $db->prepare("SELECT * FROM transactions WHERE id = :id AND status = 'pending'");
    $stmt->execute([':id' => $transactionId]);
    $transaction = $stmt->fetch();

    if (!$transaction) return false; // Not found or already processed

    $userId = $transaction['user_id'];
    $amountKobo = $transaction['amount_kobo'];
    $transactionType = $transaction['type'];

    try {
        $db->beginTransaction();

        // 1. Update the transaction status to 'success'
        $updateStmt = $db->prepare("UPDATE transactions SET status = 'success' WHERE id = :id");
        $updateStmt->execute([':id' => $transactionId]);

        // 2. If it was a registration fee, activate the user's account
        if ($transactionType === 'registration_fee') {
            $userStmt = $db->prepare("UPDATE users SET status = 'active' WHERE id = :user_id AND status = 'pending_approval'");
            $userStmt->execute([':user_id' => $userId]);
        }
        
        // 3. Always credit the user's balance in the ledger
        $memo = "Manual payment approved. Type: {$transactionType}. TxID: {$transactionId}";
        $ledgerStmt = $db->prepare("INSERT INTO ledger_entries (user_id, account_code, cr_kobo, memo, ext_ref) VALUES (:user_id, 'USER_BAL', :amount, :memo, :ref)");
        $ledgerStmt->execute([
            ':user_id' => $userId,
            ':amount' => $amountKobo,
            ':memo' => $memo,
            ':ref' => 'manual-' . $transactionId
        ]);

        $db->commit();
        return true;

    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Approve Payment Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Rejects a manual payment by updating its status to 'failed'.
 *
 * @param int $transactionId The ID of the transaction to reject.
 * @return bool True on success, false on failure.
 */
function reject_manual_payment(int $transactionId): bool
{
    try {
        $stmt = db()->prepare("UPDATE transactions SET status = 'failed' WHERE id = :id AND status = 'pending'");
        return $stmt->execute([':id' => $transactionId]);
    } catch (PDOException $e) {
        error_log("Reject Payment Error: " . $e->getMessage());
        return false;
    }
}

// --- NEW WITHDRAWAL FUNCTIONS ---

/**
 * Fetches matured savings pots for a user that are eligible for withdrawal.
 *
 * @param int $userId The user's ID.
 * @return array A list of matured pots.
 */
function get_matured_pots_for_user(int $userId): array
{
    // A pot is eligible if it's 'matured' and doesn't have an existing non-rejected withdrawal request.
    $sql = "SELECT p.* FROM savings_pots p
            LEFT JOIN withdrawals w ON p.id = w.pot_id AND w.status != 'rejected'
            WHERE p.user_id = :user_id AND p.status = 'matured' AND w.id IS NULL";
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get Matured Pots Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Creates a new withdrawal request for a user.
 *
 * @param int $userId
 * @param int $potId
 * @param string $bankName
 * @param string $accountNumber
 * @return array Status and message.
 */
function request_withdrawal(int $userId, int $potId, string $bankName, string $accountNumber): array
{
    $pot = get_pot_by_id_and_user($potId, $userId);

    // Validation
    if (!$pot) return ['success' => false, 'message' => 'Savings goal not found.'];
    if ($pot['status'] !== 'matured') return ['success' => false, 'message' => 'This goal has not matured yet.'];
    
    // Check for existing requests
    $stmt = db()->prepare("SELECT id FROM withdrawals WHERE pot_id = :pot_id AND status != 'rejected'");
    $stmt->execute([':pot_id' => $potId]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'A withdrawal request for this goal already exists.'];
    }

    $amountKobo = $pot['weekly_amount_kobo'] * $pot['duration_weeks'];

    try {
        $sql = "INSERT INTO withdrawals (user_id, pot_id, amount_kobo, status, bank_name, account_number, requested_at)
                VALUES (:user_id, :pot_id, :amount, 'requested', :bank, :acc_num, NOW())";
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':pot_id' => $potId,
            ':amount' => $amountKobo,
            ':bank' => $bankName,
            ':acc_num' => $accountNumber,
        ]);
        return ['success' => true, 'message' => 'Your withdrawal request has been submitted.'];
    } catch (PDOException $e) {
        error_log("Request Withdrawal Error: " . $e->getMessage());
        return ['success' => false, 'message' => 'A database error occurred.'];
    }
}

/**
 * Fetches a user's entire withdrawal history.
 *
 * @param int $userId The user's ID.
 * @return array List of withdrawals.
 */
function get_user_withdrawals(int $userId): array
{
    $sql = "SELECT w.*, p.name as pot_name FROM withdrawals w 
            JOIN savings_pots p ON w.pot_id = p.id
            WHERE w.user_id = :user_id ORDER BY w.requested_at DESC";
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get User Withdrawals Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Fetches all withdrawal requests for the admin panel.
 *
 * @return array List of all withdrawals with user and pot info.
 */
function get_all_withdrawals(): array
{
    $sql = "SELECT w.*, p.name as pot_name, u.full_name, u.email 
            FROM withdrawals w
            JOIN savings_pots p ON w.pot_id = p.id
            JOIN users u ON w.user_id = u.id
            ORDER BY w.status = 'requested' DESC, w.requested_at DESC";
    try {
        $stmt = db()->query($sql);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get All Withdrawals Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Approves a withdrawal request, performing ledger transactions.
 * (For v1, we mark as 'paid' assuming payout is done manually by admin)
 *
 * @param int $withdrawalId
 * @return bool
 */
function approve_withdrawal(int $withdrawalId): bool
{
    $db = db();
    $stmt = $db->prepare("SELECT * FROM withdrawals WHERE id = :id AND status = 'requested'");
    $stmt->execute([':id' => $withdrawalId]);
    $withdrawal = $stmt->fetch();

    if (!$withdrawal) return false;

    try {
        $db->beginTransaction();
        // 1. Debit the POT_HOLD account
        $memo = "Withdrawal approved for pot ID {$withdrawal['pot_id']}";
        $stmt1 = $db->prepare("INSERT INTO ledger_entries (user_id, pot_id, account_code, dr_kobo, memo) VALUES (:user_id, :pot_id, 'POT_HOLD', :amount, :memo)");
        $stmt1->execute([':user_id' => $withdrawal['user_id'], ':pot_id' => $withdrawal['pot_id'], ':amount' => $withdrawal['amount_kobo'], ':memo' => $memo]);
        
        // 2. Mark the withdrawal as paid (in v1, this signifies payout is complete)
        $stmt2 = $db->prepare("UPDATE withdrawals SET status = 'paid', paid_at = NOW() WHERE id = :id");
        $stmt2->execute([':id' => $withdrawalId]);
        
        // 3. Close the savings pot
        $stmt3 = $db->prepare("UPDATE savings_pots SET status = 'closed' WHERE id = :id");
        $stmt3->execute([':id' => $withdrawal['pot_id']]);

        // (In a real system, you would credit USER_BAL, then have another transaction to debit USER_BAL for the actual bank transfer)
        
        $db->commit();
        return true;
    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Approve Withdrawal Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Rejects a withdrawal request.
 *
 * @param int $withdrawalId
 * @return bool
 */
function reject_withdrawal(int $withdrawalId): bool
{
    try {
        $stmt = db()->prepare("UPDATE withdrawals SET status = 'rejected' WHERE id = :id AND status = 'requested'");
        return $stmt->execute([':id' => $withdrawalId]);
    } catch (PDOException $e) {
        error_log("Reject Withdrawal Error: " . $e->getMessage());
        return false;
    }
}

// --- NEW ADMIN SAVINGS PLANS FUNCTIONS ---

/**
 * Fetches all savings plans from the database.
 *
 * @return array A list of all pot plans.
 */
function get_all_pot_plans(): array
{
    try {
        return db()->query("SELECT * FROM pot_plans ORDER BY is_active DESC, created_at DESC")->fetchAll();
    } catch (PDOException $e) {
        error_log("Get All Pot Plans Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Fetches a single savings plan by its ID.
 *
 * @param int $planId The ID of the plan.
 * @return array|false The plan data or false if not found.
 */
function get_pot_plan_by_id(int $planId)
{
    try {
        $stmt = db()->prepare("SELECT * FROM pot_plans WHERE id = :id");
        $stmt->execute([':id' => $planId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get Pot Plan by ID Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Creates a new savings plan in the database.
 *
 * @param array $data The plan data from the form.
 * @return bool True on success.
 */
function create_pot_plan(array $data): bool
{
    $sql = "INSERT INTO pot_plans (plan_name, description, duration_weeks, roi_percentage, min_weekly_amount_kobo, is_active)
            VALUES (:plan_name, :description, :duration_weeks, :roi_percentage, :min_weekly_amount_kobo, :is_active)";
    try {
        $stmt = db()->prepare($sql);
        return $stmt->execute([
            ':plan_name' => $data['plan_name'],
            ':description' => $data['description'],
            ':duration_weeks' => $data['duration_weeks'],
            ':roi_percentage' => $data['roi_percentage'],
            ':min_weekly_amount_kobo' => $data['min_weekly_amount_kobo'],
            ':is_active' => $data['is_active']
        ]);
    } catch (PDOException $e) {
        error_log("Create Pot Plan Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Updates an existing savings plan in the database.
 *
 * @param array $data The plan data from the form.
 * @return bool True on success.
 */
function update_pot_plan(array $data): bool
{
    $sql = "UPDATE pot_plans SET
                plan_name = :plan_name,
                description = :description,
                duration_weeks = :duration_weeks,
                roi_percentage = :roi_percentage,
                min_weekly_amount_kobo = :min_weekly_amount_kobo,
                is_active = :is_active
            WHERE id = :id";
    try {
        $stmt = db()->prepare($sql);
        return $stmt->execute([
            ':id' => $data['id'],
            ':plan_name' => $data['plan_name'],
            ':description' => $data['description'],
            ':duration_weeks' => $data['duration_weeks'],
            ':roi_percentage' => $data['roi_percentage'],
            ':min_weekly_amount_kobo' => $data['min_weekly_amount_kobo'],
            ':is_active' => $data['is_active']
        ]);
    } catch (PDOException $e) {
        error_log("Update Pot Plan Error: " . $e->getMessage());
        return false;
    }
}

// --- NEW ADMIN SAVINGS POTS FUNCTIONS ---

/**
 * Fetches a paginated list of all savings pots created by users.
 *
 * @param int $page The current page number.
 * @param int $per_page The number of items per page.
 * @param string|null $search A search term for pot name or user name/email.
 * @return array A list of savings pots with user details.
 */
function get_all_savings_pots(int $page = 1, int $per_page = 15, ?string $search = null): array
{
    $offset = ($page - 1) * $per_page;
    $sql = "SELECT p.*, u.full_name, u.email 
            FROM savings_pots p
            JOIN users u ON p.user_id = u.id";
    $params = [];

    if ($search) {
        $sql .= " WHERE p.name LIKE :search OR u.full_name LIKE :search OR u.email LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        if ($search) {
            $stmt->bindParam(':search', $params[':search']);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get All Savings Pots Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Counts the total number of savings pots, with optional search.
 *
 * @param string|null $search A search term.
 * @return int The total number of pots.
 */
function count_all_savings_pots(?string $search = null): int
{
    $sql = "SELECT COUNT(p.id) 
            FROM savings_pots p
            JOIN users u ON p.user_id = u.id";
    $params = [];

    if ($search) {
        $sql .= " WHERE p.name LIKE :search OR u.full_name LIKE :search OR u.email LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Count All Savings Pots Error: " . $e->getMessage());
        return 0;
    }
}





///////////////

/**
 * Fetches all active savings plans for users to choose from.
 *
 * @return array A list of active pot plans.
 */
function get_active_pot_plans(): array
{
    try {
        return db()->query("SELECT * FROM pot_plans WHERE is_active = 1 ORDER BY duration_weeks ASC")->fetchAll();
    } catch (PDOException $e) {
        error_log("Get Active Pot Plans Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Creates a new savings pot for a user based on a selected plan.
 * The pot name and weekly amount are taken directly from the plan.
 *
 * @param int $userId The user's ID.
 * @param int $planId The ID of the selected pot plan.
 * @param string $startDate The desired start date.
 * @return array An array with success status and a message.
 */
function create_savings_pot_from_plan(int $userId, int $planId, string $startDate): array
{
    // 1. Get plan details
    $plan = get_pot_plan_by_id($planId);
    if (!$plan) {
        return ['success' => false, 'message' => 'Invalid savings plan selected.'];
    }

    // 2. Use plan details directly
    $potName = $plan['plan_name'];
    $weeklyAmountKobo = $plan['weekly_amount_kobo'];
    $durationWeeks = $plan['duration_weeks'];
    
    $next_due_date = calculate_next_due_date($startDate);

    $sql = "INSERT INTO savings_pots (user_id, name, weekly_amount_kobo, duration_weeks, start_date, next_due_date) 
            VALUES (:user_id, :name, :weekly_amount, :duration, :start_date, :next_due)";
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':name' => $potName,
            ':weekly_amount' => $weeklyAmountKobo,
            ':duration' => $durationWeeks,
            ':start_date' => $startDate,
            ':next_due' => $next_due_date,
        ]);
        return ['success' => true, 'message' => 'Success!'];
    } catch (PDOException $e) {
        error_log('Create Pot From Plan Error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'A database error occurred while creating your goal.'];
    }
}

// --- NEW ADMIN TRANSACTIONS FUNCTIONS ---

/**
 * Fetches a paginated list of all transactions across the platform.
 *
 * @param int $page The current page number.
 * @param int $per_page The number of items per page.
 * @param string|null $search A search term for user name/email, type, or provider ref.
 * @return array A list of transactions with user details.
 */
function get_all_transactions(int $page = 1, int $per_page = 20, ?string $search = null): array
{
    $offset = ($page - 1) * $per_page;
    $sql = "SELECT t.*, u.full_name, u.email 
            FROM transactions t
            JOIN users u ON t.user_id = u.id";
    $params = [];

    if ($search) {
        $sql .= " WHERE u.full_name LIKE :search OR u.email LIKE :search OR t.type LIKE :search OR t.provider_ref LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY t.created_at DESC LIMIT :limit OFFSET :offset";
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        if ($search) {
            $stmt->bindParam(':search', $params[':search']);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get All Transactions Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Counts the total number of all transactions, with optional search.
 *
 * @param string|null $search A search term.
 * @return int The total number of transactions.
 */
function count_all_transactions(?string $search = null): int
{
    $sql = "SELECT COUNT(t.id) 
            FROM transactions t
            JOIN users u ON t.user_id = u.id";
    $params = [];

    if ($search) {
        $sql .= " WHERE u.full_name LIKE :search OR u.email LIKE :search OR t.type LIKE :search OR t.provider_ref LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Count All Transactions Error: " . $e->getMessage());
        return 0;
    }
}

// --- NEW ADMIN DEFAULTS FUNCTIONS ---

/**
 * Fetches a paginated list of all defaults across the platform.
 *
 * @param int $page The current page number.
 * @param int $per_page The number of items per page.
 * @param string|null $search A search term for user or pot name.
 * @return array A list of defaults with user and pot details.
 */
function get_all_defaults(int $page = 1, int $per_page = 20, ?string $search = null): array
{
    $offset = ($page - 1) * $per_page;
    $sql = "SELECT d.*, u.full_name, u.email, p.name as pot_name
            FROM defaults d
            JOIN savings_pots p ON d.pot_id = p.id
            JOIN users u ON p.user_id = u.id";
    $params = [];

    if ($search) {
        $sql .= " WHERE u.full_name LIKE :search OR u.email LIKE :search OR p.name LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY d.defaulted_on DESC LIMIT :limit OFFSET :offset";
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        if ($search) {
            $stmt->bindParam(':search', $params[':search']);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get All Defaults Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Counts the total number of all defaults, with optional search.
 *
 * @param string|null $search A search term.
 * @return int The total number of defaults.
 */
function count_all_defaults(?string $search = null): int
{
    $sql = "SELECT COUNT(d.id)
            FROM defaults d
            JOIN savings_pots p ON d.pot_id = p.id
            JOIN users u ON p.user_id = u.id";
    $params = [];

    if ($search) {
        $sql .= " WHERE u.full_name LIKE :search OR u.email LIKE :search OR p.name LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Count All Defaults Error: " . $e->getMessage());
        return 0;
    }
}


// --- NEW ADMIN REPORTS FUNCTIONS ---

/**
 * Fetches user registration data within a specified date range.
 *
 * @param string $startDate The start date (Y-m-d).
 * @param string $endDate The end date (Y-m-d).
 * @return array A list of users.
 */
function get_user_registrations_report(string $startDate, string $endDate): array
{
    $sql = "SELECT id, full_name, email, phone, status, created_at 
            FROM users 
            WHERE created_at BETWEEN :start_date AND :end_date
            ORDER BY created_at DESC";
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([':start_date' => $startDate . ' 00:00:00', ':end_date' => $endDate . ' 23:59:59']);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("User Registrations Report Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Calculates a financial summary within a specified date range.
 *
 * @param string $startDate The start date (Y-m-d).
 * @param string $endDate The end date (Y-m-d).
 * @return array An array containing financial totals in kobo.
 */
function get_financial_summary_report(string $startDate, string $endDate): array
{
    $summary = [
        'total_funding' => 0,
        'total_reg_fees' => 0,
        'total_withdrawals' => 0,
    ];

    try {
        $db = db();
        $start = $startDate . ' 00:00:00';
        $end = $endDate . ' 23:59:59';

        // Total Funding (from successful transactions)
        $stmt1 = $db->prepare("SELECT COALESCE(SUM(amount_kobo), 0) FROM transactions WHERE type = 'funding' AND status = 'success' AND created_at BETWEEN :start AND :end");
        $stmt1->execute([':start' => $start, ':end' => $end]);
        $summary['total_funding'] = (int) $stmt1->fetchColumn();

        // Total Registration Fees (from successful transactions)
        $stmt2 = $db->prepare("SELECT COALESCE(SUM(amount_kobo), 0) FROM transactions WHERE type = 'registration_fee' AND status = 'success' AND created_at BETWEEN :start AND :end");
        $stmt2->execute([':start' => $start, ':end' => $end]);
        $summary['total_reg_fees'] = (int) $stmt2->fetchColumn();
        
        // Total Withdrawals (from paid withdrawals)
        $stmt3 = $db->prepare("SELECT COALESCE(SUM(amount_kobo), 0) FROM withdrawals WHERE status = 'paid' AND paid_at BETWEEN :start AND :end");
        $stmt3->execute([':start' => $start, ':end' => $end]);
        $summary['total_withdrawals'] = (int) $stmt3->fetchColumn();

    } catch (PDOException $e) {
        error_log("Financial Summary Report Error: " . $e->getMessage());
    }
    
    return $summary;
}

// --- NEW ADMIN RECONCILIATION FUNCTIONS ---

/**
 * Runs a reconciliation process for a given provider and date range.
 *
 * @param string $provider The payment provider (e.g., 'paystack').
 * @param string $startDate
 * @param string $endDate
 * @return array Contains discrepancies and a summary message.
 */
function run_reconciliation(string $provider, string $startDate, string $endDate): array
{
    $discrepancies = [];
    $summary = "No provider selected or provider not supported.";

    if ($provider === 'paystack') {
        // 1. Fetch transactions from Paystack API
        $provider_transactions = fetch_paystack_transactions_for_reconciliation($startDate, $endDate);
        
        if ($provider_transactions === false) {
            return ['discrepancies' => [], 'summary' => 'Error: Could not fetch transactions from Paystack. Check API keys and logs.'];
        }

        // 2. Fetch local transaction references for the same period and provider
        $local_refs = get_local_transaction_refs($provider, $startDate, $endDate);

        // 3. Compare provider transactions against local records
        foreach ($provider_transactions as $tx) {
            // We only care about successful funding transactions
            if ($tx['status'] === 'success' && strpos($tx['reference'], 'AJO-') === 0) {
                 if (!in_array($tx['reference'], $local_refs)) {
                    // This transaction is missing from our database
                    $discrepancies[] = [
                        'reference' => $tx['reference'],
                        'amount' => $tx['amount'],
                        'customer_email' => $tx['customer']['email'],
                        'paid_at' => $tx['paid_at'],
                    ];
                }
            }
        }
        $summary = "Found " . count($provider_transactions) . " successful transactions on Paystack and " . count($discrepancies) . " missing from the local database for the selected period.";
    }
    
    return ['discrepancies' => $discrepancies, 'summary' => $summary];
}


/**
 * Fetches successful transactions from Paystack for a given date range.
 *
 * @param string $startDate
 * @param string $endDate
 * @return array|false An array of transaction data or false on failure.
 */
function fetch_paystack_transactions_for_reconciliation(string $startDate, string $endDate)
{
    // Paystack's API is paginated, so we might need to handle multiple pages.
    // For simplicity, we'll fetch up to 100 results, which is usually enough for daily reconciliation.
    $endpoint = "/transaction?from={$startDate}&to={$endDate}&status=success&perPage=100";
    $response = call_paystack_api($endpoint, 'GET');
    
    if ($response && isset($response['status']) && $response['status'] === true) {
        return $response['data'];
    }
    return false;
}

/**
 * Gets a list of local transaction references for a specific provider and date range.
 *
 * @param string $provider
 * @param string $startDate
 * @param string $endDate
 * @return array An array of provider_ref strings.
 */
function get_local_transaction_refs(string $provider, string $startDate, string $endDate): array
{
    $sql = "SELECT provider_ref FROM transactions 
            WHERE provider = :provider AND created_at BETWEEN :start AND :end";
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':provider' => $provider,
            ':start' => $startDate . ' 00:00:00',
            ':end' => $endDate . ' 23:59:59'
        ]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Get Local Refs Error: " . $e->getMessage());
        return [];
    }
}

// --- NEW AUDIT LOG FUNCTIONS ---

/**
 * Logs an action performed by an administrator.
 *
 * @param int $adminId The ID of the admin performing the action.
 * @param string $action A short string identifying the action (e.g., 'approve_payment').
 * @param string|null $entityType The type of entity being affected (e.g., 'user', 'transaction').
 * @param int|null $entityId The ID of the entity being affected.
 * @param array $details Additional details about the action to be stored as JSON.
 */
function log_admin_action(int $adminId, string $action, ?string $entityType = null, ?int $entityId = null, array $details = []): void
{
    try {
        $sql = "INSERT INTO audit_logs (admin_id, action, entity_type, entity_id, details, ip_address, user_agent)
                VALUES (:admin_id, :action, :entity_type, :entity_id, :details, :ip, :ua)";
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':admin_id' => $adminId,
            ':action' => $action,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':details' => json_encode($details),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN',
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN'
        ]);
    } catch (PDOException $e) {
        error_log("Audit Log Error: " . $e->getMessage());
    }
}

/**
 * Fetches a paginated list of all audit logs.
 *
 * @param int $page
 * @param int $per_page
 * @param string|null $search
 * @return array
 */
function get_all_audit_logs(int $page = 1, int $per_page = 20, ?string $search = null): array
{
    $offset = ($page - 1) * $per_page;
    $sql = "SELECT al.*, a.full_name as admin_name, a.email as admin_email
            FROM audit_logs al
            JOIN admins a ON al.admin_id = a.id";
    $params = [];

    if ($search) {
        $sql .= " WHERE a.full_name LIKE :search OR a.email LIKE :search OR al.action LIKE :search OR al.entity_type LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= " ORDER BY al.created_at DESC LIMIT :limit OFFSET :offset";
    
    try {
        $stmt = db()->prepare($sql);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        if ($search) $stmt->bindParam(':search', $params[':search']);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get All Audit Logs Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Counts the total number of audit logs, with optional search.
 *
 * @param string|null $search
 * @return int
 */
function count_all_audit_logs(?string $search = null): int
{
    $sql = "SELECT COUNT(al.id) FROM audit_logs al JOIN admins a ON al.admin_id = a.id";
    $params = [];
    if ($search) {
        $sql .= " WHERE a.full_name LIKE :search OR a.email LIKE :search OR al.action LIKE :search OR al.entity_type LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Count All Audit Logs Error: " . $e->getMessage());
        return 0;
    }
}

// --- NEW PLATFORM UPDATES FUNCTIONS ---

/**
 * Fetches all platform updates from the database.
 *
 * @return array A list of all updates.
 */
function get_all_updates(): array
{
    try {
        return db()->query("SELECT * FROM platform_updates ORDER BY created_at DESC")->fetchAll();
    } catch (PDOException $e) {
        error_log("Get All Updates Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Fetches a single platform update by its ID.
 *
 * @param int $updateId The ID of the update.
 * @return array|false The update data or false if not found.
 */
function get_update_by_id(int $updateId)
{
    try {
        $stmt = db()->prepare("SELECT * FROM platform_updates WHERE id = :id");
        $stmt->execute([':id' => $updateId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get Update by ID Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Creates a new platform update.
 *
 * @param array $data The update data from the form.
 * @return bool True on success.
 */
function create_platform_update(array $data): bool
{
    $sql = "INSERT INTO platform_updates (version, title, content, is_published, published_at)
            VALUES (:version, :title, :content, :is_published, :published_at)";
    try {
        $db = db();
        $stmt = $db->prepare($sql);
        $published_at = $data['is_published'] ? date('Y-m-d H:i:s') : null;
        $success = $stmt->execute([
            ':version' => $data['version'],
            ':title' => $data['title'],
            ':content' => $data['content'],
            ':is_published' => $data['is_published'],
            ':published_at' => $published_at
        ]);
        if ($success) {
            $updateId = $db->lastInsertId();
            log_admin_action($_SESSION['admin_id'], 'create_platform_update', 'update', (int)$updateId, $data);
        }
        return $success;
    } catch (PDOException $e) {
        error_log("Create Update Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Updates an existing platform update.
 *
 * @param array $data The update data from the form.
 * @return bool True on success.
 */
function update_platform_update(array $data): bool
{
    $sql = "UPDATE platform_updates SET
                version = :version,
                title = :title,
                content = :content,
                is_published = :is_published,
                published_at = CASE WHEN :is_published = 1 AND published_at IS NULL THEN NOW() ELSE published_at END
            WHERE id = :id";
    try {
        $stmt = db()->prepare($sql);
        $success = $stmt->execute([
            ':id' => $data['id'],
            ':version' => $data['version'],
            ':title' => $data['title'],
            ':content' => $data['content'],
            ':is_published' => $data['is_published']
        ]);
        if ($success) {
            log_admin_action($_SESSION['admin_id'], 'update_platform_update', 'update', $data['id'], $data);
        }
        return $success;
    } catch (PDOException $e) {
        error_log("Update Platform Update Error: " . $e->getMessage());
        return false;
    }
}

// --- NEW ADMIN SETTINGS FUNCTIONS ---

/**
 * Retrieves all settings from the database and returns them as an associative array.
 *
 * @return array An array of settings (key => value).
 */
function get_all_settings(): array
{
    $settings = [];
    try {
        $results = db()->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
        foreach ($results as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (PDOException $e) {
        error_log("Get All Settings Error: " . $e->getMessage());
    }
    return $settings;
}

/**
 * Updates multiple settings in the database.
 *
 * @param array $settings An associative array of settings to update (key => value).
 * @return bool True on success, false on failure.
 */
function update_settings(array $settings): bool
{
    // FIX: Using VALUES(setting_value) is a more robust way to handle ON DUPLICATE KEY UPDATE
    // and avoids potential parameter binding issues.
    $sql = "INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
    try {
        $stmt = db()->prepare($sql);
        foreach ($settings as $key => $value) {
            $stmt->execute([':key' => $key, ':value' => $value]);
        }
        return true;
    } catch (PDOException $e) {
        error_log("Update Settings Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Retrieves a single setting value from the database.
 * Caches settings in a static variable to avoid multiple queries per request.
 *
 * @param string $key The key of the setting to retrieve.
 * @param mixed|null $default The default value to return if the key is not found.
 * @return mixed|null The setting value.
 */
function get_setting(string $key, $default = null)
{
    static $settings = null;
    if ($settings === null) {
        $settings = get_all_settings();
    }
    return $settings[$key] ?? $default;
}

