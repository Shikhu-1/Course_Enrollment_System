
<?php
require_once "../includes/admin_check.php";
require_once "../config/database.php";

$message = "";

// Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Handle status updates
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        exit("Invalid request. Please refresh the page.");
    }

    $enrollment_id = filter_input(
        INPUT_POST,
        "enrollment_id",
        FILTER_VALIDATE_INT
    );

    $status = $_POST["status"] ?? "";

    if ($enrollment_id && in_array($status, ["active", "cancelled"], true)) {

        $stmt = $pdo->prepare("
            UPDATE enrollments
            SET status = ?
            WHERE id = ?
        ");

        $stmt->execute([$status, $enrollment_id]);

        $message = "Enrollment status updated successfully.";

    } else {
        $message = "Invalid enrollment information.";
    }
}

// Fetch enrollments
$stmt = $pdo->query("
    SELECT
        enrollments.id,
        enrollments.status,
        enrollments.enrolled_at,
        users.full_name,
        users.email,
        courses.title
    FROM enrollments
    JOIN users ON enrollments.student_id = users.id
    JOIN courses ON enrollments.course_id = courses.id
    ORDER BY enrollments.enrolled_at DESC
");

$enrollments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Enrollments</title>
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
        Manage Enrollments
    </h2>

    <p class="text-gray-500 mb-6">
        View and manage student course enrollments.
    </p>

    <?php if ($message): ?>
        <div class="bg-green-100 text-green-800 p-4 rounded-lg mb-5">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow overflow-x-auto">

        <table class="w-full text-left">
            <thead class="bg-gray-100">
                <tr>
                    <th class="p-4">Student</th>
                    <th class="p-4">Email</th>
                    <th class="p-4">Course</th>
                    <th class="p-4">Date</th>
                    <th class="p-4">Status</th>
                    <th class="p-4">Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($enrollments): ?>

                <?php foreach ($enrollments as $enrollment): ?>

                    <tr class="border-t">

                        <td class="p-4">
                            <?= htmlspecialchars($enrollment["full_name"]) ?>
                        </td>

                        <td class="p-4">
                            <?= htmlspecialchars($enrollment["email"]) ?>
                        </td>

                        <td class="p-4">
                            <?= htmlspecialchars($enrollment["title"]) ?>
                        </td>

                        <td class="p-4">
                            <?= htmlspecialchars($enrollment["enrolled_at"]) ?>
                        </td>

                        <td class="p-4">
                            <?= htmlspecialchars(ucfirst($enrollment["status"])) ?>
                        </td>

                        <td class="p-4">

                            <form method="POST" class="flex gap-2">

                                <input type="hidden" name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                                <input type="hidden" name="enrollment_id"
                                    value="<?= (int)$enrollment["id"] ?>">

                                <select name="status"
                                    class="border rounded p-2">

                                    <option value="active">Active</option>
                                    <option value="cancelled">Cancelled</option>

                                </select>

                                <button type="submit"
                                    class="bg-blue-700 text-white px-3 py-2 rounded hover:bg-blue-800">
                                    Update
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="p-6 text-center text-gray-500">
                        No enrollments found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</main>

</body>
</html>
