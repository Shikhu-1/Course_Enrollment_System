
<?php
require_once "../includes/admin_check.php";
require_once "../config/database.php";

// Dashboard statistics
$total_students = $pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'student'
")->fetchColumn();

$total_courses = $pdo->query("
    SELECT COUNT(*) FROM courses
")->fetchColumn();

$total_enrollments = $pdo->query("
    SELECT COUNT(*) FROM enrollments
")->fetchColumn();

$active_enrollments = $pdo->query("
    SELECT COUNT(*) FROM enrollments WHERE status = 'active'
")->fetchColumn();

$pending_enrollments = $pdo->query("
    SELECT COUNT(*) FROM enrollments WHERE status = 'pending'
")->fetchColumn();

$total_payments = $pdo->query("
    SELECT COUNT(*) FROM payments
")->fetchColumn();

$successful_payments = $pdo->query("
    SELECT COUNT(*) FROM payments WHERE status = 'successful'
")->fetchColumn();

$total_revenue = $pdo->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM payments
    WHERE status = 'successful'
")->fetchColumn();

// Recent enrollments
$stmt = $pdo->query("
    SELECT
        users.full_name,
        courses.title,
        enrollments.status,
        enrollments.enrolled_at
    FROM enrollments
    INNER JOIN users ON enrollments.student_id = users.id
    INNER JOIN courses ON enrollments.course_id = courses.id
    ORDER BY enrollments.enrolled_at DESC
    LIMIT 5
");

$recent_enrollments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

<nav class="bg-blue-900 text-white p-4">
    <div class="max-w-7xl mx-auto flex justify-between items-center">
        <h1 class="text-xl font-bold">Course Enrollment System</h1>

        <div class="flex items-center gap-4">
            <span class="hidden sm:block">
                <?= htmlspecialchars($_SESSION["full_name"]) ?>
            </span>

            <a href="../auth/logout.php"
               class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg">
                Logout
            </a>
        </div>
    </div>
</nav>

<main class="max-w-7xl mx-auto p-6">

    <h2 class="text-2xl font-bold text-gray-800 mb-2">
        Administrator Dashboard
    </h2>

    <p class="text-gray-600 mb-6">
        Welcome, <?= htmlspecialchars($_SESSION["full_name"]) ?>.
        Manage your course enrollment system here.
    </p>

    <!-- Statistics -->

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Total Students</p>
            <h3 class="text-3xl font-bold text-blue-800 mt-2">
                <?= $total_students ?>
            </h3>
        </div>

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Total Courses</p>
            <h3 class="text-3xl font-bold text-purple-700 mt-2">
                <?= $total_courses ?>
            </h3>
        </div>

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Total Enrollments</p>
            <h3 class="text-3xl font-bold text-indigo-700 mt-2">
                <?= $total_enrollments ?>
            </h3>
        </div>

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Active Enrollments</p>
            <h3 class="text-3xl font-bold text-green-700 mt-2">
                <?= $active_enrollments ?>
            </h3>
        </div>

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Pending Enrollments</p>
            <h3 class="text-3xl font-bold text-yellow-600 mt-2">
                <?= $pending_enrollments ?>
            </h3>
        </div>

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Total Payment Records</p>
            <h3 class="text-3xl font-bold text-blue-700 mt-2">
                <?= $total_payments ?>
            </h3>
        </div>

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Successful Payments</p>
            <h3 class="text-3xl font-bold text-green-700 mt-2">
                <?= $successful_payments ?>
            </h3>
        </div>

        <div class="bg-white p-5 rounded-xl shadow">
            <p class="text-gray-500">Total Revenue</p>
            <h3 class="text-3xl font-bold text-emerald-700 mt-2">
                KSh <?= number_format((float)$total_revenue, 2) ?>
            </h3>
        </div>

    </div>

    <!-- Management links -->

    <h3 class="text-xl font-bold mb-4">System Management</h3>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">

        <a href="students.php"
           class="bg-white p-5 rounded-xl shadow hover:shadow-lg">
            <h4 class="font-bold text-blue-800 text-lg">Manage Students</h4>
            <p class="text-gray-500 text-sm mt-2">
                View registered student accounts.
            </p>
        </a>

        <a href="courses.php"
           class="bg-white p-5 rounded-xl shadow hover:shadow-lg">
            <h4 class="font-bold text-purple-700 text-lg">Manage Courses</h4>
            <p class="text-gray-500 text-sm mt-2">
                Add, edit and remove courses.
            </p>
        </a>

        <a href="enrollments.php"
           class="bg-white p-5 rounded-xl shadow hover:shadow-lg">
            <h4 class="font-bold text-indigo-700 text-lg">Manage Enrollments</h4>
            <p class="text-gray-500 text-sm mt-2">
                Monitor student enrollments.
            </p>
        </a>

        <a href="payments.php"
           class="bg-white p-5 rounded-xl shadow hover:shadow-lg">
            <h4 class="font-bold text-green-700 text-lg">Payment Records</h4>
            <p class="text-gray-500 text-sm mt-2">
                View payment transactions.
            </p>
        </a>

    </div>

    <!-- Recent enrollments -->

    <div class="bg-white rounded-xl shadow p-5">

        <h3 class="text-xl font-bold mb-4">Recent Enrollments</h3>

        <div class="overflow-x-auto">

            <table class="w-full text-left">

                <thead>
                    <tr class="bg-gray-100">
                        <th class="p-3">Student</th>
                        <th class="p-3">Course</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Date</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($recent_enrollments) > 0): ?>

                        <?php foreach ($recent_enrollments as $enrollment): ?>

                            <tr class="border-b">

                                <td class="p-3">
                                    <?= htmlspecialchars($enrollment["full_name"]) ?>
                                </td>

                                <td class="p-3">
                                    <?= htmlspecialchars($enrollment["title"]) ?>
                                </td>

                                <td class="p-3">
                                    <?= htmlspecialchars(ucfirst($enrollment["status"])) ?>
                                </td>

                                <td class="p-3">
                                    <?= date("d M Y", strtotime($enrollment["enrolled_at"])) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="p-4 text-center text-gray-500">
                                No recent enrollments.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

</body>
</html>
