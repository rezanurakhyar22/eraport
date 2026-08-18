<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Mata Pelajaran</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>Tambah Mata Pelajaran</h1>
            <p class="text-muted">Tambah Mata Pelajaran Baru</p>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" action="/mapel/store">
                @csrf
                <div class="mb-3">
                    <label for="namamapel" class="form-label">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control" 
                           id="namamapel" 
                           name="namamapel" 
                           placeholder="Masukkan nama mata pelajaran"
                           value="{{ old('namamapel') }}"
                           required>
                    @error('namamapel')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="jenis_mapel" class="form-label">Jenis Mata Pelajaran <span class="text-danger">*</span></label>
                    <select class="form-select" 
                            id="jenis_mapel" 
                            name="jenis_mapel" 
                            required>
                        <option value="">-- Pilih Jenis Mata Pelajaran --</option>
                        <option value="UMUM" {{ old('jenis_mapel') == 'UMUM' ? 'selected' : '' }}>UMUM</option>
                        <option value="JURUSAN" {{ old('jenis_mapel') == 'JURUSAN' ? 'selected' : '' }}>JURUSAN</option>
                        <option value="MULOK" {{ old('jenis_mapel') == 'MULOK' ? 'selected' : '' }}>MULOK</option>
                        <option value="PKK" {{ old('jenis_mapel') == 'PKK' ? 'selected' : '' }}>PKK</option>
                        <option value="PKL" {{ old('jenis_mapel') == 'PKL' ? 'selected' : '' }}>PKL</option>
                    </select>
                    @error('jenis_mapel')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Simpan
                    </button>
                    <a href="/mapel" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@include('js')    
</body>
</html>

