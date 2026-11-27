
<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$student_id = $_SESSION["user_id"];
$message = "";
$course = null;

$course_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$course_id) {
    exit("Invalid course selected.");
}

// Get course details
$stmt = $pdo->prepare("
    SELECT * FROM courses
    WHERE id = ? AND status = 'available'
");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    exit("Course not found or unavailable.");
}

// Check existing enrollment
$stmt = $pdo->prepare("
    SELECT id, status FROM enrollments
    WHERE student_id = ? AND course_id = ?
");
$stmt->execute([$student_id, $course_id]);
$existing = $stmt->fetch();

if ($existing) {
    $message = "You have already enrolled in this course. Status: "
        . ucfirst($existing["status"]);

} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {
        $stmt = $pdo->prepare("
            INSERT INTO enrollments (student_id, course_id, status)
            VALUES (?, ?, 'pending')
        ");

        $stmt->execute([$student_id, $course_id]);

        header("Location: my_courses.php?success=1");
        exit;

    } catch (PDOException $e) {

        if ($e->getCode() === "23000") {
            $message = "You have already enrolled in this course.";
        } else {
            $message = "Unable to complete enrollment. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll in Course</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

<nav class="bg-blue-900 text-white p-4">
    <div class="max-w-6xl mx-auto flex justify-between">
        <h1 class="font-bold text-xl">Course Enrollment System</h1>
        <a href="dashboard.php">Dashboard</a>
    </div>
</nav>

<main class="max-w-xl mx-auto p-6">

    <div class="bg-white rounded-xl shadow p-6">

        <h2 class="text-2xl font-bold mb-4">Course Enrollment</h2>

        <h3 class="text-xl font-semibold text-blue-800 mb-2">
            <?= htmlspecialchars($course["title"]) ?>
        </h3>

        <p class="text-gray-600 mb-4">
            <?= htmlspecialchars($course["description"]) ?>
        </p>

        <p class="font-semibold mb-5">
            Course Fee: KSh <?= number_format((float)$course["price"], 2) ?>
        </p>

        <?php if ($message): ?>

            <div class="bg-yellow-100 text-yellow-800 p-3 rounded mb-4">
                <?= htmlspecialchars($message) ?>
            </div>

            <a href="my_courses.php"
               class="block text-center bg-blue-700 text-white p-3 rounded-lg">
                View My Courses
            </a>

        <?php else: ?>

            <p class="text-gray-600 mb-4">
                Confirm that you want to enroll in this course.
            </p>

            <form method="POST">

                <button type="submit"
                    class="w-full bg-blue-700 hover:bg-blue-800 text-white p-3 rounded-lg font-semibold">
                    Confirm Enrollment
                </button>

            </form>

        <?php endif; ?>

        <a href="courses.php"
           class="block text-center text-blue-700 mt-4">
            Back to Courses
        </a>

    </div>

</main>

</body>
</html>
