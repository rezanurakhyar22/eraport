<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Nilai</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>EDIT DATA NILAI</h1>
            <p class="text-muted">Ubah Data Nilai Siswa</p>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" action="/nilai/{{ $nilai->id_nilai }}">
                @csrf
                @method("put")
                
                <div class="mb-3">
                    <label class="form-label">Nama Siswa</label>
                    <input type="text" class="form-control" value="{{ $siswa->nama ?? '' }}" disabled>
                </div>

                <div class="mb-3">
                    <label class="form-label">NIS / NISN</label>
                    <input type="text" class="form-control" value="{{ $siswa->nis ?? '' }}" disabled>
                </div>

                <div class="mb-3">
                    <label class="form-label">Mata Pelajaran</label>
                    <input type="text" class="form-control" value="{{ $mapel->namamapel ?? $mapel['namamapel'] ?? '' }}" disabled>
                </div>

                <div class="mb-3">
                    <label for="nilai_akhir" class="form-label">Nilai Akhir <span class="text-danger">*</span></label>
                    <input type="number" 
                           class="form-control @error('nilai_akhir') is-invalid @enderror" 
                           id="nilai_akhir" 
                           name="nilai_akhir" 
                           value="{{ $nilai->nilai_akhir ?? '' }}" 
                           min="0" 
                           max="100"
                           placeholder="Masukkan nilai akhir (0-100)">
                    <small class="text-muted">Nilai Harus Antara 0-100</small>
                    @error('nilai_akhir')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="ckmin" class="form-label">CKM Minimum</label>
                            <input type="text" 
                                   class="form-control @error('ckmin') is-invalid @enderror" 
                                   id="ckmin" 
                                   name="ckmin" 
                                   value="{{ $nilai->ckmin ?? '' }}" 
                                   placeholder="Masukkan CKM Minimum (opsional)">
                            @error('ckmin')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="ckmax" class="form-label">CKM Maximum</label>
                            <input type="text" 
                                   class="form-control @error('ckmax') is-invalid @enderror" 
                                   id="ckmax" 
                                   name="ckmax" 
                                   value="{{ $nilai->ckmax ?? '' }}" 
                                   placeholder="Masukkan CKM Maximum (opsional)">
                            @error('ckmax')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> UPDATE
                    </button>
                    <a href="/datanilai" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> BATAL
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@include('js')    
</body>
</html>

