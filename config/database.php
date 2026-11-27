
<?php

// Load environment variables
$envFile = dirname(__DIR__) . '/.env';

if (!file_exists($envFile)) {
    die("Configuration file .env is missing.");
}

$env = parse_ini_file($envFile);

if ($env === false) {
    die("Unable to read .env file.");
}

// Database credentials
$host = $env['DB_HOST'] ?? 'localhost';
$dbname = $env['DB_NAME'] ?? '';
$username = $env['DB_USER'] ?? '';
$password = $env['DB_PASS'] ?? '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Database connection failed. Check your configuration.");
}
