<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raport - {{ $kelas->namakelas ?? 'Kelas' }}</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>RAPORT SISWA</h1>
            <p class="text-muted">Kelas: <strong>{{ $kelas->namakelas ?? 'Kelas' }}</strong></p>
        </div>
        <div class="d-flex gap-2">
            @if(Auth::user()->role === 'admin')
                <a href="/raport/download-all/{{ $id }}" 
                   class="btn btn-success"
                   onclick="return confirm('Apakah Anda yakin ingin mendownload semua raport untuk kelas ini? Proses ini mungkin memakan waktu beberapa saat.');">
                    <i class="bi bi-download"></i> Download Semua Raport
                </a>
            @endif
            <a href="{{ Auth::user()->role === 'admin' ? url('/raport') : url('/dashboard') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
    
    @if((Auth::user()->role === 'guru' && Auth::user()->id_kelas && Auth::user()->id_kelas > 0) || Auth::user()->role === 'admin')
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form action="/raport/kelas/{{ $id }}" method="get" class="row g-3 align-items-end" id="semesterFilterForm">
                    <div class="col-md-12">
                        <label class="form-label">Filter Semester</label>
                        <select name="semester" id="semesterSelect" class="form-select" onchange="document.getElementById('semesterFilterForm').submit();">
                            @if(isset($semesterList))
                                @foreach($semesterList as $sem)
                                    <option value="{{ $sem }}" {{ ($selectedSemester ?? 'Ganjil') == $sem ? 'selected' : '' }}>
                                        {{ $sem }}
                                    </option>
                                @endforeach
                            @else
                                <option value="Ganjil" {{ ($selectedSemester ?? 'Ganjil') == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                                <option value="Genap" {{ ($selectedSemester ?? 'Ganjil') == 'Genap' ? 'selected' : '' }}>Genap</option>
                            @endif
                        </select>
                    </div>
                </form>
            </div>
        </div>
    @endif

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
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th class="text-center" width="5%">No</th>
                            <th width="15%">NIS / NISN</th>
                            <th width="30%">Nama Siswa</th>
                            <th width="15%">Kelas</th>
                            <th width="10%">Fase</th>
                            <th class="text-center" width="25%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; @endphp
                        @forelse($walas as $row)
                            <tr>
                                <td class="text-center">{{ $no++ }}</td>
                                <td class="text-center">
                                    <strong>{{ $row->nis ?? $row['nis'] }}</strong>
                                </td>
                                <td class="text-uppercase">
                                    {{ $row->nama ?? $row['nama'] }}
                                </td>
                                <td>
                                    <span class="badge bg-info">{{ $row->namakelas ?? $row['namakelas'] }}</span>
                                </td>
                                <td class="text-center">
                                    {{ $row->fase ?? $row['fase'] ?? '-' }}
                                </td>
                                <td class="text-center">
                                    @php
                                        $siswaId = $row->id_siswa ?? $row['id_siswa'];
                                        $raportUrl = '/raport/'.$siswaId.'/pdf';
                                        $semesterParam = $selectedSemester ?? 'Ganjil';
                                        if ($semesterParam) {
                                            $raportUrl .= '?semester='.urlencode($semesterParam);
                                        }
                                    @endphp
                                    <a href="{{ $raportUrl }}" 
                                       target="_blank" 
                                       class="btn btn-primary btn-sm">
                                        <i class="bi bi-printer"></i> CETAK RAPORT
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    @if(Auth::user()->role === 'admin')
                                        Belum ada data siswa yang tersedia.
                                    @else
                                        Belum ada data siswa di kelas Anda.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@include('js')    
</body>
</html>