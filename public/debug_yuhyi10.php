<?php
$host = '127.0.0.1';
$db   = 'raport_mhs';
$user = 'root';
$pass = '';

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$pdo = new PDO($dsn, $user, $pass);

// Update Yuhyi's semester in siswa table to Ganjil
$stmt = $pdo->prepare("UPDATE siswa SET semester = 'Ganjil' WHERE id_siswa = 367");
$stmt->execute();

echo "Updated Yuhyi's semester to Ganjil. Row count: " . $stmt->rowCount() . "\n";
