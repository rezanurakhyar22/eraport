<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>DATA ABSENSI</h1>
            <p class="text-muted">Kelola Data Absensi Siswa</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/formatabsen" class="btn btn-warning">
                <i class="bi bi-download"></i> DOWNLOAD FORMAT ABSEN
            </a>
            @if(Auth::user()->role === 'admin')
                <form action="{{ route('absen.delete-all') }}" method="post" class="d-inline" 
                      onsubmit="return confirm('PERINGATAN: Apakah Anda yakin ingin menghapus SEMUA data absensi? Tindakan ini TIDAK DAPAT DIBATALKAN!');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Hapus Semua Data Absensi
                    </button>
                </form>
            @endif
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

    @if((Auth::user()->role === 'admin' && isset($kelasList) && count($kelasList) > 0) || (Auth::user()->role === 'guru' && Auth::user()->id_kelas && Auth::user()->id_kelas > 0))
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form action="/absen" method="get" class="row g-3 align-items-end">
                    @if(Auth::user()->role === 'admin' && isset($kelasList) && count($kelasList) > 0)
                        <div class="col-md-4">
                            <label class="form-label">Filter Kelas</label>
                            <select name="kelas" class="form-select">
                                <option value="all" {{ ($selectedKelas ?? 'all') == 'all' ? 'selected' : '' }}>-- Semua Kelas --</option>
                                @foreach($kelasList as $kls)
                                    <option value="{{ $kls->id_kelas }}" {{ ($selectedKelas ?? '') == $kls->id_kelas ? 'selected' : '' }}>
                                        {{ $kls->namakelas }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    
                    @if((Auth::user()->role === 'admin') || (Auth::user()->role === 'guru' && Auth::user()->id_kelas && Auth::user()->id_kelas > 0))
                        <div class="col-md-4">
                            <label class="form-label">Filter Semester</label>
                            <select name="semester" class="form-select">
                                <option value="all" {{ ($selectedSemester ?? 'all') == 'all' ? 'selected' : '' }}>-- Semua Semester --</option>
                                @if(isset($semesterList))
                                    @foreach($semesterList as $sem)
                                        <option value="{{ $sem }}" {{ ($selectedSemester ?? '') == $sem ? 'selected' : '' }}>
                                            {{ $sem }}
                                        </option>
                                    @endforeach
                                @else
                                    <option value="Ganjil" {{ ($selectedSemester ?? '') == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                                    <option value="Genap" {{ ($selectedSemester ?? '') == 'Genap' ? 'selected' : '' }}>Genap</option>
                                @endif
                            </select>
                        </div>
                    @endif
                    
                    <div class="col-md-{{ (Auth::user()->role === 'admin' && isset($kelasList) && count($kelasList) > 0) || (Auth::user()->role === 'guru' && Auth::user()->id_kelas && Auth::user()->id_kelas > 0) ? '4' : '12' }}">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Filter
                        </button>
                    </div>
                    
                </form>
                
                @if(($selectedKelas ?? 'all') != 'all' || (($selectedSemester ?? 'all') != 'all'))
                    <div class="mt-3">
                        <a href="/absen" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Reset Filter
                        </a>
                        @if(Auth::user()->role === 'admin')
                            @php
                                $filterText = [];
                                if ($selectedKelas && $selectedKelas != 'all' && isset($kelasList)) {
                                    $kelasSelected = is_array($kelasList) ? collect($kelasList)->where('id_kelas', $selectedKelas)->first() : $kelasList->where('id_kelas', $selectedKelas)->first();
                                    if ($kelasSelected) {
                                        $filterText[] = 'Kelas: ' . ($kelasSelected->namakelas ?? $kelasSelected['namakelas'] ?? '');
                                    }
                                }
                                if ($selectedSemester && $selectedSemester != 'all') {
                                    $filterText[] = 'Semester: ' . $selectedSemester;
                                }
                                $filterDisplay = !empty($filterText) ? implode(', ', $filterText) : 'Filter yang dipilih';
                            @endphp
                            <form id="deleteAbsenByFilterForm" action="{{ route('absen.delete-by-filter') }}" method="POST" class="d-inline" onsubmit="return confirmDeleteAbsenByFilter(event, '{{ addslashes($filterDisplay) }}');">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="kelas" value="{{ $selectedKelas ?? 'all' }}">
                                <input type="hidden" name="semester" value="{{ $selectedSemester ?? 'all' }}">
                                <button type="submit" class="btn btn-danger">
                                    <i class="bi bi-trash"></i> Hapus Absensi Sesuai Filter
                                </button>
                            </form>
                            <script>
                                function confirmDeleteAbsenByFilter(event, filterDisplay) {
                                    if (!confirm('PERINGATAN: Apakah Anda yakin ingin menghapus data absensi sesuai filter yang dipilih?\n\n' + filterDisplay + '\n\nTindakan ini TIDAK DAPAT DIBATALKAN!')) {
                                        event.preventDefault();
                                        return false;
                                    }
                                    return true;
                                }
                            </script>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5>IMPORT ABSENSI DARI EXCEL</h5>
        </div>
        <div class="card-body">
            <form action="/importabsen" method="post" enctype="multipart/form-data">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label for="excel_file" class="form-label">Pilih File Excel</label>
                        <input type="file" name="excel_file" id="excel_file" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-upload"></i> IMPORT ABSENSI
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th class="text-center" width="5%">No</th>
                            <th width="20%">Nama Siswa</th>
                            <th width="10%">Kelas</th>
                            <th class="text-center" width="10%">Sakit</th>
                            <th class="text-center" width="10%">Izin</th>
                            <th class="text-center" width="10%">Alpha</th>
                            <th class="text-center" width="15%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; @endphp
                        @forelse($absen as $row)
                            <tr>
                                <td class="text-center">{{ $no++ }}</td>
                                <td style="text-transform:uppercase">
                                    <strong>{{ $row->nama ?? '' }}</strong>
                                    <br>
                                    <small class="text-muted">NIS: {{ $row->nis ?? '' }}</small>
                                </td>
                                <td>
                                    <div>
                                        <strong>{{ $row->namakelas ?? '' }}</strong>
                                        @php
                                            $semesterAbsensi = $row->absensi_semester ?? $row->semester ?? null;
                                            if ($semesterAbsensi) {
                                                $semesterText = strtolower($semesterAbsensi) == 'ganjil' ? 'ganjil' : (strtolower($semesterAbsensi) == 'genap' ? 'genap' : strtolower($semesterAbsensi));
                                            } else {
                                                $semesterText = null;
                                            }
                                        @endphp
                                        @if($semesterText)
                                            <br><small class="text-muted">(semester {{ $semesterText }})</small>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-warning text-dark">{{ $row->sakit ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info">{{ $row->izin ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-danger">{{ $row->alpha ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group" role="group">
                                        <a href="/absen/{{ $row->id_absensi ?? '' }}/edit" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <form action="/absen/{{ $row->id_absensi ?? '' }}" 
                                              method="post" 
                                              class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus data absensi ini?');">
                                            @csrf 
                                            @method("delete")
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Belum Ada Data Absensi Yang Diinput.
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
