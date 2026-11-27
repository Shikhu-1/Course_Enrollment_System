$body = '{"Body":{"stkCallback":{"MerchantRequestID":"test-001","CheckoutRequestID":"ws_CO_TEST_123","ResultCode":1,"ResultDesc":"Insufficient balance"}}}'
$response = Invoke-WebRequest -Uri "https://rope-rehydrate-disengage.ngrok-free.dev/Course_Enrollment_System/payments/mpesa_callback.php" -Method POST -ContentType "application/json" -Body $body -TimeoutSec 20 -UseBasicParsing
Write-Output "HTTP $($response.StatusCode): $($response.Content)"
