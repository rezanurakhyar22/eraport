<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Absensi</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>EDIT DATA ABSENSI</h1>
            <p class="text-muted">Ubah Data Absensi Siswa</p>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" action="/absen/{{ $absen->id_absensi }}">
                @csrf
                @method("put")
                
                <div class="mb-3">
                    <label class="form-label">Nama Siswa</label>
                    <input type="text" class="form-control" value="{{ $siswa->nama ?? '' }}" disabled>
                    <input type="hidden" name="nis" value="{{ $absen->nis }}">
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="sakit" class="form-label">Sakit</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="sakit" 
                                   name="sakit" 
                                   value="{{ $absen->sakit ?? '' }}" 
                                   required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="izin" class="form-label">Izin</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="izin" 
                                   name="izin" 
                                   value="{{ $absen->izin ?? '' }}" 
                                   required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="alpha" class="form-label">Alpha</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="alpha" 
                                   name="alpha" 
                                   value="{{ $absen->alpha ?? '' }}" 
                                   required>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> UPDATE
                    </button>
                    <a href="/absen" class="btn btn-secondary">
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

