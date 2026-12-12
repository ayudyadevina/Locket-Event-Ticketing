<?php

$host = '127.0.0.1';
$port = '3306';
$dbname = 'event_ticketing';
$username = 'root';
$password = ''; // Isi password MySQL lokal

$charset = 'utf8mb4';

// Set PHP timezone to WIB
date_default_timezone_set('Asia/Jakarta');

// PDO connection
$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);

    // Set MySQL session timezone to WIB
    $pdo->exec("SET time_zone = '+07:00'");

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Koneksi database gagal. Periksa konfigurasi database.");
}
