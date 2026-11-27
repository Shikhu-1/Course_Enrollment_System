
<?php
require_once "../includes/admin_check.php";
require_once "../config/database.php";

$message = "";
$error = "";

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Add or update course
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        exit("Invalid request. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $course_id = (int)($_POST["course_id"] ?? 0);
    $status = $_POST["status"] ?? "available";

    if ($action === "save") {

        if ($title === "" || $description === "") {
            $error = "Please fill in all required fields.";

        } elseif (!in_array($status, ["available", "unavailable"], true)) {
            $error = "Invalid course status.";

        } else {

            if ($course_id > 0) {

                $stmt = $pdo->prepare(
                    "UPDATE courses
                     SET title = ?, description = ?, status = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    $title, $description, $status, $course_id
                ]);

                $message = "Course updated successfully!";

            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO courses
                    (title, description, price, status)
                    VALUES (?, ?, 1.00, ?)"
                );

                $stmt->execute([
                    $title, $description, $status
                ]);

                $message = "Course added successfully!";
            }
        }
    }

    // Delete course
    if ($action === "delete") {

        $deleteId = (int)($_POST["course_id"] ?? 0);

        $check = $pdo->prepare(
            "SELECT COUNT(*) FROM enrollments WHERE course_id = ?"
        );
        $check->execute([$deleteId]);

        if ($check->fetchColumn() > 0) {

            $error = "This course has enrollments. Mark it unavailable instead.";

        } else {

            $stmt = $pdo->prepare(
                "DELETE FROM courses WHERE id = ?"
            );

            $stmt->execute([$deleteId]);

            $message = "Course deleted successfully!";
        }
    }
}

// Get course for editing
$editCourse = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    $stmt = $pdo->prepare(
        "SELECT * FROM courses WHERE id = ?"
    );

    $stmt->execute([$editId]);
    $editCourse = $stmt->fetch();
}

// Get all courses
$courses = $pdo->query(
    "SELECT * FROM courses ORDER BY created_at DESC"
)->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Courses</title>

    <script src="https://cdn.tailwindcss.com"></script>

</head>

<body class="bg-gray-100">

<div class="max-w-7xl mx-auto p-6">

    <div class="flex flex-wrap justify-between items-center mb-8 gap-4">

        <div>
            <h1 class="text-3xl font-bold text-blue-900">
                Course Management
            </h1>

            <p class="text-gray-500 mt-2">
                Create and manage available courses.
            </p>
        </div>

        <a href="dashboard.php"
           class="bg-blue-900 text-white px-5 py-3 rounded-lg">
            Back to Dashboard
        </a>

    </div>

    <?php if ($message): ?>
        <div class="bg-green-100 text-green-700 p-4 rounded-lg mb-5">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-5">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Course Form -->

    <div class="bg-white p-6 rounded-xl shadow mb-8">

        <h2 class="text-xl font-bold mb-5">

            <?= $editCourse ? "Edit Course" : "Add New Course" ?>

        </h2>

        <form method="POST" class="space-y-4">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="action" value="save">

            <input type="hidden" name="course_id"
                value="<?= $editCourse ? (int)$editCourse["id"] : 0 ?>">

            <div>

                <label class="block font-medium mb-2">
                    Course Title
                </label>

                <input type="text" name="title" required
                    value="<?= htmlspecialchars($editCourse["title"] ?? "") ?>"
                    placeholder="Enter course title"
                    class="w-full border p-3 rounded-lg">

            </div>

            <div>

                <label class="block font-medium mb-2">
                    Course Description
                </label>

                <textarea name="description" rows="4" required
                    placeholder="Enter course description"
                    class="w-full border p-3 rounded-lg"><?= htmlspecialchars($editCourse["description"] ?? "") ?></textarea>

            </div>

            <div>

                <label class="block font-medium mb-2">
                    Course Status
                </label>

                <select name="status"
                    class="w-full border p-3 rounded-lg">

                    <option value="available"
                        <?= ($editCourse["status"] ?? "available") === "available" ? "selected" : "" ?>>
                        Available
                    </option>

                    <option value="unavailable"
                        <?= ($editCourse["status"] ?? "") === "unavailable" ? "selected" : "" ?>>
                        Unavailable
                    </option>

                </select>

            </div>

            <p class="text-gray-500 text-sm">
                Enrollment fee: KSh 1 per course.
            </p>

            <button type="submit"
                class="bg-blue-700 text-white px-6 py-3 rounded-lg hover:bg-blue-800">

                <?= $editCourse ? "Update Course" : "Add Course" ?>

            </button>

            <?php if ($editCourse): ?>

                <a href="courses.php"
                   class="inline-block ml-3 text-gray-600">
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </div>

    <!-- Course List -->

    <div class="bg-white p-6 rounded-xl shadow">

        <h2 class="text-xl font-bold mb-5">
            All Courses
        </h2>

        <div class="overflow-x-auto">

            <table class="w-full text-left">

                <thead class="bg-blue-50">

                    <tr>
                        <th class="p-3">ID</th>
                        <th class="p-3">Course Title</th>
                        <th class="p-3">Fee</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($courses): ?>

                    <?php foreach ($courses as $course): ?>

                        <tr class="border-b">

                            <td class="p-3">
                                <?= (int)$course["id"] ?>
                            </td>

                            <td class="p-3 font-medium">
                                <?= htmlspecialchars($course["title"]) ?>
                            </td>

                            <td class="p-3">
                                KSh <?= number_format((float)$course["price"], 2) ?>
                            </td>

                            <td class="p-3">

                                <?= htmlspecialchars(ucfirst($course["status"])) ?>

                            </td>

                            <td class="p-3">

                                <a href="courses.php?edit=<?= (int)$course["id"] ?>"
                                   class="text-blue-700 font-semibold mr-3">
                                    Edit
                                </a>

                                <form method="POST" class="inline"
                                    onsubmit="return confirm('Are you sure you want to delete this course?')">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                                    <input type="hidden" name="action" value="delete">

                                    <input type="hidden" name="course_id"
                                        value="<?= (int)$course["id"] ?>">

                                    <button type="submit"
                                        class="text-red-600 font-semibold">
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="p-5 text-center text-gray-500">
                            No courses have been added yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
