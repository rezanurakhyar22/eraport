<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Mata Pelajaran | E-Rapor SMK Multistudi High School Batam</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>KELOLA MATA PELAJARAN PER KELAS</h1>
            <p class="text-muted">Atur mata pelajaran yang diajar oleh <strong>{{ $walas->namawalas }}</strong></p>
        </div>
        <div>
            <a href="/walas" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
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

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="mb-0">Tambah Mata Pelajaran per Kelas</h5>
        </div>
        <div class="card-body">
            <form action="/walas/{{ $walas->id_walas }}/mapel-kelas" method="post">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="id_kelas" class="form-label">Pilih Kelas <span class="text-danger">*</span></label>
                        <select name="id_kelas[]" id="id_kelas" class="form-select" multiple required>
                            @foreach($kelas as $kls)
                                <option value="{{ $kls->id_kelas ?? $kls['id_kelas'] }}">
                                    {{ $kls->namakelas ?? $kls['namakelas'] }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Gunakan Ctrl+Click (Windows) atau Cmd+Click (Mac) untuk memilih multiple kelas</small>
                    </div>
                    <div class="col-md-8">
                        <label for="id_mapel" class="form-label">Pilih Mata Pelajaran <span class="text-danger">*</span></label>
                        <select name="id_mapel[]" id="id_mapel" class="form-select" multiple required>
                            @foreach($mapel as $mpl)
                                <option value="{{ $mpl->id_mapel ?? $mpl['id_mapel'] }}">
                                    {{ $mpl->namamapel ?? $mpl['namamapel'] }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Gunakan Ctrl+Click (Windows) atau Cmd+Click (Mac) untuk memilih multiple mata pelajaran</small>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0">Daftar Mata Pelajaran per Kelas</h5>
        </div>
        <div class="card-body">
            @if($guruMapelKelas->count() > 0)
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th class="text-center" width="5%">No</th>
                                <th width="20%">Kelas</th>
                                <th width="60%">Mata Pelajaran</th>
                                <th class="text-center" width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $no = 1; @endphp
                            @foreach($guruMapelKelas as $idKelas => $mapelKelas)
                                @php
                                    $kelasData = collect($kelas)->firstWhere('id_kelas', $idKelas);
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $no++ }}</td>
                                    <td>
                                        <strong>{{ ($kelasData->namakelas ?? $kelasData['namakelas'] ?? '') ?: 'Kelas ' . $idKelas }}</strong>
                                    </td>
                                    <td>
                                        @foreach($mapelKelas as $item)
                                            <span class="badge bg-info me-1 mb-1">
                                                {{ $item->mapel->namamapel ?? '-' }}
                                            </span>
                                        @endforeach
                                    </td>
                                    <td class="text-center">
                                        @if($mapelKelas->first())
                                            <div class="d-flex gap-2 justify-content-center">
                                                <a href="/walas/{{ $walas->id_walas }}/mapel-kelas/{{ $idKelas }}/edit" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a>
                                                <form action="/walas/{{ $walas->id_walas }}/mapel-kelas/{{ $mapelKelas->first()->id }}" 
                                                      method="post" 
                                                      class="d-inline"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus semua mata pelajaran untuk kelas ini?');">
                                                    @csrf 
                                                    @method("delete")
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center text-muted py-4">
                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                    <p class="mt-3">Belum ada mata pelajaran yang diatur untuk guru ini.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@include('js')
<script>
    // Inisialisasi select multiple yang lebih user-friendly
    document.getElementById('id_kelas').setAttribute('size', '8');
    document.getElementById('id_mapel').setAttribute('size', '8');
</script>
</body>
</html>

