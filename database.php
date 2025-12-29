<?php
// config/database.php

$host = 'localhost';
$db_name = 'super';
$username = 'root';
$password = ''; // Default XAMPP password is empty

try {
    $dsn = "mysql:host=$host;dbname=$db_name;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (\PDOException $e) {
    // In production, log this error instead of showing it
    die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}
?>
