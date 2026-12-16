<?php

$configFile = __DIR__ . '/database.local.php';

if (!file_exists($configFile)) {
    die('Konfigurasi database belum tersedia. Silakan salin database.local.example.php menjadi database.local.php.');
}

$dbConfig = require $configFile;

$host = $dbConfig['host'];
$port = $dbConfig['port'];
$dbname = $dbConfig['dbname'];
$username = $dbConfig['username'];
$password = $dbConfig['password'];
$charset = $dbConfig['charset'];

date_default_timezone_set('Asia/Jakarta');

$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Koneksi database gagal. Periksa konfigurasi database.");
}