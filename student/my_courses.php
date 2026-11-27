
<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$student_id = $_SESSION["user_id"];

$stmt = $pdo->prepare("
    SELECT 
        courses.id,
        courses.title,
        courses.description,
        courses.price,
        enrollments.status,
        enrollments.enrolled_at
    FROM enrollments
    INNER JOIN courses ON enrollments.course_id = courses.id
    WHERE enrollments.student_id = ?
    ORDER BY enrollments.enrolled_at DESC
");

$stmt->execute([$student_id]);
$my_courses = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

    <nav class="bg-blue-900 text-white p-4">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Course Enrollment System</h1>
            <a href="dashboard.php" class="hover:text-blue-200">
                Dashboard
            </a>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto p-6">

        <h2 class="text-2xl font-bold text-gray-800 mb-2">
            My Courses
        </h2>

        <p class="text-gray-600 mb-6">
            View all the courses you have enrolled in.
        </p>

        <?php if (count($my_courses) > 0): ?>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">

                <?php foreach ($my_courses as $course): ?>

                    <div class="bg-white rounded-lg shadow p-5">

                        <h3 class="text-xl font-bold mb-2">
                            <?= htmlspecialchars($course["title"]) ?>
                        </h3>

                        <p class="text-gray-600 text-sm mb-4">
                            <?= htmlspecialchars($course["description"]) ?>
                        </p>

                        <p class="mb-2">
                            <strong>Course Fee:</strong>
                            KSh <?= number_format($course["price"], 2) ?>
                        </p>

                        <p class="mb-4">
                            <strong>Enrollment Status:</strong>

                            <?php if ($course["status"] === "active"): ?>
                                <span class="text-green-600 font-semibold">
                                    Active
                                </span>
                            <?php elseif ($course["status"] === "pending"): ?>
                                <span class="text-yellow-600 font-semibold">
                                    Pending
                                </span>
                            <?php else: ?>
                                <span class="text-red-600 font-semibold">
                                    Cancelled
                                </span>
                            <?php endif; ?>
                        </p>

                        <p class="text-gray-500 text-sm">
                            Enrolled on:
                            <?= date("d M Y", strtotime($course["enrolled_at"])) ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="bg-white rounded-lg shadow p-8 text-center">
                <h3 class="text-xl font-semibold mb-2">
                    No Courses Yet
                </h3>

                <p class="text-gray-600 mb-4">
                    You have not enrolled in any courses.
                </p>

                <a href="courses.php"
                   class="inline-block bg-blue-700 text-white px-5 py-2 rounded-lg">
                    Browse Courses
                </a>
            </div>

        <?php endif; ?>

    </main>

</body>
</html>
