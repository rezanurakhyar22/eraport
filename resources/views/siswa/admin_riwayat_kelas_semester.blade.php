<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Kelas dan Semester - Admin | E-Rapor SMK Multistudi High School Batam</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>Riwayat Kelas dan Semester</h1>
            <p class="text-muted">Riwayat perubahan kelas dan semester untuk <strong>{{ $siswa->nama }}</strong></p>
        </div>
        <div>
            <a href="/siswa" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali ke Daftar Siswa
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

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <h5 class="mb-3">Informasi Siswa</h5>
                    <table class="table table-borderless">
                        <tr>
                            <td width="150"><strong>NIS:</strong></td>
                            <td>{{ $siswa->nis ?? '' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Nama:</strong></td>
                            <td>{{ $siswa->nama ?? '' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Kelas Saat Ini:</strong></td>
                            <td>
                                @if($siswa->kelas)
                                    @php
                                        $kelasSaatIni = \App\Models\Kelas::find($siswa->kelas);
                                    @endphp
                                    {{ $kelasSaatIni->namakelas ?? 'Kelas ' . $siswa->kelas }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Semester Saat Ini:</strong></td>
                            <td>{{ $siswa->semester ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td><strong>Tahun Pelajaran:</strong></td>
                            <td>{{ $siswa->tahun_pelajaran ?? '-' }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-clock-history"></i> Daftar Riwayat Kelas dan Semester
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th class="text-center" width="5%">No</th>
                            <th width="20%">Kelas</th>
                            <th width="12%">Semester</th>
                            <th width="18%">Tahun Pelajaran</th>
                            <th width="15%">Tanggal Raport</th>
                            <th class="text-center" width="10%">Status</th>
                            <th class="text-center" width="20%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php 
                            $no = 1;
                            $hasData = false;
                        @endphp
                        @foreach($riwayat as $item)
                            @php $hasData = true; @endphp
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
                                    @if($item->tanggal_raport)
                                        {{ date('d/m/Y', strtotime($item->tanggal_raport)) }}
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
                                <td class="text-center">
                                    <div class="btn-group" role="group">
                                        @if($item->status === 'selesai')
                                            {{-- Tombol Cetak Raport untuk kelas lama --}}
                                            <a href="{{ url('/raport/' . $siswa->id_siswa . '/pdf?kelas=' . $item->id_kelas . '&semester=' . urlencode($item->semester ?? 'Ganjil')) }}" 
                                               class="btn btn-sm btn-primary" 
                                               title="Cetak Raport Kelas Lama"
                                               target="_blank">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        @else
                                            {{-- Tombol Cetak Raport untuk kelas saat ini --}}
                                            <a href="{{ url('/raport/' . $siswa->id_siswa . '/pdf') }}" 
                                               class="btn btn-sm btn-primary" 
                                               title="Cetak Raport Kelas Saat Ini"
                                               target="_blank">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        @endif
                                        {{-- Tombol Download Ledger sesuai kelas dan semester --}}
                                        <a href="{{ url('/ledger/print/' . $item->id_kelas . '?semester=' . urlencode($item->semester ?? 'Ganjil')) }}" 
                                           class="btn btn-sm btn-success" 
                                           title="Download Ledger {{ $item->kelas->namakelas ?? 'Kelas ' . $item->id_kelas }} - Semester {{ $item->semester ?? 'Ganjil' }}"
                                           target="_blank">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <a href="{{ route('admin.riwayat.kelas.semester.edit', $item->id) }}" 
                                           class="btn btn-sm btn-warning" 
                                           title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('admin.riwayat.kelas.semester.destroy', $item->id) }}" 
                                              method="POST" 
                                              class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus riwayat ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @if(!$hasData)
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                                    <p class="mt-2 mb-0">Belum ada riwayat kelas dan semester.</p>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
            
            @if($hasData && $riwayat->where('keterangan')->isNotEmpty())
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i> 
                        Keterangan: Riwayat ini mencatat perubahan kelas dan semester selama masa studi.
                    </small>
                </div>
            @endif
        </div>
    </div>
</div>
@include('js')    
</body>
</html>

