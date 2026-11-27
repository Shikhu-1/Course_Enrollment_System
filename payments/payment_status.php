
<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$student_id = $_SESSION["user_id"];

$reference = trim($_GET["reference"] ?? "");

if ($reference === "") {
    exit("Invalid payment reference.");
}

// Retrieve payment belonging to the logged-in student
$stmt = $pdo->prepare("
    SELECT
        payments.reference,
        payments.amount,
        payments.currency,
        payments.provider,
        payments.status,
        payments.created_at,
        courses.title
    FROM payments
    JOIN enrollments
        ON payments.enrollment_id = enrollments.id
    JOIN courses
        ON enrollments.course_id = courses.id
    WHERE payments.reference = ?
    AND enrollments.student_id = ?
");

$stmt->execute([$reference, $student_id]);

$payment = $stmt->fetch();

if (!$payment) {
    exit("Payment record not found.");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

<header class="bg-blue-900 text-white p-5">
    <div class="max-w-7xl mx-auto flex justify-between items-center">
        <h1 class="text-2xl font-bold">CoursePortal</h1>

        <a href="../student/dashboard.php" class="hover:text-blue-200">
            Dashboard
        </a>
    </div>
</header>

<main class="max-w-xl mx-auto p-6">

    <div class="bg-white rounded-xl shadow p-8">

        <h2 class="text-2xl font-bold mb-5">
            Payment Status
        </h2>

        <div class="space-y-4">

            <div>
                <p class="text-gray-500">Course</p>
                <p class="font-semibold">
                    <?= htmlspecialchars($payment["title"]) ?>
                </p>
            </div>

            <div>
                <p class="text-gray-500">Payment Method</p>
                <p class="font-semibold">
                    <?= htmlspecialchars(strtoupper($payment["provider"])) ?>
                </p>
            </div>

            <div>
                <p class="text-gray-500">Amount</p>
                <p class="font-semibold">
                    <?= htmlspecialchars($payment["currency"]) ?>
                    <?= number_format((float)$payment["amount"], 2) ?>
                </p>
            </div>

            <div>
                <p class="text-gray-500">Reference</p>
                <p class="font-semibold break-all">
                    <?= htmlspecialchars($payment["reference"]) ?>
                </p>
            </div>

            <div>
                <p class="text-gray-500">Status</p>

                <?php if ($payment["status"] === "successful"): ?>

                    <span class="inline-block bg-green-100 text-green-700 px-4 py-2 rounded-lg font-semibold">
                        Successful
                    </span>

                <?php elseif ($payment["status"] === "pending"): ?>

                    <span class="inline-block bg-yellow-100 text-yellow-700 px-4 py-2 rounded-lg font-semibold">
                        Pending
                    </span>

                <?php else: ?>

                    <span class="inline-block bg-red-100 text-red-700 px-4 py-2 rounded-lg font-semibold">
                        Failed
                    </span>

                <?php endif; ?>

            </div>

        </div>

        <div class="mt-8">
            <a href="../student/my_courses.php"
               class="block text-center bg-blue-700 hover:bg-blue-800 text-white p-3 rounded-lg font-semibold">
                Back to My Courses
            </a>
        </div>

    </div>

</main>

</body>
</html>
