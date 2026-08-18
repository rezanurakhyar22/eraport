<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siswa</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="container mt-5 pt-5">

<form action="/ledger/print" method="get">


<table class="table table-striped">
    <tr>
        <th class="text-center">NIS / NISN</th>
        <th class="text-center">Nama Siswa</th>
        <th class="text-center">Kelas</th>
        <th class="text-center">Fase</th>
    </tr>
    <?php 
     if(Auth::user()->role !== 'admin'){
    $no = 1;
    foreach ($walas as $row) {
        if(Auth::user()->id_kelas == $row['id_kelas']){
     ?>  
    <tr>
    <input type="hidden" name="id_siswa[]" id="" value="<?= $row['id_siswa']?>" placeholder="id_siswa">
        <td width="10%" class="text-center"><?= $row['nis'] ?></td>
        <td width="50%"><?= $row['nama'] ?></td>
        <td width="10%" class="text-center"><?= $row['namakelas'] ?></td>
        <td width="10%" class="text-center"><?= $row['fase'] ?></td>
    </tr>
    <?php $no++; } } } ?>
</table>
<button type="submit"></button>
</form>
</div>
@include('js')    
</body>
</html>