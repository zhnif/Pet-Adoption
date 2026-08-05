<?php
// config/database.php

// config/database.php
$base_url = "http://localhost/PetAdoption";
define('BASE_URL', rtrim($base_url, '/'));

$host     = 'localhost';
$dbname   = 'pet_adoption';
$username = 'root';
$password = ''; // Sesuaikan jika MySQL kamu menggunakan password

try {
    // Membuat koneksi PDO
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $username, $password);
    
    // Set error mode ke Exception agar error query mudah dideteksi saat development
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode ke array asosiatif (FETCH_ASSOC)
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Hentikan program jika koneksi gagal
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>