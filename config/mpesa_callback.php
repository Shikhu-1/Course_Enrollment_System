<?php
/**
 * M-Pesa callback verifier.
 *
 * Verifies a Daraja STK Push callback by querying the Daraja
 * STK Push Query API and returns the verified transaction details,
 * or throws a RuntimeException if verification fails.
 *
 * Usage (called from payments/mpesa_callback.php after parsing the
 * raw POST body):
 *
 *   require_once __DIR__ . '/../config/mpesa_callback.php';
 *   $details = mpesaVerifyCallback($checkoutRequestID, $env);
 *   // $details['receipt']  — MpesaReceiptNumber
 *   // $details['amount']   — Amount paid
 *   // $details['phone']    — PhoneNumber
 *
 * @param  string $checkoutRequestID  The CheckoutRequestID from the callback
 * @param  array  $env                Parsed .env array (from parse_ini_file)
 * @return array                      ['receipt', 'amount', 'phone']
 * @throws RuntimeException           On any API or config error
 */
function mpesaVerifyCallback(
    string $checkoutRequestID,
    array $env
): array {

    $consumerKey    = $env['MPESA_CONSUMER_KEY']    ?? '';
    $consumerSecret = $env['MPESA_CONSUMER_SECRET'] ?? '';
    $shortcode      = $env['MPESA_SHORTCODE']        ?? '';
    $passkey        = $env['MPESA_PASSKEY']          ?? '';
    $environment    = $env['MPESA_ENV']              ?? 'sandbox';

    if (!$consumerKey || !$consumerSecret || !$shortcode || !$passkey) {
        throw new RuntimeException('M-Pesa configuration is incomplete.');
    }

    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is not enabled.');
    }

    $baseUrl = ($environment === 'sandbox')
        ? 'https://sandbox.safaricom.co.ke'
        : 'https://api.safaricom.co.ke';

    // --- Obtain access token ---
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
        throw new RuntimeException('Could not authenticate with Safaricom for callback verification.');
    }

    // --- STK Push Query ---
    $timestamp = date('YmdHis');
    $password  = base64_encode($shortcode . $passkey . $timestamp);

    $queryPayload = [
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
        CURLOPT_POSTFIELDS     => json_encode($queryPayload),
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
        throw new RuntimeException(
            'STK Query did not confirm payment: ' . ($queryResponse ?: 'no response')
        );
    }

    return [
        'result_code' => $queryResult['ResultCode'],
        'result_desc' => $queryResult['ResultDesc'] ?? '',
    ];
}


/**
 * Extracts the receipt number, amount, and phone from the
 * CallbackMetadata items array inside the stkCallback body.
 *
 * @param  array $items  $callback['CallbackMetadata']['Item']
 * @return array         ['receipt', 'amount', 'phone']
 * @throws RuntimeException if required fields are missing
 */
function mpesaExtractMetadata(array $items): array
{
    $metadata = [];
    foreach ($items as $item) {
        if (isset($item['Name'])) {
            $metadata[$item['Name']] = $item['Value'] ?? null;
        }
    }

    $receipt = $metadata['MpesaReceiptNumber'] ?? '';
    $amount  = $metadata['Amount']             ?? null;
    $phone   = $metadata['PhoneNumber']        ?? '';

    if (!$receipt || $amount === null) {
        throw new RuntimeException('Callback metadata is missing receipt or amount.');
    }

    return [
        'receipt' => $receipt,
        'amount'  => (float) $amount,
        'phone'   => (string) $phone,
    ];
}
