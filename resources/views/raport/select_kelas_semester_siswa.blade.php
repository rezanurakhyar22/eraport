<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Kelas dan Semester - Raport</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>Pilih Kelas dan Semester</h1>
            <p class="text-muted">Pilih kelas dan semester untuk melihat raport <strong>{{ $siswa->nama }}</strong></p>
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

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                Pilih Kelas dan Semester untuk Raport
            </h5>
        </div>
        <div class="card-body">
            {{-- Kartu Pilihan Cepat --}}
            @if($riwayatKelasSemester && $riwayatKelasSemester->count() > 0)
                <div class="row g-3">
                    @foreach($riwayatKelasSemester as $riwayat)
                        @php
                            // Pastikan kelas dan semester ada
                            $kelasId = isset($riwayat->kelas) ? (int)$riwayat->kelas : null;
                            $semester = isset($riwayat->semester) ? $riwayat->semester : 'Ganjil';
                            $isSiswa = auth()->check() && auth()->user()->role === 'siswa';
                            $raportBaseUrl = $isSiswa
                                ? '/siswa/raport/' . $siswa->id_siswa . '/pdf'
                                : '/raport/' . $siswa->id_siswa . '/pdf';
                            
                            // Ambil data kelas
                            $kelasData = null;
                            if ($kelasId && $kelasList && $kelasList->count() > 0) {
                                $kelasData = $kelasList->get($kelasId);
                            }
                            $namaKelas = $kelasData ? $kelasData->namakelas : 'Kelas ' . $kelasId;
                            
                            // Tentukan apakah ini kelas saat ini
                            $isSaatIni = ($kelasId == $kelasSaatIni && $semester == $semesterSaatIni);
                        @endphp
                        @if($kelasId)
                            <div class="col-md-6 col-lg-4">
                                <div class="card border h-100 {{ $isSaatIni ? 'border-primary shadow-sm' : 'border-secondary' }}">
                                    <div class="card-body d-flex flex-column">
                                        <h6 class="card-title mb-3">
                                            <i class="bi bi-{{ $isSaatIni ? 'star-fill text-warning' : 'calendar' }}"></i>
                                            {{ $namaKelas }}
                                        </h6>
                                        <p class="text-muted small mb-3">
                                            <i class="bi bi-calendar3"></i> Semester: <strong>{{ $semester }}</strong>
                                        </p>
                                        @if($isSaatIni)
                                            <span class="badge bg-primary mb-2">
                                                <i class="bi bi-star-fill"></i> Kelas Saat Ini
                                            </span>
                                        @else
                                            <span class="badge bg-secondary mb-2">
                                                <i class="bi bi-clock-history"></i> Kelas Lama
                                            </span>
                                        @endif
                                        <div class="mt-auto">
                                            @if($isSaatIni)
                                                {{-- Untuk kelas saat ini, jangan kirim parameter kelas/semester agar menggunakan data siswa saat ini --}}
                                                <a href="{{ $raportBaseUrl }}" 
                                                   target="_blank" 
                                                   class="btn btn-primary w-100">
                                                    <i class="bi bi-file-earmark-text"></i> Lihat Raport
                                                </a>
                                            @else
                                                {{-- Untuk kelas lama, kirim parameter kelas/semester untuk menggunakan data historis --}}
                                                <a href="{{ $raportBaseUrl }}?kelas={{ $kelasId }}&semester={{ urlencode($semester) }}" 
                                                   target="_blank" 
                                                   class="btn btn-outline-primary w-100">
                                                    <i class="bi bi-file-earmark-text"></i> Lihat Raport
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="text-center text-muted py-3">
                    <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                    <p class="mt-2 mb-0">Belum ada riwayat kelas yang tersedia</p>
                </div>
            @endif
        </div>
    </div>

    @if(isset($riwayatDetail) && $riwayatDetail->count() > 0)
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="bi bi-clock-history"></i> Riwayat Kelas dan Semester
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th class="text-center" width="5%">No</th>
                            <th width="20%">Kelas</th>
                            <th width="15%">Semester</th>
                            <th width="20%">Tahun Pelajaran</th>
                            <th width="15%">Tanggal Mulai</th>
                            <th width="15%">Tanggal Selesai</th>
                            <th class="text-center" width="10%">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php 
                            $no = 1;
                        @endphp
                        @foreach($riwayatDetail as $item)
                            <tr>
                                <td class="text-center">{{ $no++ }}</td>
                                <td>
                                    <strong>{{ $item->kelas->namakelas ?? 'Kelas ' . $item->id_kelas }}</strong>
                                </td>
                                <td>
                                    <span class="badge bg-info">{{ $item->semester ?? '-' }}</span>
                                </td>
                                <td>{{ $item->tahun_pelajaran ?? '-' }}</td>
                                <td>
                                    @if($item->tanggal_mulai)
                                        {{ date('d/m/Y', strtotime($item->tanggal_mulai)) }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->tanggal_selesai)
                                        {{ date('d/m/Y', strtotime($item->tanggal_selesai)) }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($item->status === 'aktif')
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
@include('js')    
</body>
</html>

