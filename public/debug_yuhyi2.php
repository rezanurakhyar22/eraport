<?php
$dsn = "mysql:host=127.0.0.1;dbname=raport_mhs;charset=utf8mb4";
$user = "root";
$pass = "";
try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $siswaId = 367;

    $stmt = $pdo->prepare("
        SELECT tb_nilai.*, tb_mapel.namamapel, kelas.namakelas, tb_walas.namawalas 
        FROM tb_nilai
        INNER JOIN tb_mapel ON tb_mapel.id_mapel = tb_nilai.id_mapel
        LEFT JOIN kelas ON kelas.id_kelas = tb_nilai.kelas
        LEFT JOIN tb_walas ON tb_walas.id_kelas = tb_nilai.kelas
        WHERE tb_nilai.nis = ?
    ");
    $stmt->execute([$siswaId]);
    $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Query Result count: " . count($res) . "\n";
    if (count($res) > 0) {
        print_r($res[0]);
    } else {
        echo "No results! Let's check tb_mapel:\n";
        $stmt2 = $pdo->prepare("SELECT * FROM tb_mapel WHERE id_mapel IN (SELECT id_mapel FROM tb_nilai WHERE nis = ?)");
        $stmt2->execute([$siswaId]);
        print_r($stmt2->fetchAll(PDO::FETCH_ASSOC));
    }

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
