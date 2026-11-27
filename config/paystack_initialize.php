<?php
/**
 * Paystack payment initializer.
 *
 * Calls the Paystack Initialize Transaction API and returns the
 * authorization URL to redirect the customer to, or throws a
 * RuntimeException on failure.
 *
 * Usage:
 *   require_once __DIR__ . '/../config/paystack_initialize.php';
 *   $authUrl = paystackInitialize($email, $amountKobo, $reference, $callbackUrl, $secretKey);
 *   header('Location: ' . $authUrl);
 *
 * @param  string $email        Customer email address
 * @param  int    $amountKobo   Amount in the smallest currency unit (kobo for NGN, pesewas for GHS, etc.)
 * @param  string $reference    Unique payment reference
 * @param  string $callbackUrl  Full HTTPS URL Paystack redirects to after payment
 * @param  string $secretKey    Paystack secret key (from .env PAYSTACK_SECRET_KEY)
 * @return string               Paystack authorization URL
 * @throws RuntimeException     On any API or config error
 */
function paystackInitialize(
    string $email,
    int $amountKobo,
    string $reference,
    string $callbackUrl,
    string $secretKey
): string {

    if (!$secretKey) {
        throw new RuntimeException('Paystack secret key is not configured.');
    }

    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is not enabled.');
    }

    $payload = [
        'email'        => $email,
        'amount'       => $amountKobo,
        'reference'    => $reference,
        'callback_url' => $callbackUrl,
        'currency'     => 'KES',
    ];

    $ch = curl_init('https://api.paystack.co/transaction/initialize');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $secretKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
    ]);

    $response   = curl_exec($ch);
    $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError  = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException('Could not connect to Paystack: ' . $curlError);
    }

    $result = json_decode($response, true);

    if ($httpStatus !== 200 || empty($result['status']) || !$result['status']) {
        $msg = $result['message'] ?? 'Paystack initialization failed.';
        throw new RuntimeException($msg);
    }

    $authUrl = $result['data']['authorization_url'] ?? '';

    if (!$authUrl) {
        throw new RuntimeException('Paystack did not return an authorization URL.');
    }

    return $authUrl;
}
