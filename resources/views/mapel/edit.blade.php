<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Mata Pelajaran</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>Edit Mata Pelajaran</h1>
            <p class="text-muted">Ubah Data Mata Pelajaran</p>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" action="/mapel/{{ $mapel->id_mapel ?? $mapel['id_mapel'] }}">
                @method("put")
                @csrf
                <div class="mb-3">
                    <label for="id_mapel" class="form-label">ID Mapel</label>
                    <input type="text" 
                           class="form-control border-secondary" 
                           id="id_mapel" 
                           value="{{ $mapel->id_mapel ?? $mapel['id_mapel'] }}" 
                           disabled>
                </div>
                <div class="mb-3">
                    <label for="namamapel" class="form-label">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control" 
                           id="namamapel" 
                           name="namamapel" 
                           value="{{ old('namamapel', $mapel->namamapel ?? $mapel['namamapel']) }}"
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
                        <option value="UMUM" {{ old('jenis_mapel', $mapel->jenis_mapel ?? $mapel['jenis_mapel'] ?? '') == 'UMUM' ? 'selected' : '' }}>UMUM</option>
                        <option value="JURUSAN" {{ old('jenis_mapel', $mapel->jenis_mapel ?? $mapel['jenis_mapel'] ?? '') == 'JURUSAN' ? 'selected' : '' }}>JURUSAN</option>
                        <option value="MULOK" {{ old('jenis_mapel', $mapel->jenis_mapel ?? $mapel['jenis_mapel'] ?? '') == 'MULOK' ? 'selected' : '' }}>MULOK</option>
                        <option value="PKK" {{ old('jenis_mapel', $mapel->jenis_mapel ?? $mapel['jenis_mapel'] ?? '') == 'PKK' ? 'selected' : '' }}>PKK</option>
                        <option value="PKL" {{ old('jenis_mapel', $mapel->jenis_mapel ?? $mapel['jenis_mapel'] ?? '') == 'PKL' ? 'selected' : '' }}>PKL</option>
                    </select>
                    @error('jenis_mapel')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="urutan_mapel" class="form-label">Urutan Mata Pelajaran</label>
                    <input type="text" 
                           class="form-control" 
                           id="urutan_mapel" 
                           name="urutan_mapel" 
                           placeholder="Contoh: 1, 2, A, B, dll (opsional)"
                           value="{{ old('urutan_mapel', $mapel->urutan_mapel ?? $mapel['urutan_mapel'] ?? '') }}"
                           maxlength="11">
                    <small class="text-muted">Urutan untuk pengurutan mata pelajaran (opsional)</small>
                    @error('urutan_mapel')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Update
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

