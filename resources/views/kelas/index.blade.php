<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kelas</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>MANAJEMEN KELAS</h1>
            <p class="text-muted">Kelola Data Kelas</p>
        </div>
        <div>
            <a href="/kelas/create" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> TAMBAH KELAS
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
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
            @if($kelas->count() > 0)
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 10%">No</th>
                                <th class="text-center" style="width: 20%">Kelas</th>
                                <th class="text-center" style="width: 50%">Nama Kelas</th>
                                <th class="text-center" style="width: 20%" colspan="2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($kelas as $index => $row)
                                <tr>
                                    <td class="text-center">{{ $index + 1 }}</td>
                                    <td class="text-center">{{ $row->kelas ?? $row['kelas'] }}</td>
                                    <td class="text-center">{{ $row->namakelas ?? $row['namakelas'] }}</td>
                                    <td class="text-center">
                                        <a href="/kelas/{{ $row->id_kelas ?? $row['id_kelas'] }}/edit" 
                                           class="btn btn-outline-primary btn-sm">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                    </td>
                                    <td class="text-center">
                                        <form action="/kelas/{{ $row->id_kelas ?? $row['id_kelas'] }}" 
                                              method="post" 
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus kelas ini?');">
                                            @csrf 
                                            @method("delete")
                                            <button class="btn btn-outline-danger btn-sm" type="submit">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        </form> 
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5">
                    <p class="text-muted">Belum Ada Data Kelas. Silakan Tambah Kelas Baru.</p>
                    <a href="/kelas/create" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Tambah Kelas Pertama
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@include('js')    
</body>
</html>