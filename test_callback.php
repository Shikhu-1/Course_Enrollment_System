<?php
/**
 * Callback test script — simulates two Safaricom POST requests:
 *   1. A failed payment (ResultCode != 0) — should respond 200 "Payment was not completed."
 *   2. A GET request (wrong method)       — should respond 405.
 *
 * Run via: http://localhost/Course_Enrollment_System/test_callback.php
 * Delete this file after testing.
 */

$callbackUrl = 'http://localhost/Course_Enrollment_System/payments/mpesa_callback.php';

function sendPost(string $url, string $jsonBody): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $jsonBody,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $body   = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err    = curl_error($ch);
    curl_close($ch);
    return ['status' => $status, 'body' => $body, 'error' => $err];
}

function sendGet(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $body   = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $body];
}

$results = [];

// --- Test 1: Wrong HTTP method (GET) ---
$r = sendGet($callbackUrl);
$results[] = [
    'test'     => 'Wrong method (GET)',
    'expected' => 405,
    'got'      => $r['status'],
    'body'     => $r['body'],
    'pass'     => $r['status'] === 405,
];

// --- Test 2: Malformed body (no stkCallback key) ---
$r = sendPost($callbackUrl, '{"Body":{}}');
$results[] = [
    'test'     => 'Malformed body — missing stkCallback',
    'expected' => 400,
    'got'      => $r['status'],
    'body'     => $r['body'],
    'pass'     => $r['status'] === 400,
];

// --- Test 3: Valid failed-payment callback (ResultCode 1) ---
$payload = json_encode([
    'Body' => [
        'stkCallback' => [
            'MerchantRequestID' => 'test-merchant-001',
            'CheckoutRequestID' => 'ws_CO_NONEXISTENT_' . time(),
            'ResultCode'        => 1,
            'ResultDesc'        => 'Insufficient balance',
        ],
    ],
]);
$r = sendPost($callbackUrl, $payload);
// Payment not found in DB → "Payment not found or already processed." with 200,
// OR it updates status to failed. Either 200 is acceptable here.
$results[] = [
    'test'     => 'Failed payment callback (ResultCode=1, unknown CheckoutRequestID)',
    'expected' => 200,
    'got'      => $r['status'],
    'body'     => $r['body'],
    'pass'     => $r['status'] === 200,
];

// --- Test 4: Missing CheckoutRequestID ---
$payload = json_encode([
    'Body' => [
        'stkCallback' => [
            'MerchantRequestID' => 'test-002',
            'ResultCode'        => 0,
        ],
    ],
]);
$r = sendPost($callbackUrl, $payload);
$results[] = [
    'test'     => 'Missing CheckoutRequestID',
    'expected' => 400,
    'got'      => $r['status'],
    'body'     => $r['body'],
    'pass'     => $r['status'] === 400,
];

// Output
header('Content-Type: text/html; charset=utf-8');
echo "<!DOCTYPE html><html><head><title>Callback Test</title>";
echo "<style>body{font-family:monospace;padding:20px}";
echo ".pass{color:green}.fail{color:red}table{border-collapse:collapse;width:100%}";
echo "td,th{border:1px solid #ccc;padding:8px 12px;text-align:left}th{background:#f4f4f4}</style></head><body>";
echo "<h2>M-Pesa Callback Reachability Tests</h2>";
echo "<p>Target: <code>{$callbackUrl}</code></p>";
echo "<table><tr><th>Test</th><th>Expected</th><th>Got</th><th>Body</th><th>Result</th></tr>";

$allPass = true;
foreach ($results as $res) {
    $cls = $res['pass'] ? 'pass' : 'fail';
    if (!$res['pass']) $allPass = false;
    echo "<tr>";
    echo "<td>" . htmlspecialchars($res['test']) . "</td>";
    echo "<td>{$res['expected']}</td>";
    echo "<td>{$res['got']}</td>";
    echo "<td><code>" . htmlspecialchars($res['body'] ?: '(empty)') . "</code></td>";
    echo "<td class='{$cls}'>" . ($res['pass'] ? '✅ PASS' : '❌ FAIL') . "</td>";
    echo "</tr>";
}

echo "</table>";
echo "<br><strong>" . ($allPass ? '✅ All tests passed — callback endpoint is reachable and responding correctly.' : '⚠️ Some tests failed — review the rows above.') . "</strong>";
echo "</body></html>";
