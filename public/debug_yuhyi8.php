<?php
$host = '127.0.0.1';
$db   = 'raport_mhs';
$user = 'root';
$pass = '';

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$pdo = new PDO($dsn, $user, $pass);

// Check distinct jenis_mapel
$stmt = $pdo->query("SELECT DISTINCT jenis_mapel FROM tb_mapel");
$jenis = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "Distinct jenis_mapel in tb_mapel:\n";
print_r($jenis);

// Check what jenis_mapel Yuhyi's mapels have
$stmt2 = $pdo->query("SELECT DISTINCT m.jenis_mapel FROM tb_mapel m JOIN tb_nilai n ON m.id_mapel = n.id_mapel WHERE n.nis = 367");
$yuhyi_jenis = $stmt2->fetchAll(PDO::FETCH_COLUMN);

echo "\nYuhyi's jenis_mapel:\n";
print_r($yuhyi_jenis);

// Check what jenis_mapel other students have
$stmt3 = $pdo->query("SELECT DISTINCT m.jenis_mapel FROM tb_mapel m JOIN tb_nilai n ON m.id_mapel = n.id_mapel WHERE n.nis != 367 LIMIT 10");
$other_jenis = $stmt3->fetchAll(PDO::FETCH_COLUMN);

echo "\nOther students' jenis_mapel (sample):\n";
print_r($other_jenis);
