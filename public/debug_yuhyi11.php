<?php
$host = '127.0.0.1';
$db   = 'raport_mhs';
$user = 'root';
$pass = '';

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$pdo = new PDO($dsn, $user, $pass);

$stmt = $pdo->query("SELECT id_siswa, nis, nama, semester FROM siswa WHERE nis = '0107484303'");
$siswa = $stmt->fetch(PDO::FETCH_ASSOC);

print_r($siswa);

// Let's force update
if ($siswa) {
    $stmt2 = $pdo->prepare("UPDATE siswa SET semester = 'Ganjil' WHERE id_siswa = ?");
    $stmt2->execute([$siswa['id_siswa']]);
    echo "Forced update. Rows: " . $stmt2->rowCount() . "\n";
}
