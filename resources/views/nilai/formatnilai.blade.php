
<?php
// Set headers for Excel download
$user = Auth::user();
$selectedKelas = request('kelas');
$filename = 'FORMAT_NILAI';
if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
    // Walikelas: gunakan nama kelas
    $firstRow = $walas->first();
    if ($firstRow) {
        $filename .= '_' . ($firstRow->namakelas ?? $firstRow['namakelas'] ?? '');
    }
} else {
    // Admin atau guru non-walikelas: gunakan nama mapel
    $filename .= '_' . ($mapel->namamapel ?? $mapel['namamapel'] ?? '');
    
    // Jika admin memilih kelas, tambahkan nama kelas ke filename
    if ($user->role === 'admin' && $selectedKelas && $selectedKelas > 0) {
        $firstRow = $walas->first();
        if ($firstRow) {
            $filename .= '_' . ($firstRow->namakelas ?? $firstRow['namakelas'] ?? '');
        }
    }
}

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');
?>
<table border="1">
    <thead>
        <tr>
            <th width="2%" class="text-center">No</th>
            <th width="10%">NIS / NISN</th>
            <th width="25%" class="text-center">Nama Siswa</th>
            <th width="15%">Kelas</th>
            <th width="15%" class="text-center">Nilai Akhir</th>
            <th width="18%" style="background-color:#7ED7C1;">Capaian Kompetensi Minimum</th>
            <th width="18%" style="background-color:#BB9CC0;">Capaian Kompetensi Maximum</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $no = 1;
        foreach ($mapelnilai as $row) {
            // Data sudah difilter di controller, jadi tampilkan semua
            // Untuk walikelas: controller sudah filter hanya siswa di kelas mereka
            // Untuk guru non-walikelas: controller sudah filter berdasarkan kelas yang dipilih
            // Untuk admin: controller sudah filter jika ada parameter kelas
        ?>  
        <tr>
            <td width="2%" class="text-center"><?= $no ?></td>
            <td width="10%"><?= $row->nis ?? $row['nis'] ?? '' ?></td>
            <td width="25%" class="text-center" style="text-transform:uppercase"><?= $row->nama ?? $row['nama'] ?? '' ?></td>
            <td width="15%"><?= $row->namakelas ?? $row['namakelas'] ?? '' ?></td>
            <td width="15%" class="text-center"></td>
            <td width="18%" style="background-color:#7ED7C1;"></td>
            <td width="18%" style="background-color:#BB9CC0;"></td>
        </tr>
        <?php 
            $no++;
        } 
        ?>
    </tbody>
</table>
