<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Kelas - Ledger Nilai</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>LEDGER NILAI</h1>
            <p class="text-muted">Pilih kelas untuk melihat ledger nilai</p>
        </div>
        <div>
            <a href="/dashboard" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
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
            <h5 class="card-title mb-4">
                <i class="bi bi-diagram-3"></i> Pilih Kelas
            </h5>
            
            @if($kelas->count() > 0)
                <div class="row g-3">
                    @foreach($kelas as $kls)
                        <div class="col-md-6 col-lg-4">
                            <div class="card border h-100">
                                <div class="card-body d-flex flex-column">
                                    <h6 class="card-title mb-3">
                                        <i class="bi bi-people-fill text-primary"></i>
                                        {{ $kls->namakelas ?? $kls['namakelas'] }}
                                    </h6>
                                    <p class="text-muted small mb-3">
                                        Kelas: {{ $kls->kelas ?? $kls['kelas'] ?? '-' }}
                                    </p>
                                    <div class="d-flex gap-2 mt-auto">
                                        <a href="/ledger/{{ $kls->id_kelas ?? $kls['id_kelas'] }}" 
                                           class="btn btn-primary flex-fill">
                                            <i class="bi bi-journal-check"></i> Lihat Ledger
                                        </a>
                                        <a href="/ledger/print/{{ $kls->id_kelas ?? $kls['id_kelas'] }}" 
                                           class="btn btn-success flex-fill"
                                           target="_blank">
                                            <i class="bi bi-download"></i> Download
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center text-muted py-5">
                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                    <p class="mt-3 mb-0">Belum Ada Data Kelas Yang Tersedia</p>
                </div>
            @endif
        </div>
    </div>
</div>
@include('js')    
</body>
</html>

