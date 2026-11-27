
<?php
require_once "../includes/admin_check.php";
require_once "../config/database.php";

$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $stmt = $pdo->prepare("
        SELECT id, full_name, email, phone, created_at
        FROM users
        WHERE role = 'student'
        AND (full_name LIKE ? OR email LIKE ?)
        ORDER BY created_at DESC
    ");

    $term = "%" . $search . "%";
    $stmt->execute([$term, $term]);
} else {
    $stmt = $pdo->query("
        SELECT id, full_name, email, phone, created_at
        FROM users
        WHERE role = 'student'
        ORDER BY created_at DESC
    ");
}

$students = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

<nav class="bg-blue-900 text-white p-4">
    <div class="max-w-7xl mx-auto flex justify-between items-center">
        <h1 class="text-xl font-bold">Course Enrollment System</h1>
        <a href="dashboard.php" class="hover:text-blue-200">
            Admin Dashboard
        </a>
    </div>
</nav>

<main class="max-w-7xl mx-auto p-6">

    <h2 class="text-2xl font-bold text-gray-800 mb-2">
        Manage Students
    </h2>

    <p class="text-gray-600 mb-6">
        View and search registered student accounts.
    </p>

    <div class="bg-white rounded-lg shadow p-5">

        <form method="GET" class="flex flex-col sm:flex-row gap-3 mb-6">

            <input
                type="text"
                name="search"
                value="<?= htmlspecialchars($search) ?>"
                placeholder="Search by student name or email..."
                class="border rounded-lg p-3 flex-1"
            >

            <button
                type="submit"
                class="bg-blue-700 text-white px-6 py-3 rounded-lg hover:bg-blue-800">
                Search
            </button>

            <a href="students.php"
               class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg text-center">
                Clear
            </a>

        </form>

        <div class="flex justify-between items-center mb-4">
            <h3 class="font-semibold text-lg">Registered Students</h3>
            <span class="text-sm text-gray-600">
                Total found: <?= count($students) ?>
            </span>
        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-left border-collapse">

                <thead>
                    <tr class="bg-gray-100 text-gray-700">
                        <th class="p-3 border">ID</th>
                        <th class="p-3 border">Full Name</th>
                        <th class="p-3 border">Email</th>
                        <th class="p-3 border">Phone</th>
                        <th class="p-3 border">Registration Date</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($students) > 0): ?>

                        <?php foreach ($students as $student): ?>

                            <tr class="hover:bg-gray-50">

                                <td class="p-3 border">
                                    <?= (int)$student["id"] ?>
                                </td>

                                <td class="p-3 border">
                                    <?= htmlspecialchars($student["full_name"]) ?>
                                </td>

                                <td class="p-3 border">
                                    <?= htmlspecialchars($student["email"]) ?>
                                </td>

                                <td class="p-3 border">
                                    <?= htmlspecialchars($student["phone"] ?? "Not provided") ?>
                                </td>

                                <td class="p-3 border">
                                    <?= date("d M Y", strtotime($student["created_at"])) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="p-5 text-center text-gray-500">
                                No students found.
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
