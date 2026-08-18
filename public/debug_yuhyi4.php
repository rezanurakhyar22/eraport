<?php
$dsn = "mysql:host=127.0.0.1;dbname=raport_mhs;charset=utf8mb4";
$user = "root";
$pass = "";
try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $siswaId = 367;
    $stmt = $pdo->prepare("SELECT * FROM tb_riwayat_kelas_semester WHERE id_siswa = ?");
    $stmt->execute([$siswaId]);
    $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Riwayat Count: " . count($res) . "\n";
    print_r($res);

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
