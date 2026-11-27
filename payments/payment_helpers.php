
<?php

/**
 * Marks a payment as successful only after the payment
 * provider has been verified by the server.
 *
 * This function must only be called after checking the
 * actual Paystack or M-Pesa transaction with the provider.
 */

function markPaymentSuccessful(
    PDO $pdo,
    string $reference,
    string $transactionId,
    float $verifiedAmount,
    string $verifiedCurrency
): bool {

    try {

        $pdo->beginTransaction();

        // Lock the payment record while processing it
        $stmt = $pdo->prepare("
            SELECT
                payments.id,
                payments.enrollment_id,
                payments.amount,
                payments.currency,
                payments.status
            FROM payments
            WHERE payments.reference = ?
            FOR UPDATE
        ");

        $stmt->execute([$reference]);

        $payment = $stmt->fetch();

        if (!$payment) {
            $pdo->rollBack();
            return false;
        }

        // Check amount and currency against the database
        if (
            abs((float)$payment["amount"] - $verifiedAmount) > 0.001 ||
            strtoupper($payment["currency"]) !== strtoupper($verifiedCurrency)
        ) {
            $pdo->rollBack();
            return false;
        }

        // Prevent duplicate processing
        if ($payment["status"] === "successful") {
            $pdo->commit();
            return true;
        }

        if ($payment["status"] !== "pending") {
            $pdo->rollBack();
            return false;
        }

        // Update payment record
        $stmt = $pdo->prepare("
            UPDATE payments
            SET
                status = 'successful',
                transaction_id = ?
            WHERE id = ?
            AND status = 'pending'
        ");

        $stmt->execute([
            $transactionId,
            $payment["id"]
        ]);

        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }

        // Activate the student's enrollment
        $stmt = $pdo->prepare("
            UPDATE enrollments
            SET status = 'active'
            WHERE id = ?
            AND status = 'pending'
        ");

        $stmt->execute([
            $payment["enrollment_id"]
        ]);

        $pdo->commit();

        return true;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        return false;
    }
}
