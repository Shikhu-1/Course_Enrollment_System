
<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$student_id = $_SESSION["user_id"];

// Available courses
$stmt = $pdo->query("
    SELECT COUNT(*) FROM courses
    WHERE status = 'available'
");
$available_courses = $stmt->fetchColumn();

// Total enrollments
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM enrollments
    WHERE student_id = ?
");
$stmt->execute([$student_id]);
$total_enrollments = $stmt->fetchColumn();

// Active enrollments
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM enrollments
    WHERE student_id = ? AND status = 'active'
");
$stmt->execute([$student_id]);
$active_enrollments = $stmt->fetchColumn();

// Pending enrollments
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM enrollments
    WHERE student_id = ? AND status = 'pending'
");
$stmt->execute([$student_id]);
$pending_enrollments = $stmt->fetchColumn();

// Recent enrollments
$stmt = $pdo->prepare("
    SELECT
        courses.title,
        enrollments.status,
        enrollments.enrolled_at
    FROM enrollments
    INNER JOIN courses ON enrollments.course_id = courses.id
    WHERE enrollments.student_id = ?
    ORDER BY enrollments.enrolled_at DESC
    LIMIT 5
");
$stmt->execute([$student_id]);
$recent_courses = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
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
        Student Dashboard
    </h2>

    <p class="text-gray-600 mb-6">
        Welcome back, <?= htmlspecialchars($_SESSION["full_name"]) ?>!
        Manage your courses and learning activities here.
    </p>

    <!-- Statistics -->

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">

        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-gray-500">Available Courses</p>
            <h3 class="text-3xl font-bold text-blue-800 mt-2">
                <?= $available_courses ?>
            </h3>
        </div>

        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-gray-500">My Enrollments</p>
            <h3 class="text-3xl font-bold text-purple-700 mt-2">
                <?= $total_enrollments ?>
            </h3>
        </div>

        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-gray-500">Active Courses</p>
            <h3 class="text-3xl font-bold text-green-700 mt-2">
                <?= $active_enrollments ?>
            </h3>
        </div>

        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-gray-500">Pending Enrollments</p>
            <h3 class="text-3xl font-bold text-yellow-600 mt-2">
                <?= $pending_enrollments ?>
            </h3>
        </div>

    </div>

    <!-- Quick links -->

    <h3 class="text-xl font-bold mb-4">Quick Access</h3>

    <div class="grid sm:grid-cols-3 gap-5 mb-8">

        <a href="courses.php"
           class="bg-white p-5 rounded-xl shadow hover:shadow-lg">
            <h4 class="text-lg font-bold text-blue-800">
                Browse Courses
            </h4>
            <p class="text-gray-500 text-sm mt-2">
                Explore available courses and enroll.
            </p>
        </a>

        <a href="my_courses.php"
           class="bg-white p-5 rounded-xl shadow hover:shadow-lg">
            <h4 class="text-lg font-bold text-purple-700">
                My Courses
            </h4>
            <p class="text-gray-500 text-sm mt-2">
                View your enrolled courses.
            </p>
        </a>

        <a href="profile.php"
           class="bg-white p-5 rounded-xl shadow hover:shadow-lg">
            <h4 class="text-lg font-bold text-green-700">
                My Profile
            </h4>
            <p class="text-gray-500 text-sm mt-2">
                Update your personal information.
            </p>
        </a>

    </div>

    <!-- Recent courses -->

    <div class="bg-white rounded-xl shadow p-5">

        <h3 class="text-xl font-bold mb-4">Recently Enrolled Courses</h3>

        <div class="overflow-x-auto">

            <table class="w-full text-left">

                <thead>
                    <tr class="bg-gray-100">
                        <th class="p-3">Course</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Enrollment Date</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($recent_courses) > 0): ?>

                        <?php foreach ($recent_courses as $course): ?>

                            <tr class="border-b">

                                <td class="p-3">
                                    <?= htmlspecialchars($course["title"]) ?>
                                </td>

                                <td class="p-3">
                                    <?= htmlspecialchars(ucfirst($course["status"])) ?>
                                </td>

                                <td class="p-3">
                                    <?= date("d M Y", strtotime($course["enrolled_at"])) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="p-4 text-center text-gray-500">
                                You have not enrolled in any courses yet.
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
