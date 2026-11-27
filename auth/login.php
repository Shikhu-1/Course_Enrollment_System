
<?php
session_start();
require_once "../config/database.php";

$message = "";

if (isset($_GET["registered"])) {
    $message = "Registration successful! You can now log in.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE email = ? AND role = 'student'"
    );

    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["id"];
        $_SESSION["full_name"] = $user["full_name"];
        $_SESSION["email"] = $user["email"];
        $_SESSION["role"] = $user["role"];

        header("Location: ../student/dashboard.php");
        exit;

    } else {
        $message = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-blue-50 min-h-screen flex items-center justify-center p-4">

<div class="bg-white shadow-xl rounded-xl p-8 w-full max-w-md">

    <h1 class="text-3xl font-bold text-blue-700 text-center mb-2">
        Welcome Back
    </h1>

    <p class="text-gray-500 text-center mb-6">
        Login to your student account
    </p>

    <?php if ($message): ?>
        <div class="bg-blue-100 text-blue-700 p-3 rounded mb-4">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">

        <input type="email" name="email"
            placeholder="Email Address" required
            class="w-full border rounded-lg p-3">

        <input type="password" name="password"
            placeholder="Password" required
            class="w-full border rounded-lg p-3">

        <button type="submit"
            class="w-full bg-blue-700 text-white p-3 rounded-lg hover:bg-blue-800">
            Login
        </button>

    </form>

    <p class="text-center text-gray-600 mt-5">
        Don't have an account?
        <a href="register.php" class="text-blue-700 font-semibold">
            Register
        </a>
    </p>

</div>

</body>
</html>
