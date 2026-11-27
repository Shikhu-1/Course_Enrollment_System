<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$student_id = $_SESSION["user_id"];

// Fetch all available courses
$stmt = $pdo->query("
    SELECT * FROM courses
    WHERE status = 'available'
    ORDER BY created_at DESC
");
$courses = $stmt->fetchAll();

// Get courses the student is already enrolled in
$enrolled = $pdo->prepare("
    SELECT course_id, status FROM enrollments
    WHERE student_id = ?
");
$enrolled->execute([$student_id]);
$enrolledMap = [];
foreach ($enrolled->fetchAll() as $row) {
    $enrolledMap[$row["course_id"]] = $row["status"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Courses</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

<nav class="bg-blue-900 text-white p-4 shadow">
    <div class="max-w-7xl mx-auto flex justify-between items-center">
        <h1 class="text-xl font-bold">SchoolPortal</h1>
        <div class="flex items-center gap-5">
            <a href="dashboard.php" class="hover:text-blue-200 hidden sm:block">Dashboard</a>
            <a href="my_courses.php" class="hover:text-blue-200 hidden sm:block">My Courses</a>
            <a href="../auth/logout.php"
               class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg text-sm">
                Logout
            </a>
        </div>
    </div>
</nav>

<main class="max-w-7xl mx-auto p-6">

    <div class="mb-8">
        <h2 class="text-3xl font-bold text-gray-800">Available Courses</h2>
        <p class="text-gray-500 mt-2">
            Browse courses below. Each course requires a KSh 1 enrollment fee.
        </p>
    </div>

    <?php if (count($courses) === 0): ?>

        <div class="bg-white rounded-xl shadow p-12 text-center">
            <div class="text-6xl mb-4">📚</div>
            <h3 class="text-xl font-bold text-gray-700 mb-2">No Courses Available</h3>
            <p class="text-gray-500">Check back later for new courses.</p>
        </div>

    <?php else: ?>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">

            <?php foreach ($courses as $course): ?>

                <?php
                    $status = $enrolledMap[$course["id"]] ?? null;
                ?>

                <div class="bg-white rounded-xl shadow hover:shadow-lg transition flex flex-col">

                    <div class="bg-gradient-to-br from-blue-800 to-blue-600 h-32 rounded-t-xl flex items-center justify-center">
                        <span class="text-5xl">📖</span>
                    </div>

                    <div class="p-6 flex flex-col flex-1">

                        <h3 class="text-lg font-bold text-gray-800 mb-3">
                            <?= htmlspecialchars($course["title"]) ?>
                        </h3>

                        <p class="text-gray-500 text-sm leading-relaxed mb-4 flex-1">
                            <?= htmlspecialchars(mb_substr($course["description"], 0, 120)) ?>
                            <?= mb_strlen($course["description"]) > 120 ? "…" : "" ?>
                        </p>

                        <div class="flex items-center justify-between mb-5">
                            <div>
                                <p class="text-xs text-gray-400">Enrollment Fee</p>
                                <p class="text-xl font-bold text-blue-800">
                                    KSh <?= number_format((float)$course["price"], 2) ?>
                                </p>
                            </div>

                            <?php if ($status === "active"): ?>
                                <span class="bg-green-100 text-green-700 text-xs font-semibold px-3 py-1 rounded-full">
                                    Enrolled
                                </span>
                            <?php elseif ($status === "pending"): ?>
                                <span class="bg-yellow-100 text-yellow-700 text-xs font-semibold px-3 py-1 rounded-full">
                                    Pending
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if ($status === "active"): ?>
                            <a href="my_courses.php"
                               class="block text-center bg-green-600 text-white py-2 rounded-lg font-semibold text-sm">
                                View My Courses
                            </a>

                        <?php elseif ($status === "pending"): ?>
                            <?php
                                // Find the pending enrollment ID to resume payment
                                $pendingEnroll = $pdo->prepare("
                                    SELECT id FROM enrollments
                                    WHERE student_id = ? AND course_id = ? AND status = 'pending'
                                ");
                                $pendingEnroll->execute([$student_id, $course["id"]]);
                                $pendingRow = $pendingEnroll->fetch();
                            ?>
                            <a href="../payments/process_payment.php?enrollment_id=<?= (int)($pendingRow["id"] ?? 0) ?>"
                               class="block text-center bg-yellow-500 hover:bg-yellow-600 text-white py-2 rounded-lg font-semibold text-sm">
                                Complete Payment
                            </a>

                        <?php else: ?>
                            <a href="course_details.php?id=<?= (int)$course["id"] ?>"
                               class="block text-center bg-blue-700 hover:bg-blue-800 text-white py-2 rounded-lg font-semibold text-sm">
                                View &amp; Enroll
                            </a>
                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
