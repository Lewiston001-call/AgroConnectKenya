<?php
$configFile = __DIR__ . DIRECTORY_SEPARATOR . "config.local.php";
$config = is_file($configFile) ? require $configFile : [];

if (!is_array($config)) {
    $config = [];
}

$host = $config["db_host"] ?? "localhost";
$username = $config["db_user"] ?? "root";
$password = $config["db_password"] ?? "";
$database = $config["db_name"] ?? "agroconnect_db";

mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    http_response_code(500);
    die("Unable to connect to the database. Please try again later.");
}

if (!$conn->set_charset("utf8mb4")) {
    error_log("Unable to set database character set: " . $conn->error);
    http_response_code(500);
    die("A database configuration error occurred.");
}