

<?php            
 foreach ($walas as $row) {
    if(Auth::user()->id_kelas == $row['id_kelas']){
 
// Set headers for Excel download

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="FORMAT_EKSKUL"'.$row['namakelas'].'".xls"');
header('Pragma: no-cache');
header('Expires: 0');

// Output HTML data as Excel file
    }}
?>
<table border="1">
    <?php 
     if(Auth::user()->role !== 'admin'){
    $no = 1;
        foreach ($mapelnilai as $row) {
        if(Auth::user()->id_kelas == $row['id_kelas']){
     ?>  
    
    <tr>
        <td width="2%" class="text-center"><?= $row['id_siswa'] ?></td>
        <td width="10%"><?= $row['nis'] ?></td>
        <td width="10%" class="text-center"><?= $row['nama'] ?></td>
        <td width="38%" style="background-color:#7ED7C1;">Nama Ekstrakulikuler</td>
        <td width="38%" style="background-color:#BB9CC0;">Keterangan</td>
        <td width="38%" style="background-color:#7ED7C1;">Nama Ekstrakulikuler 2</td>
        <td width="38%" style="background-color:#BB9CC0;">Keterangan 2</td>
        <td width="38%" style="background-color:#7ED7C1;">Nama Ekstrakulikuler 3</td>
        <td width="38%" style="background-color:#BB9CC0;">Keterangan 3</td>
       

       
    </tr>
    <?php $no++; } } }?>
</body>
