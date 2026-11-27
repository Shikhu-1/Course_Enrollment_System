<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect logged-in users to their dashboards
if (isset($_SESSION["user_id"])) {
    if ($_SESSION["role"] === "admin") {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: student/dashboard.php");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-white min-h-screen">

<!-- Navigation -->
<nav class="bg-blue-900 text-white px-6 py-4 shadow-lg">
    <div class="max-w-7xl mx-auto flex justify-between items-center">
        <div class="flex items-center gap-3">
            <div class="bg-blue-700 w-10 h-10 rounded-lg flex items-center justify-center">
                <span class="text-xl font-bold">S</span>
            </div>
            <span class="text-xl font-bold">SchoolPortal</span>
        </div>

        <div class="flex gap-3">
            <a href="auth/login.php"
               class="border border-white px-5 py-2 rounded-lg hover:bg-blue-800 transition">
                Student Login
            </a>
            <a href="admin/login.php"
               class="bg-white text-blue-900 font-semibold px-5 py-2 rounded-lg hover:bg-blue-100 transition">
                Admin Login
            </a>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="bg-gradient-to-br from-blue-900 via-blue-800 to-blue-700 text-white py-24 px-6">
    <div class="max-w-4xl mx-auto text-center">

        <h1 class="text-5xl font-bold mb-6 leading-tight">
            Enroll in Courses.<br>
            <span class="text-blue-200">Learn. Grow. Succeed.</span>
        </h1>

        <p class="text-xl text-blue-100 mb-10 max-w-2xl mx-auto">
            Browse available courses, pay just <strong>KSh 1</strong> to enroll via
            Paystack or M-Pesa, and start learning immediately after payment confirmation.
        </p>

        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="auth/register.php"
               class="bg-white text-blue-900 font-bold text-lg px-8 py-4 rounded-xl hover:bg-blue-100 transition shadow-lg">
                Get Started Free
            </a>
            <a href="auth/login.php"
               class="border-2 border-white text-white font-bold text-lg px-8 py-4 rounded-xl hover:bg-blue-800 transition">
                Sign In
            </a>
        </div>
    </div>
</section>

<!-- Features -->
<section class="py-20 px-6 bg-gray-50">
    <div class="max-w-6xl mx-auto">

        <h2 class="text-3xl font-bold text-center text-gray-800 mb-4">
            Everything You Need
        </h2>
        <p class="text-center text-gray-500 mb-14">
            A complete school management platform built for students and administrators.
        </p>

        <div class="grid md:grid-cols-3 gap-8">

            <div class="bg-white p-8 rounded-2xl shadow hover:shadow-lg transition">
                <div class="bg-blue-100 w-14 h-14 rounded-xl flex items-center justify-center mb-5">
                    <span class="text-3xl">📚</span>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-3">Browse Courses</h3>
                <p class="text-gray-500">
                    Explore a catalogue of available courses with detailed descriptions and transparent pricing.
                </p>
            </div>

            <div class="bg-white p-8 rounded-2xl shadow hover:shadow-lg transition">
                <div class="bg-green-100 w-14 h-14 rounded-xl flex items-center justify-center mb-5">
                    <span class="text-3xl">💳</span>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-3">Flexible Payments</h3>
                <p class="text-gray-500">
                    Pay the KSh 1 enrollment fee using Paystack (card, bank transfer) or M-Pesa STK Push.
                </p>
            </div>

            <div class="bg-white p-8 rounded-2xl shadow hover:shadow-lg transition">
                <div class="bg-purple-100 w-14 h-14 rounded-xl flex items-center justify-center mb-5">
                    <span class="text-3xl">🎓</span>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-3">Instant Access</h3>
                <p class="text-gray-500">
                    Your enrollment activates automatically the moment your payment is verified by the server.
                </p>
            </div>

        </div>
    </div>
</section>

<!-- How it works -->
<section class="py-20 px-6 bg-white">
    <div class="max-w-4xl mx-auto text-center">

        <h2 class="text-3xl font-bold text-gray-800 mb-14">How It Works</h2>

        <div class="grid sm:grid-cols-3 gap-8">

            <div class="text-center">
                <div class="bg-blue-900 text-white w-14 h-14 rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-5">
                    1
                </div>
                <h4 class="font-bold text-gray-800 mb-2">Register</h4>
                <p class="text-gray-500 text-sm">Create your student account in seconds.</p>
            </div>

            <div class="text-center">
                <div class="bg-blue-900 text-white w-14 h-14 rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-5">
                    2
                </div>
                <h4 class="font-bold text-gray-800 mb-2">Pick a Course</h4>
                <p class="text-gray-500 text-sm">Browse available courses and choose one to enroll in.</p>
            </div>

            <div class="text-center">
                <div class="bg-blue-900 text-white w-14 h-14 rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-5">
                    3
                </div>
                <h4 class="font-bold text-gray-800 mb-2">Pay & Learn</h4>
                <p class="text-gray-500 text-sm">Pay KSh 1 via Paystack or M-Pesa and start immediately.</p>
            </div>

        </div>
    </div>
</section>

<!-- Footer -->
<footer class="bg-blue-900 text-white py-8 px-6 text-center">
    <p class="text-blue-200">
        &copy; <?= date("Y") ?> SchoolPortal — School Management System
    </p>
</footer>

</body>
</html>
