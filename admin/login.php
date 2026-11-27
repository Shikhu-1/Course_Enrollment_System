
<?php
session_start();
require_once "../config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare("
        SELECT * FROM users
        WHERE email = ? AND role = 'admin'
        LIMIT 1
    ");

    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin["password"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $admin["id"];
        $_SESSION["full_name"] = $admin["full_name"];
        $_SESSION["email"] = $admin["email"];
        $_SESSION["role"] = $admin["role"];

        header("Location: dashboard.php");
        exit;

    } else {
        $error = "Invalid administrator email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center">

<div class="bg-white shadow-lg rounded-xl p-8 w-full max-w-md">

    <h1 class="text-2xl font-bold text-center text-blue-900 mb-2">
        Administrator Login
    </h1>

    <p class="text-gray-500 text-center mb-6">
        Access the management dashboard
    </p>

    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">

        <div>
            <label class="block font-medium mb-1">Administrator Email</label>
            <input
                type="email"
                name="email"
                required
                class="w-full border rounded-lg p-3"
                placeholder="Enter administrator email">
        </div>

        <div>
            <label class="block font-medium mb-1">Password</label>
            <input
                type="password"
                name="password"
                required
                class="w-full border rounded-lg p-3"
                placeholder="Enter password">
        </div>

        <button
            type="submit"
            class="w-full bg-blue-800 hover:bg-blue-900 text-white p-3 rounded-lg font-semibold">
            Login as Administrator
        </button>

    </form>

    <p class="text-center text-sm text-gray-500 mt-6">
        Course Enrollment System
    </p>

</div>

</body>
</html>
