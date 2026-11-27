
<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$course_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$course_id) {
    exit("Invalid course ID.");
}

$stmt = $pdo->prepare(
    "SELECT * FROM courses
     WHERE id = ? AND status = 'available'"
);

$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    exit("Course not found or unavailable.");
}

// Check existing enrollment
$check = $pdo->prepare(
    "SELECT id, status FROM enrollments
     WHERE student_id = ? AND course_id = ?"
);

$check->execute([$_SESSION["user_id"], $course_id]);
$enrollment = $check->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-blue-50 min-h-screen">

<div class="max-w-3xl mx-auto p-6">

    <a href="courses.php" class="text-blue-700 font-semibold">
        ← Back to Courses
    </a>

    <div class="bg-white rounded-xl shadow-lg p-8 mt-6">

        <div class="text-5xl mb-5">📚</div>

        <h1 class="text-3xl font-bold text-blue-900 mb-4">
            <?= htmlspecialchars($course["title"]) ?>
        </h1>

        <h2 class="font-semibold text-gray-700 mb-2">
            Course Description
        </h2>

        <p class="text-gray-600 leading-7 mb-6">
            <?= nl2br(htmlspecialchars($course["description"])) ?>
        </p>

        <div class="bg-blue-50 p-5 rounded-lg mb-6">

            <p class="text-gray-500">Enrollment Fee</p>

            <h2 class="text-3xl font-bold text-blue-800">
                KSh <?= number_format((float)$course["price"], 2) ?>
            </h2>

        </div>

        <?php if ($enrollment && $enrollment["status"] === "active"): ?>

            <div class="bg-green-100 text-green-800 p-4 rounded-lg">
                You are already enrolled in this course.
            </div>

        <?php elseif ($enrollment && $enrollment["status"] === "pending"): ?>

            <div class="bg-yellow-100 text-yellow-800 p-4 rounded-lg">
                You have a pending enrollment. Complete your payment to access this course.
            </div>

        <?php else: ?>

            <a href="enroll.php?id<?= (int)$course["id"] ?>"
               class="block text-center bg-blue-700 text-white p-4 rounded-lg hover:bg-blue-800">
                Enroll Now
            </a>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
