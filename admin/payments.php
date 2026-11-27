
<?php
require_once "../includes/admin_check.php";
require_once "../config/database.php";

// Fetch all payment records
$stmt = $pdo->query("
    SELECT
        payments.id,
        payments.provider,
        payments.reference,
        payments.amount,
        payments.currency,
        payments.status,
        payments.transaction_id,
        payments.created_at,
        users.full_name,
        users.email,
        courses.title
    FROM payments
    JOIN enrollments
        ON payments.enrollment_id = enrollments.id
    JOIN users
        ON enrollments.student_id = users.id
    JOIN courses
        ON enrollments.course_id = courses.id
    ORDER BY payments.created_at DESC
");

$payments = $stmt->fetchAll();

// Calculate payment statistics
$totalPayments = count($payments);
$successfulPayments = 0;
$pendingPayments = 0;
$failedPayments = 0;
$totalRevenue = 0;

foreach ($payments as $payment) {

    if ($payment["status"] === "successful") {
        $successfulPayments++;
        $totalRevenue += (float)$payment["amount"];
    }

    if ($payment["status"] === "pending") {
        $pendingPayments++;
    }

    if ($payment["status"] === "failed") {
        $failedPayments++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

<header class="bg-blue-900 text-white p-5">
    <div class="max-w-7xl mx-auto flex justify-between items-center">
        <h1 class="text-2xl font-bold">CoursePortal Admin</h1>

        <a href="dashboard.php" class="hover:text-blue-200">
            Dashboard
        </a>
    </div>
</header>

<main class="max-w-7xl mx-auto p-6">

    <h2 class="text-3xl font-bold text-gray-800 mb-2">
        Payment Management
    </h2>

    <p class="text-gray-500 mb-8">
        Monitor student payments and transaction records.
    </p>

    <!-- Payment Statistics -->

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Total Payments</p>
            <h3 class="text-2xl font-bold">
                <?= $totalPayments ?>
            </h3>
        </div>

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Successful Payments</p>
            <h3 class="text-2xl font-bold text-green-600">
                <?= $successfulPayments ?>
            </h3>
        </div>

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Pending Payments</p>
            <h3 class="text-2xl font-bold text-yellow-600">
                <?= $pendingPayments ?>
            </h3>
        </div>

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Failed Payments</p>
            <h3 class="text-2xl font-bold text-red-600">
                <?= $failedPayments ?>
            </h3>
        </div>

    </div>

    <!-- Revenue -->

    <div class="bg-white p-6 rounded-xl shadow mb-8">
        <p class="text-gray-500">Total Successful Revenue</p>

        <h3 class="text-3xl font-bold text-blue-800">
            KSh <?= number_format($totalRevenue, 2) ?>
        </h3>
    </div>

    <!-- Payment Records -->

    <div class="bg-white rounded-xl shadow overflow-x-auto">

        <div class="p-5 border-b">
            <h3 class="text-xl font-bold">Payment Records</h3>
        </div>

        <table class="w-full text-left">

            <thead class="bg-gray-100">
                <tr>
                    <th class="p-4">Student</th>
                    <th class="p-4">Course</th>
                    <th class="p-4">Method</th>
                    <th class="p-4">Amount</th>
                    <th class="p-4">Reference</th>
                    <th class="p-4">Status</th>
                    <th class="p-4">Date</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($payments): ?>

                <?php foreach ($payments as $payment): ?>

                    <tr class="border-t">

                        <td class="p-4">
                            <p class="font-semibold">
                                <?= htmlspecialchars($payment["full_name"]) ?>
                            </p>

                            <p class="text-sm text-gray-500">
                                <?= htmlspecialchars($payment["email"]) ?>
                            </p>
                        </td>

                        <td class="p-4">
                            <?= htmlspecialchars($payment["title"]) ?>
                        </td>

                        <td class="p-4">
                            <?= htmlspecialchars(strtoupper($payment["provider"])) ?>
                        </td>

                        <td class="p-4 font-semibold">
                            <?= htmlspecialchars($payment["currency"]) ?>
                            <?= number_format((float)$payment["amount"], 2) ?>
                        </td>

                        <td class="p-4 text-sm">
                            <?= htmlspecialchars($payment["reference"]) ?>
                        </td>

                        <td class="p-4">

                            <?php if ($payment["status"] === "successful"): ?>
                                <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full">
                                    Successful
                                </span>

                            <?php elseif ($payment["status"] === "pending"): ?>
                                <span class="bg-yellow-100 text-yellow-700 px-3 py-1 rounded-full">
                                    Pending
                                </span>

                            <?php else: ?>
                                <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full">
                                    Failed
                                </span>
                            <?php endif; ?>

                        </td>

                        <td class="p-4 text-sm">
                            <?= htmlspecialchars($payment["created_at"]) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="p-8 text-center text-gray-500">
                        No payment records available yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>
</html>
