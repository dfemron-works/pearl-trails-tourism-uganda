<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host    = getenv('MYSQLHOST') ?: 'localhost';
$port    = getenv('MYSQLPORT') ?: '3306';
$dbname  = getenv('MYSQLDATABASE') ?: 'pearl_trails_db';
$user    = getenv('MYSQLUSER') ?: 'root';
$pass    = getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}


try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed. Please verify your credentials in db.php.");
}
