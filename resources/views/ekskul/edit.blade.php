<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Ekstrakurikuler</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>EDIT DATA EKSTRAKURIKUREL</h1>
            <p class="text-muted">Ubah Data Ekstrakurikuler Siswa</p>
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
            <form method="post" action="/ekskul/{{ $ekskul->id_ekskul }}">
                @csrf
                @method("put")
                
                <div class="mb-3">
                    <label class="form-label">Nama Siswa</label>
                    <input type="text" class="form-control" value="{{ $siswa->nama ?? '' }}" disabled>
                    <input type="hidden" name="nis" value="{{ $ekskul->nis }}">
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="namaekskul" class="form-label">Nama Ekstrakurikuler 1</label>
                        <input type="text" 
                               class="form-control" 
                               id="namaekskul" 
                               name="namaekskul" 
                               value="{{ $ekskul->namaekskul ?? '' }}">
                    </div>
                    <div class="col-md-6">
                        <label for="ket" class="form-label">Keterangan 1</label>
                        <input type="text" 
                               class="form-control" 
                               id="ket" 
                               name="ket" 
                               value="{{ $ekskul->ket ?? '' }}">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="namaekskul2" class="form-label">Nama Ekstrakurikuler 2</label>
                        <input type="text" 
                               class="form-control" 
                               id="namaekskul2" 
                               name="namaekskul2" 
                               value="{{ $ekskul->namaekskul2 ?? '' }}">
                    </div>
                    <div class="col-md-6">
                        <label for="ket2" class="form-label">Keterangan 2</label>
                        <input type="text" 
                               class="form-control" 
                               id="ket2" 
                               name="ket2" 
                               value="{{ $ekskul->ket2 ?? '' }}">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="namaekskul3" class="form-label">Nama Ekstrakurikuler 3</label>
                        <input type="text" 
                               class="form-control" 
                               id="namaekskul3" 
                               name="namaekskul3" 
                               value="{{ $ekskul->namaekskul3 ?? '' }}">
                    </div>
                    <div class="col-md-6">
                        <label for="ket3" class="form-label">Keterangan 3</label>
                        <input type="text" 
                               class="form-control" 
                               id="ket3" 
                               name="ket3" 
                               value="{{ $ekskul->ket3 ?? '' }}">
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> UPDATE
                    </button>
                    <a href="/ekskul" class="btn btn-secondary">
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

