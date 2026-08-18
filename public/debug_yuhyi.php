<?php
$dsn = "mysql:host=127.0.0.1;dbname=raport_mhs;charset=utf8mb4";
$user = "root";
$pass = "";
try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("SELECT * FROM siswa WHERE nama LIKE '%Yuhyi%'");
    $stmt->execute();
    $siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Siswa Data:\n";
    print_r($siswa);

    if (count($siswa) > 0) {
        $id_siswa = $siswa[0]['id_siswa'];
        $nis = $siswa[0]['nis'];

        $stmt3 = $pdo->prepare("SELECT COUNT(*) as cnt, nis FROM tb_nilai WHERE nis = ? OR nis = ? GROUP BY nis");
        $stmt3->execute([$id_siswa, $nis]);
        echo "\nNilai Data:\n";
        print_r($stmt3->fetchAll(PDO::FETCH_ASSOC));

        $stmt4 = $pdo->prepare("SELECT * FROM tb_nilai WHERE nis = ? OR nis = ? LIMIT 2");
        $stmt4->execute([$id_siswa, $nis]);
        print_r($stmt4->fetchAll(PDO::FETCH_ASSOC));
    }

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
