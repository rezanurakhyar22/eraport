<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Mata Pelajaran per Kelas | E-Rapor SMK Multistudi High School Batam</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>EDIT MATA PELAJARAN PER KELAS</h1>
            <p class="text-muted">Edit mata pelajaran yang diajar oleh <strong>{{ $walas->namawalas }}</strong> untuk kelas <strong>{{ $kelasData->namakelas ?? 'Kelas ' . $idKelas }}</strong></p>
        </div>
        <div>
            <a href="/walas/{{ $walas->id_walas }}/mapel-kelas" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0">Edit Mata Pelajaran untuk Kelas: <strong>{{ $kelasData->namakelas ?? 'Kelas ' . $idKelas }}</strong></h5>
        </div>
        <div class="card-body">
            <form action="/walas/{{ $walas->id_walas }}/mapel-kelas/{{ $idKelas }}" method="post">
                @csrf
                @method('PUT')
                
                <div class="mb-3">
                    <label for="id_mapel" class="form-label">Pilih Mata Pelajaran <span class="text-danger">*</span></label>
                    <select name="id_mapel[]" id="id_mapel" class="form-select" multiple required>
                        @foreach($mapel as $mpl)
                            <option value="{{ $mpl->id_mapel ?? $mpl['id_mapel'] }}" 
                                    {{ in_array($mpl->id_mapel ?? $mpl['id_mapel'], $selectedMapel) ? 'selected' : '' }}>
                                {{ $mpl->namamapel ?? $mpl['namamapel'] }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Gunakan Ctrl+Click (Windows) atau Cmd+Click (Mac) untuk memilih multiple mata pelajaran</small>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan Perubahan
                    </button>
                    <a href="/walas/{{ $walas->id_walas }}/mapel-kelas" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@include('js')
<script>
    // Inisialisasi select multiple yang lebih user-friendly
    document.getElementById('id_mapel').setAttribute('size', '10');
</script>
</body>
</html>

