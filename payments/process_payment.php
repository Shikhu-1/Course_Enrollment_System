
<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$student_id = $_SESSION["user_id"];
$message = "";
$success = false;
$payment = null;

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$enrollment_id = filter_input(
    INPUT_GET,
    "enrollment_id",
    FILTER_VALIDATE_INT
);

if (!$enrollment_id) {
    exit("Invalid enrollment selected.");
}

$stmt = $pdo->prepare("
    SELECT e.id, e.status, c.title, c.price
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    WHERE e.id = ? AND e.student_id = ?
");

$stmt->execute([$enrollment_id, $student_id]);
$enrollment = $stmt->fetch();

if (!$enrollment) {
    exit("Enrollment not found.");
}

$stmt = $pdo->prepare("
    SELECT id FROM payments
    WHERE enrollment_id = ? AND status = 'successful'
");

$stmt->execute([$enrollment_id]);

if ($stmt->fetch()) {
    exit("Payment has already been completed for this course.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        exit("Invalid request. Please refresh the page.");
    }

    $provider = $_POST["provider"] ?? "";

    if (!in_array($provider, ["paystack", "mpesa"], true)) {
        $message = "Please select a valid payment method.";

    } elseif ($enrollment["status"] !== "pending") {
        $message = "This enrollment is not awaiting payment.";

    } else {

        try {

            $stmt = $pdo->prepare("
                SELECT *
                FROM payments
                WHERE enrollment_id = ?
                AND provider = ?
                AND status = 'pending'
                ORDER BY id DESC
                LIMIT 1
            ");

            $stmt->execute([$enrollment_id, $provider]);
            $payment = $stmt->fetch();

            if (!$payment) {

                $reference = strtoupper($provider)
                    . "-" . bin2hex(random_bytes(8));

                $amount = (float)$enrollment["price"];

                $stmt = $pdo->prepare("
                    INSERT INTO payments
                    (enrollment_id, provider, reference, amount, currency, status)
                    VALUES (?, ?, ?, ?, 'KES', 'pending')
                ");

                $stmt->execute([
                    $enrollment_id,
                    $provider,
                    $reference,
                    $amount
                ]);

                $payment_id = $pdo->lastInsertId();

                $stmt = $pdo->prepare("
                    SELECT * FROM payments WHERE id = ?
                ");

                $stmt->execute([$payment_id]);
                $payment = $stmt->fetch();
            }

            $success = true;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = "Unable to prepare your payment. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Payment</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

<header class="bg-blue-900 text-white p-5">
    <div class="max-w-7xl mx-auto flex justify-between items-center">
        <h1 class="text-2xl font-bold">CoursePortal</h1>
        <a href="../student/my_courses.php">My Courses</a>
    </div>
</header>

<main class="max-w-xl mx-auto p-6">

    <div class="bg-white rounded-xl shadow p-8">

        <h2 class="text-2xl font-bold text-gray-800 mb-2">
            Course Payment
        </h2>

        <p class="text-gray-500 mb-6">
            Choose your preferred payment method.
        </p>

        <div class="bg-blue-50 p-5 rounded-lg mb-6">

            <p class="text-gray-500">Course</p>

            <h3 class="text-xl font-bold text-blue-900">
                <?= htmlspecialchars($enrollment["title"]) ?>
            </h3>

            <p class="mt-3 text-gray-500">Enrollment Fee</p>

            <p class="text-2xl font-bold text-blue-800">
                KSh <?= number_format((float)$enrollment["price"], 2) ?>
            </p>

        </div>

        <?php if ($message): ?>
            <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-5">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($success && $payment): ?>

            <div class="bg-green-50 text-green-800 p-5 rounded-lg mb-5">

                <h3 class="font-bold text-lg mb-2">
                    Payment Record Created
                </h3>

                <p>Payment method:
                    <?= htmlspecialchars(strtoupper($payment["provider"])) ?>
                </p>

                <p>Reference:
                    <?= htmlspecialchars($payment["reference"]) ?>
                </p>

                <p>Amount:
                    KSh <?= number_format((float)$payment["amount"], 2) ?>
                </p>

                <p>Status: Pending</p>

            </div>

            <?php if ($payment["provider"] === "mpesa"): ?>

                <div class="border rounded-lg p-5">

                    <h3 class="text-lg font-bold mb-3">
                        Pay with M-Pesa
                    </h3>

                    <p class="text-gray-600 text-sm mb-4">
                        Enter your M-Pesa phone number. An STK Push
                        request will be sent to your phone.
                    </p>

                    <form id="mpesaForm" class="space-y-4">

                        <input
                            type="hidden"
                            name="reference"
                            value="<?= htmlspecialchars($payment["reference"]) ?>"
                        >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                        >

                        <div>
                            <label class="block font-semibold mb-2">
                                M-Pesa Phone Number
                            </label>

                            <input
                                type="tel"
                                name="phone"
                                placeholder="0712345678"
                                pattern="(0[17][0-9]{8}|254[17][0-9]{8})"
                                required
                                class="w-full border rounded-lg p-3"
                            >

                            <p class="text-xs text-gray-500 mt-1">
                                Example: 0712345678 or 254712345678
                            </p>
                        </div>

                        <button
                            type="submit"
                            id="payButton"
                            class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold p-3 rounded-lg"
                        >
                            Send M-Pesa STK Push
                        </button>

                    </form>

                    <div id="mpesaMessage"
                         class="hidden mt-4 p-4 rounded-lg text-sm"
                         aria-live="polite">
                    </div>

                </div>

            <?php else: ?>

                <div class="bg-yellow-50 text-yellow-800 p-4 rounded-lg">
                    Paystack payment integration will be connected separately.
                </div>

            <?php endif; ?>

            <a href="payment_status.php?reference=<?= urlencode($payment["reference"]) ?>"
               class="block text-center text-blue-700 mt-5">
                Check Payment Status
            </a>

        <?php elseif ($enrollment["status"] !== "pending"): ?>

            <div class="bg-yellow-100 text-yellow-800 p-4 rounded-lg">
                This enrollment is not awaiting payment.
            </div>

        <?php else: ?>

            <form method="POST" class="space-y-5">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                >

                <label class="block border rounded-lg p-4 cursor-pointer hover:bg-blue-50">
                    <input type="radio" name="provider" value="paystack" required>
                    <span class="font-semibold ml-2">Paystack</span>
                    <p class="text-sm text-gray-500 ml-6">
                        Pay using supported online payment methods.
                    </p>
                </label>

                <label class="block border rounded-lg p-4 cursor-pointer hover:bg-blue-50">
                    <input type="radio" name="provider" value="mpesa" required>
                    <span class="font-semibold ml-2">M-Pesa</span>
                    <p class="text-sm text-gray-500 ml-6">
                        Pay using your M-Pesa account.
                    </p>
                </label>

                <button
                    type="submit"
                    class="w-full bg-blue-700 hover:bg-blue-800 text-white font-semibold p-3 rounded-lg"
                >
                    Continue
                </button>

            </form>

        <?php endif; ?>

    </div>

</main>

<script>
const mpesaForm = document.getElementById("mpesaForm");

if (mpesaForm) {

    mpesaForm.addEventListener("submit", async function(event) {

        event.preventDefault();

        const button = document.getElementById("payButton");
        const message = document.getElementById("mpesaMessage");

        button.disabled = true;
        button.textContent = "Sending request...";

        message.classList.remove("hidden", "bg-red-100", "text-red-800");
        message.textContent = "Connecting to Safaricom...";

        try {

            const response = await fetch("mpesa_stk_push.php", {
                method: "POST",
                body: new FormData(mpesaForm)
            });

            const result = await response.json();

            message.textContent = result.message;

            if (result.success) {
                message.className =
                    "mt-4 p-4 rounded-lg text-sm bg-green-100 text-green-800";

                if (result.customer_message) {
                    message.textContent += " " + result.customer_message;
                }

                button.textContent = "Request Sent";
            } else {
                message.className =
                    "mt-4 p-4 rounded-lg text-sm bg-red-100 text-red-800";

                button.disabled = false;
                button.textContent = "Try Again";
            }

        } catch (error) {

            message.className =
                "mt-4 p-4 rounded-lg text-sm bg-red-100 text-red-800";

            message.textContent =
                "Unable to contact the payment server. Please try again.";

            button.disabled = false;
            button.textContent = "Try Again";
        }
    });
}
</script>

</body>
</html>
```