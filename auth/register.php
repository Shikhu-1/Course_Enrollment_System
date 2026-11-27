
<?php
session_start();
require_once "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if (
        empty($full_name) || empty($email) ||
        empty($phone) || empty($password)
    ) {
        $message = "All fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";

    } else {

        $check = $pdo->prepare(
            "SELECT id FROM users WHERE email = ?"
        );
        $check->execute([$email]);

        if ($check->fetch()) {
            $message = "Email is already registered.";

        } else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare(
                "INSERT INTO users
                (full_name, email, phone, password, role)
                VALUES (?, ?, ?, ?, 'student')"
            );

            $stmt->execute([
                $full_name,
                $email,
                $phone,
                $hashed_password
            ]);

            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-blue-50 min-h-screen flex items-center justify-center p-4">

<div class="bg-white shadow-xl rounded-xl p-8 w-full max-w-md">

    <h1 class="text-3xl font-bold text-blue-700 text-center mb-2">
        Create Account
    </h1>

    <p class="text-gray-500 text-center mb-6">
        Register as a student
    </p>

    <?php if ($message): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">

        <input type="text" name="full_name"
            placeholder="Full Name" required
            class="w-full border rounded-lg p-3">

        <input type="email" name="email"
            placeholder="Email Address" required
            class="w-full border rounded-lg p-3">

        <input type="tel" name="phone"
            placeholder="Phone Number" required
            class="w-full border rounded-lg p-3">

        <input type="password" name="password"
            placeholder="Password (minimum 8 characters)"
            required minlength="8"
            class="w-full border rounded-lg p-3">

        <input type="password" name="confirm_password"
            placeholder="Confirm Password" required
            class="w-full border rounded-lg p-3">

        <button type="submit"
            class="w-full bg-blue-700 text-white p-3 rounded-lg hover:bg-blue-800">
            Register
        </button>

    </form>

    <p class="text-center text-gray-600 mt-5">
        Already have an account?
        <a href="login.php" class="text-blue-700 font-semibold">
            Login
        </a>
    </p>

</div>

</body>
</html>
