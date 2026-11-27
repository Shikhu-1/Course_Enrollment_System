<?php
/**
 * Paystack payment verifier.
 *
 * Calls the Paystack Verify Transaction API and returns the verified
 * transaction data, or throws a RuntimeException if the transaction
 * is not confirmed as successful.
 *
 * Usage:
 *   require_once __DIR__ . '/../config/paystack_verify.php';
 *   $data = paystackVerify($reference, $secretKey);
 *   // $data['amount']    — amount in kobo
 *   // $data['currency']  — e.g. 'KES'
 *   // $data['email']     — customer email
 *
 * @param  string $reference  Unique payment reference to verify
 * @param  string $secretKey  Paystack secret key (from .env PAYSTACK_SECRET_KEY)
 * @return array              Verified transaction data array
 * @throws RuntimeException   If transaction is not successful or API call fails
 */
function paystackVerify(string $reference, string $secretKey): array
{
    if (!$secretKey) {
        throw new RuntimeException('Paystack secret key is not configured.');
    }

    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is not enabled.');
    }

    $url = 'https://api.paystack.co/transaction/verify/' . rawurlencode($reference);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $secretKey,
        ],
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
        $msg = $result['message'] ?? 'Paystack verification request failed.';
        throw new RuntimeException($msg);
    }

    $data   = $result['data']   ?? [];
    $status = $data['status']   ?? '';

    if ($status !== 'success') {
        throw new RuntimeException(
            'Transaction is not successful. Paystack status: ' . $status
        );
    }

    return [
        'reference'  => $data['reference']             ?? $reference,
        'amount'     => (int)   ($data['amount']        ?? 0),
        'currency'   => strtoupper($data['currency']   ?? ''),
        'email'      => $data['customer']['email']     ?? '',
        'paid_at'    => $data['paid_at']               ?? '',
        'channel'    => $data['channel']               ?? '',
        'gateway_response' => $data['gateway_response'] ?? '',
    ];
}
