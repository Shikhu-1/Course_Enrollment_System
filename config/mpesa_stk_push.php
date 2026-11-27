<?php
/**
 * M-Pesa STK Push helper.
 *
 * Sends a Lipa Na M-Pesa Online (STK Push) request to the Daraja API
 * and returns the parsed response array, or throws a RuntimeException
 * on failure.
 *
 * Usage:
 *   require_once __DIR__ . '/../config/mpesa_stk_push.php';
 *   $result = mpesaStkPush($phone, $amount, $reference, $callbackUrl, $env);
 *
 * @param  string $phone        Safaricom number in 254XXXXXXXXX format
 * @param  int    $amount       Amount in KES (minimum 1)
 * @param  string $reference    AccountReference (max 12 chars)
 * @param  string $callbackUrl  Full HTTPS callback URL
 * @param  array  $env          Parsed .env array (from parse_ini_file)
 * @return array                Daraja STK Push response
 * @throws RuntimeException     On any API or config error
 */
function mpesaStkPush(
    string $phone,
    int $amount,
    string $reference,
    string $callbackUrl,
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

    if ($environment !== 'sandbox') {
        throw new RuntimeException('Only sandbox environment is currently supported.');
    }

    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is not enabled.');
    }

    $baseUrl = 'https://sandbox.safaricom.co.ke';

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
    $tokenError    = curl_error($ch);
    curl_close($ch);

    if ($tokenResponse === false || $tokenStatus !== 200) {
        throw new RuntimeException('Could not authenticate with Safaricom: ' . $tokenError);
    }

    $tokenData   = json_decode($tokenResponse, true);
    $accessToken = $tokenData['access_token'] ?? '';

    if (!$accessToken) {
        throw new RuntimeException('Safaricom did not return an access token.');
    }

    // --- Build STK Push request ---
    $timestamp = date('YmdHis');
    $password  = base64_encode($shortcode . $passkey . $timestamp);

    $payload = [
        'BusinessShortCode' => $shortcode,
        'Password'          => $password,
        'Timestamp'         => $timestamp,
        'TransactionType'   => 'CustomerPayBillOnline',
        'Amount'            => $amount,
        'PartyA'            => $phone,
        'PartyB'            => $shortcode,
        'PhoneNumber'       => $phone,
        'CallBackURL'       => $callbackUrl,
        'AccountReference'  => substr($reference, 0, 12),
        'TransactionDesc'   => 'Course enrollment payment',
    ];

    $ch = curl_init($baseUrl . '/mpesa/stkpush/v1/processrequest');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ],
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
    ]);

    $stkResponse = curl_exec($ch);
    $stkStatus   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $stkError    = curl_error($ch);
    curl_close($ch);

    if ($stkResponse === false) {
        throw new RuntimeException('Could not connect to Safaricom: ' . $stkError);
    }

    $result = json_decode($stkResponse, true);

    if ($stkStatus !== 200 || empty($result['CheckoutRequestID'])) {
        $msg = $result['errorMessage']
            ?? $result['ResponseDescription']
            ?? 'STK Push request failed.';
        throw new RuntimeException($msg);
    }

    return $result;
}
