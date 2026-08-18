<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ekstrakurikuler</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>DATA EKSTRAKURIKULER</h1>
            <p class="text-muted">Kelola Data Ekstrakurikuler Siswa</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/formatekskul" class="btn btn-warning">
                <i class="bi bi-download"></i> DOWNLOAD FORMAT EKSTRAKURIKULER
            </a>
            @if(Auth::user()->role === 'admin')
                <form action="{{ route('ekskul.delete-all') }}" method="post" class="d-inline" 
                      onsubmit="return confirm('PERINGATAN: Apakah Anda yakin ingin menghapus SEMUA data ekstrakurikuler? Tindakan ini TIDAK DAPAT DIBATALKAN!');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Hapus Semua Data Ekstrakurikuler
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
                <form action="/ekskul" method="get" class="row g-3 align-items-end">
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
                            <i class="bi bi-search"></i> FILTER
                        </button>
                    </div>
                    
                </form>
                
                @if(($selectedKelas ?? 'all') != 'all' || (($selectedSemester ?? 'all') != 'all'))
                    <div class="mt-3">
                        <a href="/ekskul" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> RESET FILTER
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
                            <form id="deleteEkskulByFilterForm" action="{{ route('ekskul.delete-by-filter') }}" method="POST" class="d-inline" onsubmit="return confirmDeleteEkskulByFilter(event, '{{ addslashes($filterDisplay) }}');">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="kelas" value="{{ $selectedKelas ?? 'all' }}">
                                <input type="hidden" name="semester" value="{{ $selectedSemester ?? 'all' }}">
                                <button type="submit" class="btn btn-danger">
                                    <i class="bi bi-trash"></i> Hapus Ekstrakurikuler 
                                </button>
                            </form>
                            <script>
                                function confirmDeleteEkskulByFilter(event, filterDisplay) {
                                    if (!confirm('PERINGATAN: Apakah Anda yakin ingin menghapus data ekstrakurikuler sesuai filter yang dipilih?\n\n' + filterDisplay + '\n\nTindakan ini TIDAK DAPAT DIBATALKAN!')) {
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
            <h5>IMPORT EKSTRAKURIKULER DARI EXCEL</h5>
        </div>
        <div class="card-body">
            <form action="/importekskul" method="post" enctype="multipart/form-data">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label for="excel_file" class="form-label">Pilih File Excel</label>
                        <input type="file" name="excel_file" id="excel_file" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-upload"></i> IMPORT EKSTRAKURIKULER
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
                            <th width="15%">Nama Siswa</th>
                            <th width="10%">Kelas</th>
                            <th class="text-center" width="12%">Ekstrakurikuler 1</th>
                            <th class="text-center" width="8%">Keterangan</th>
                            <th class="text-center" width="12%">Ekstrakurikuler 2</th>
                            <th class="text-center" width="8%">Keterangan</th>
                            <th class="text-center" width="12%">Ekstrakurikuler 3</th>
                            <th class="text-center" width="8%">Keterangan</th>
                            <th class="text-center" width="10%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; @endphp
                        @forelse($ekskul as $row)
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
                                            $semesterEkskul = $row->ekskul_semester ?? $row->semester ?? null;
                                            if ($semesterEkskul) {
                                                $semesterText = strtolower($semesterEkskul) == 'ganjil' ? 'ganjil' : (strtolower($semesterEkskul) == 'genap' ? 'genap' : strtolower($semesterEkskul));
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
                                    <small>{{ $row->namaekskul ?? '-' }}</small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info">{{ $row->ket ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <small>{{ $row->namaekskul2 ?? '-' }}</small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info">{{ $row->ket2 ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <small>{{ $row->namaekskul3 ?? '-' }}</small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info">{{ $row->ket3 ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group" role="group">
                                        <a href="/ekskul/{{ $row->id_ekskul ?? '' }}/edit" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <form action="/ekskul/{{ $row->id_ekskul ?? '' }}" 
                                              method="post" 
                                              class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ekstrakurikuler ini?');">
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
                                <td colspan="10" class="text-center text-muted py-4">
                                    Belum Ada Data Ekstrakurikuler Yang Diinput.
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
