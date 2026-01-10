<?php
$host = 'localhost';
$dbname = 'lms_system';
$username = 'root';
$password = '';


// <?php
// define('BASE_URL', 'http://localhost/lms/');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Set timezone MySQL ke Asia/Jakarta
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>