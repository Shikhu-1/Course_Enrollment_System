
<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$student_id = $_SESSION["user_id"];
$message = "";
$message_type = "";

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    exit("Student account not found.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($full_name === "" || $email === "") {
        $message = "Name and email are required.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
        $message_type = "error";

    } else {
        try {
            $update = $pdo->prepare("
                UPDATE users
                SET full_name = ?, email = ?, phone = ?
                WHERE id = ? AND role = 'student'
            ");

            $update->execute([
                $full_name,
                $email,
                $phone,
                $student_id
            ]);

            $_SESSION["full_name"] = $full_name;
            $_SESSION["email"] = $email;

            $message = "Profile updated successfully!";
            $message_type = "success";

            $stmt->execute([$student_id]);
            $student = $stmt->fetch();

        } catch (PDOException $e) {
            if ($e->getCode() === "23000") {
                $message = "That email address is already registered.";
            } else {
                $message = "Unable to update your profile. Please try again.";
            }

            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen">

<nav class="bg-blue-900 text-white p-4">
    <div class="max-w-5xl mx-auto flex justify-between">
        <h1 class="font-bold text-xl">Course Enrollment System</h1>
        <a href="dashboard.php" class="hover:text-blue-200">Dashboard</a>
    </div>
</nav>

<main class="max-w-2xl mx-auto p-6">

    <div class="bg-white rounded-xl shadow p-6">

        <h2 class="text-2xl font-bold mb-2">My Profile</h2>
        <p class="text-gray-600 mb-6">View and update your account information.</p>

        <?php if ($message): ?>
            <div class="p-3 rounded mb-4
                <?= $message_type === 'success'
                    ? 'bg-green-100 text-green-700'
                    : 'bg-red-100 text-red-700' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">

            <div>
                <label class="block font-medium mb-1">Full Name</label>
                <input type="text" name="full_name"
                    value="<?= htmlspecialchars($student["full_name"]) ?>"
                    required
                    class="w-full border rounded-lg p-3">
            </div>

            <div>
                <label class="block font-medium mb-1">Email Address</label>
                <input type="email" name="email"
                    value="<?= htmlspecialchars($student["email"]) ?>"
                    required
                    class="w-full border rounded-lg p-3">
            </div>

            <div>
                <label class="block font-medium mb-1">Phone Number</label>
                <input type="text" name="phone"
                    value="<?= htmlspecialchars($student["phone"] ?? "") ?>"
                    class="w-full border rounded-lg p-3">
            </div>

            <button type="submit"
                class="w-full bg-blue-700 hover:bg-blue-800 text-white p-3 rounded-lg font-semibold">
                Update Profile
            </button>

        </form>

    </div>

</main>

</body>
</html>
