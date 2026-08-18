<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Guru | E-Rapor SMK Multistudi High School Batam</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>DATA GURU</h1>
            <p class="text-muted">Kelola Data Guru dan Wali Kelas</p>
        </div>
        @if(Auth::user()->role === 'admin')
        <div>
            <a href="/walas/create" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> TAMBAH GURU
            </a>
        </div>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
    <tr>
        <th class="text-center">No</th>
        <th class="text-center">Nama Guru</th>
        <th class="text-center">Kode Guru</th>
        <th class="text-center">Wali Kelas</th>
        <th class="text-center">Mata Pelajaran</th>
        <th colspan="2" class="text-center">Aksi</th>
    </tr>
    <?php 
    $no = 1;
    foreach ($walas as $row) {
     ?>  
    <tr>
        <td width="10%" class="text-center"><?= $no ?></td>
        <td width="40%"><?= $row['namawalas'] ?></td>
        <td width="20%" class="text-center"><?= $row['username'] ?></td>
        <td width="10%" class="text-center">
            <?php 
                foreach ($kelas as $kls){ 
                    if($kls['id_kelas'] == $row['id_kelas']){
            ?>
                    <?= $kls['namakelas'] ?>
            <?php 
                     } }
            ?>
        </td>
        <td width="20%" class="text-center">
            @php
                try {
                    $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $row['id_walas'])
                        ->with(['mapel', 'kelas'])
                        ->get()
                        ->groupBy('id_kelas');
                } catch (\Exception $e) {
                    $guruMapelKelas = collect([]);
                }
            @endphp
            @if($guruMapelKelas->count() > 0)
                @foreach($guruMapelKelas as $idKelas => $mapelKelas)
                    @php
                        $kelasData = collect($kelas)->firstWhere('id_kelas', $idKelas);
                    @endphp
                    <div class="mb-1">
                        <small class="badge bg-secondary">{{ ($kelasData->namakelas ?? $kelasData['namakelas'] ?? '') ?: 'Kelas ' . $idKelas }}</small>
                        <div class="mt-1">
                            @foreach($mapelKelas as $item)
                                <span class="badge bg-info me-1 mb-1">{{ $item->mapel->namamapel ?? '-' }}</span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @else
                <span class="text-muted small">Belum diatur</span>
            @endif
        </td>

        <?php if(Auth::user()->role !== 'admin'){ ?>
        <td width="10%" class="text-center">
        <a href="/walas/<?= $row['id_walas'] ?>/edit" type="button" class="btn btn-outline-secondary disabled">Edit</a>
        </td>
        <td width="10%" class="text-center">
            <form action="/walas/<?= $row['id_walas']?>" method="post">
                 @csrf 
                    @method("delete")
                         <button class="btn btn-outline-secondary disabled" type="submit">
                                Hapus
                         </button>
              </form> 
        </td> 
        <?php }else{ ?>
        <td width="10%" class="text-center">
            <div class="btn-group" role="group">
                <a href="/walas/<?= $row['id_walas'] ?>/edit" type="button" class="btn btn-sm btn-outline-primary">Edit</a>
                <a href="/walas/<?= $row['id_walas'] ?>/mapel-kelas" type="button" class="btn btn-sm btn-outline-info">
                    <i class="bi bi-book"></i> Mapel
                </a>
            </div>
        </td>
        <td width="10%" class="text-center">
            <form action="/walas/<?= $row['id_walas']?>" method="post">
                 @csrf 
                    @method("delete")
                         <button class="btn btn-sm btn-outline-danger" type="submit">
                                Hapus
                         </button>
              </form> 
        </td>
    </tr>
    <?php  } $no++; } ?>
                </table>
            </div>
        </div>
    </div>
</div>
@include('js')    
</body>
</html>