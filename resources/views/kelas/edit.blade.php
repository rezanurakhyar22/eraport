<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kelas</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>EDIT KELAS</h1>
            <p class="text-muted">Edit data kelas</p>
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
            <form method="post" action="/kelas/{{ $kelas->id_kelas ?? $kelas['id_kelas'] }}">
                @method("put")  
                @csrf
                
                <div class="mb-3">
                    <label for="id_kelas" class="form-label">ID Kelas</label>
                    <input type="text" 
                           class="form-control border-secondary" 
                           id="id_kelas" 
                           name="id_kelas" 
                           value="{{ $kelas->id_kelas ?? $kelas['id_kelas'] }}" 
                           disabled>
                    <small class="text-muted">ID Kelas Tidak Dapat Diubah</small>
                </div>

                <div class="mb-3">
                    <label for="kelas" class="form-label">Kelas <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control @error('kelas') is-invalid @enderror" 
                           id="kelas" 
                           name="kelas" 
                           value="{{ old('kelas', $kelas->kelas ?? $kelas['kelas']) }}"
                           placeholder="Contoh: X, XI, XII"
                           required>
                    @error('kelas')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted">Masukkan Tingkatan Kelas (X, XI, atau XII)</small>
                </div>

                <div class="mb-3">
                    <label for="namakelas" class="form-label">Nama Kelas <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control @error('namakelas') is-invalid @enderror" 
                           id="namakelas" 
                           name="namakelas" 
                           value="{{ old('namakelas', $kelas->namakelas ?? $kelas['namakelas']) }}"
                           placeholder="Contoh: X RPL 1, XI TKJ 2"
                           required>
                    @error('namakelas')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted">Masukkan Nama Lengkap Kelas (contoh: X RPL 1, XI TKJ 2)</small>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Simpan Perubahan
                    </button>
                    <a href="/kelas" class="btn btn-secondary">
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