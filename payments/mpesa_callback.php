
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/payment_helpers.php';

header('Content-Type: application/json');

function callbackResponse($message, $code = 200) {
    http_response_code($code);
    echo json_encode(['message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    callbackResponse('Invalid request method.', 405);
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

$callback = $data['Body']['stkCallback'] ?? null;

if (!$callback) {
    error_log('Invalid M-Pesa callback received.');
    callbackResponse('Invalid callback data.', 400);
}

$checkoutRequestID = $callback['CheckoutRequestID'] ?? '';
$resultCode = $callback['ResultCode'] ?? null;

if (!$checkoutRequestID || $resultCode === null) {
    callbackResponse('Missing callback information.', 400);
}

// Find the pending payment using the CheckoutRequestID
$stmt = $pdo->prepare("
    SELECT p.*, e.status AS enrollment_status
    FROM payments p
    JOIN enrollments e ON p.enrollment_id = e.id
    WHERE p.transaction_id = ?
      AND p.provider = 'mpesa'
      AND p.status = 'pending'
    LIMIT 1
");

$stmt->execute([$checkoutRequestID]);
$payment = $stmt->fetch();

if (!$payment) {
    // A duplicate callback may arrive after processing.
    callbackResponse('Payment not found or already processed.');
}

// Failed or cancelled payment
if ((int)$resultCode !== 0) {

    $stmt = $pdo->prepare("
        UPDATE payments
        SET status = 'failed',
            payment_response = ?
        WHERE id = ? AND status = 'pending'
    ");

    $stmt->execute([
        $rawInput,
        $payment['id']
    ]);

    callbackResponse('Payment was not completed.');
}

// Load Daraja credentials
$env = parse_ini_file(dirname(__DIR__) . '/.env');

if (!$env) {
    error_log('Unable to load environment for M-Pesa callback.');
    callbackResponse('Configuration error.', 500);
}

$environment = $env['MPESA_ENV'] ?? 'sandbox';

// In production, re-verify the transaction via STK Query before
// trusting the callback. The sandbox STK Query API is unreliable
// and rejects valid transactions, so we trust ResultCode=0 directly.
if ($environment !== 'sandbox') {

    $consumerKey    = $env['MPESA_CONSUMER_KEY']    ?? '';
    $consumerSecret = $env['MPESA_CONSUMER_SECRET'] ?? '';
    $shortcode      = $env['MPESA_SHORTCODE']        ?? '';
    $passkey        = $env['MPESA_PASSKEY']          ?? '';

    if (!$consumerKey || !$consumerSecret || !$shortcode || !$passkey) {
        callbackResponse('M-Pesa configuration incomplete.', 500);
    }

    if (!function_exists('curl_init')) {
        callbackResponse('PHP cURL is not enabled.', 500);
    }

    $baseUrl = 'https://api.safaricom.co.ke';

    // Obtain an access token
    $ch = curl_init($baseUrl . '/oauth/v1/generate?grant_type=client_credentials');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => [
            'Authorization: Basic ' . base64_encode($consumerKey . ':' . $consumerSecret),
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
    ]);

    $tokenResponse = curl_exec($ch);
    $tokenStatus   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $tokenData   = json_decode($tokenResponse ?: '', true);
    $accessToken = $tokenData['access_token'] ?? '';

    if ($tokenStatus !== 200 || !$accessToken) {
        error_log('M-Pesa callback token verification failed.');
        callbackResponse('Could not verify payment.', 500);
    }

    // Perform STK Query to verify the transaction
    $timestamp = date('YmdHis');
    $password  = base64_encode($shortcode . $passkey . $timestamp);

    $queryData = [
        'BusinessShortCode' => $shortcode,
        'Password'          => $password,
        'Timestamp'         => $timestamp,
        'CheckoutRequestID' => $checkoutRequestID,
    ];

    $ch = curl_init($baseUrl . '/mpesa/stkpushquery/v1/query');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ],
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($queryData),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
    ]);

    $queryResponse = curl_exec($ch);
    $queryStatus   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $queryResult = json_decode($queryResponse ?: '', true);

    if (
        $queryStatus !== 200 ||
        !isset($queryResult['ResultCode']) ||
        (string)$queryResult['ResultCode'] !== '0'
    ) {
        error_log('M-Pesa STK Query did not confirm payment: ' . $queryResponse);
        callbackResponse('Payment verification is pending.', 202);
    }
}

// Extract callback metadata
$items = $callback['CallbackMetadata']['Item'] ?? [];

$metadata = [];

foreach ($items as $item) {
    if (isset($item['Name'])) {
        $metadata[$item['Name']] = $item['Value'] ?? null;
    }
}

$receipt = $metadata['MpesaReceiptNumber'] ?? '';
$paidAmount = $metadata['Amount'] ?? null;

if (!$receipt || $paidAmount === null) {
    callbackResponse('Payment details are incomplete.', 202);
}

// Confirm amount matches the payment record.
if ((float)$paidAmount !== (float)$payment['amount']) {
    error_log('M-Pesa amount mismatch for payment ' . $payment['id']);
    callbackResponse('Payment amount mismatch. Manual review required.', 202);
}

// Mark payment successful and activate enrollment.
// This helper uses a database transaction.
$verified = markPaymentSuccessful(
    $pdo,
    $payment['reference'],
    $receipt,
    (float)$paidAmount,
    'KES'
);

if (!$verified) {
    callbackResponse('Payment could not be updated. Please review.', 500);
}

callbackResponse('Payment verified successfully.');
