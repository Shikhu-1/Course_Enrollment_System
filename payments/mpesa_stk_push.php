
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

function respond($success, $message, $data = []) {
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data));
    exit;
}

// Load environment settings
$envFile = dirname(__DIR__) . '/.env';
$env = parse_ini_file($envFile);

if (!$env) {
    respond(false, 'Unable to load environment settings.');
}
// Validate CSRF token
$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    empty($sessionToken) ||
    !hash_equals($sessionToken, $submittedToken)
) {
    respond(false, 'Invalid security token. Please refresh the payment page.');
}

// Check student login
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    respond(false, 'Please log in as a student.');
}

// Accept POST data
$reference = trim($_POST['reference'] ?? '');
$phone = preg_replace('/\D/', '', $_POST['phone'] ?? '');

if ($reference === '') {
    respond(false, 'Payment reference is required.');
}

// Convert phone number to Safaricom format
if (preg_match('/^0[17]\d{8}$/', $phone)) {
    $phone = '254' . substr($phone, 1);
} elseif (preg_match('/^[17]\d{8}$/', $phone)) {
    $phone = '254' . $phone;
}

if (!preg_match('/^254[17]\d{8}$/', $phone)) {
    respond(false, 'Enter a valid Kenyan Safaricom phone number.');
}

// Get pending payment belonging to this student
$stmt = $pdo->prepare("
    SELECT p.*, e.student_id
    FROM payments p
    JOIN enrollments e ON p.enrollment_id = e.id
    WHERE p.reference = ?
      AND e.student_id = ?
      AND p.provider = 'mpesa'
      AND p.status = 'pending'
    LIMIT 1
");

$stmt->execute([$reference, $_SESSION['user_id']]);
$payment = $stmt->fetch();

if (!$payment) {
    respond(false, 'Pending M-Pesa payment not found.');
}

// Load Daraja credentials
$consumerKey = $env['MPESA_CONSUMER_KEY'] ?? '';
$consumerSecret = $env['MPESA_CONSUMER_SECRET'] ?? '';
$shortcode = $env['MPESA_SHORTCODE'] ?? '';
$passkey = $env['MPESA_PASSKEY'] ?? '';
$callbackUrl = $env['MPESA_CALLBACK_URL'] ?? '';
$environment = $env['MPESA_ENV'] ?? 'sandbox';

if (
    !$consumerKey || !$consumerSecret ||
    !$shortcode || !$passkey || !$callbackUrl
) {
    respond(false, 'M-Pesa configuration is incomplete.');
}

if ($environment !== 'sandbox') {
    respond(false, 'This project is currently configured for sandbox testing only.');
}

if (!function_exists('curl_init')) {
    respond(false, 'PHP cURL extension is not enabled.');
}

$baseUrl = 'https://sandbox.safaricom.co.ke';

// Generate access token
$ch = curl_init($baseUrl . '/oauth/v1/generate?grant_type=client_credentials');

curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => [
        'Authorization: Basic ' . base64_encode($consumerKey . ':' . $consumerSecret)
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30
]);

$tokenResponse = curl_exec($ch);
$tokenHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$tokenError = curl_error($ch);
curl_close($ch);

if ($tokenResponse === false || $tokenHttpCode !== 200) {
    error_log('Daraja token error: ' . $tokenError . ' ' . $tokenResponse);
    respond(false, 'Could not authenticate with Safaricom. Check your Daraja credentials.');
}

$tokenData = json_decode($tokenResponse, true);
$accessToken = $tokenData['access_token'] ?? '';

if (!$accessToken) {
    respond(false, 'Safaricom did not return an access token.');
}

// Generate timestamp and password
$timestamp = date('YmdHis');
$password = base64_encode($shortcode . $passkey . $timestamp);

// Daraja expects an integer amount
$amount = (int) ceil((float) $payment['amount']);

if ($amount < 1) {
    respond(false, 'Payment amount must be at least KSh 1.');
}

// Prepare STK Push request
$requestData = [
    'BusinessShortCode' => $shortcode,
    'Password' => $password,
    'Timestamp' => $timestamp,
    'TransactionType' => 'CustomerPayBillOnline',
    'Amount' => $amount,
    'PartyA' => $phone,
    'PartyB' => $shortcode,
    'PhoneNumber' => $phone,
    'CallBackURL' => $callbackUrl,
    'AccountReference' => substr($reference, 0, 12),
    'TransactionDesc' => 'Course enrollment payment'
];

$ch = curl_init($baseUrl . '/mpesa/stkpush/v1/processrequest');

curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ],
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($requestData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30
]);

$stkResponse = curl_exec($ch);
$stkHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$stkError = curl_error($ch);
curl_close($ch);

if ($stkResponse === false) {
    error_log('STK Push connection error: ' . $stkError);
    respond(false, 'Could not connect to Safaricom.');
}

$result = json_decode($stkResponse, true);

if (
    $stkHttpCode !== 200 ||
    !isset($result['CheckoutRequestID'])
) {
    error_log('STK Push error: ' . $stkResponse);
    respond(false, $result['errorMessage'] ?? $result['ResponseDescription'] ?? 'STK Push request failed.');
}

// Save CheckoutRequestID for callback matching
$update = $pdo->prepare("
    UPDATE payments
    SET transaction_id = ?
    WHERE id = ? AND status = 'pending'
");

$update->execute([
    $result['CheckoutRequestID'],
    $payment['id']
]);

respond(true, 'STK Push request sent successfully.', [
    'reference' => $reference,
    'checkout_request_id' => $result['CheckoutRequestID'],
    'customer_message' => $result['CustomerMessage'] ?? 'Check your phone for the payment prompt.'
]);
