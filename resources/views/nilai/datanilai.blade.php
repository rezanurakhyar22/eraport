<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Nilai</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>DATA NILAI</h1>
            <p class="text-muted">Lihat Dan Kelola Data Nilai Yang Telah Diinput</p>
        </div>
        @if(Auth::user()->role !== 'siswa')
            <div class="d-flex flex-wrap gap-2">
                <a href="/nilai/create" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> INPUT NILAI MANUAL
                </a>
                <a href="/nilai" class="btn btn-outline-secondary">
                    <i class="bi bi-upload"></i> IMPORT NILAI
                </a>
                @if(Auth::user()->role === 'admin')
                    <form action="{{ route('nilai.delete-all') }}" method="post" class="d-inline" 
                          onsubmit="return confirm('PERINGATAN: Apakah Anda yakin ingin menghapus SEMUA data nilai? Tindakan ini TIDAK DAPAT DIBATALKAN!');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Hapus Semua Data Nilai
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form action="/datanilai" method="get" class="row g-3 align-items-end">
                @php
                    $showKelasFilter = false;
                    $showSemesterFilter = false;
                    $colKelas = 'col-md-4';
                    $colSemester = 'col-md-3';
                    $colMapel = 'col-md-8';
                    $colButton = 'col-md-4';
                    
                    if (Auth::user()->role === 'admin' && isset($kelasList) && count($kelasList) > 0) {
                        $showKelasFilter = true;
                        $showSemesterFilter = true;
                        $colKelas = 'col-md-3';
                        $colSemester = 'col-md-3';
                        $colMapel = 'col-md-4';
                        $colButton = 'col-md-2';
                    } elseif (Auth::user()->role === 'guru' && (!Auth::user()->id_kelas || Auth::user()->id_kelas == 0) && isset($kelasList) && count($kelasList) > 0) {
                        $showKelasFilter = true;
                        $colKelas = 'col-md-4';
                        $colMapel = 'col-md-4';
                        $colButton = 'col-md-4';
                    } elseif (Auth::user()->role === 'guru' && Auth::user()->id_kelas && Auth::user()->id_kelas > 0) {
                        // Walikelas: tampilkan filter semester
                        $showSemesterFilter = true;
                        $colSemester = 'col-md-3';
                        $colMapel = 'col-md-6';
                        $colButton = 'col-md-3';
                    }
                @endphp
                
                @if($showKelasFilter)
                    <div class="{{ $colKelas }}">
                        <label class="form-label">Filter Kelas</label>
                        <select name="kelas" id="kelasSelect" class="form-select" onchange="updateMapelDropdown()">
                            <option value="all" {{ ($selectedKelas ?? 'all') == 'all' ? 'selected' : '' }}>-- Semua Kelas --</option>
                            @foreach($kelasList as $kls)
                                <option value="{{ $kls->id_kelas ?? $kls['id_kelas'] }}" {{ ($selectedKelas ?? '') == ($kls->id_kelas ?? $kls['id_kelas']) ? 'selected' : '' }}>
                                    {{ $kls->namakelas ?? $kls['namakelas'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                
                @if($showSemesterFilter)
                    <div class="{{ $colSemester }}">
                        <label class="form-label">Filter Semester</label>
                        <select name="semester" id="semesterSelect" class="form-select">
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
                
                <div class="{{ $colMapel }}">
                    <label class="form-label">Filter Mata Pelajaran</label>
                    <select name="cari" id="mapelSelect" class="form-select" onchange="updateKelasDropdown()">
                        <option value="">-- Semua Mata Pelajaran --</option>
                        @foreach($mapel as $mpl)
                            <option value="{{ $mpl->id_mapel ?? '' }}" 
                                    {{ ($selectedMapel ?? '') == ($mpl->id_mapel ?? '') ? 'selected' : '' }}>
                                {{ $mpl->namamapel ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="{{ $colButton }}">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> FILTER
                    </button>
                </div>
            </form>
            
            @if(($selectedMapel ?? '') || (($selectedKelas ?? 'all') != 'all') || (($selectedSemester ?? 'all') != 'all'))
                <div class="mt-3">
                    <a href="/datanilai" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Reset Filter
                    </a>
                    @if(Auth::user()->role === 'admin')
                        @php
                            $filterText = [];
                            if (!empty($selectedMapel) && isset($mapel)) {
                                $mapelSelected = is_object($mapel) && method_exists($mapel, 'where') 
                                    ? $mapel->where('id_mapel', $selectedMapel)->first() 
                                    : collect($mapel)->where('id_mapel', $selectedMapel)->first();
                                if ($mapelSelected) {
                                    $filterText[] = 'Mata Pelajaran: ' . ($mapelSelected->namamapel ?? '');
                                }
                            }
                            if ($selectedKelas && $selectedKelas != 'all' && isset($kelasList)) {
                                $kelasSelected = null;
                                if (is_array($kelasList)) {
                                    $kelasSelected = collect($kelasList)->where('id_kelas', $selectedKelas)->first();
                                } elseif (is_object($kelasList) && method_exists($kelasList, 'where')) {
                                    $kelasSelected = $kelasList->where('id_kelas', $selectedKelas)->first();
                                }
                                if ($kelasSelected) {
                                    $filterText[] = 'Kelas: ' . ($kelasSelected->namakelas ?? $kelasSelected['namakelas'] ?? '');
                                }
                            }
                            if ($selectedSemester && $selectedSemester != 'all') {
                                $filterText[] = 'Semester: ' . $selectedSemester;
                            }
                            $filterDisplay = !empty($filterText) ? implode(', ', $filterText) : 'Filter yang dipilih';
                        @endphp
                        <form id="deleteByFilterForm" action="{{ route('nilai.delete-by-filter') }}" method="POST" class="d-inline" onsubmit="return confirmDeleteByFilter(event, '{{ addslashes($filterDisplay) }}');">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="cari" value="{{ $selectedMapel ?? '' }}">
                            <input type="hidden" name="kelas" value="{{ $selectedKelas ?? 'all' }}">
                            <input type="hidden" name="semester" value="{{ $selectedSemester ?? 'all' }}">
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-trash"></i> Hapus Nilai Yang Dipilih
                            </button>
                        </form>
                        <script>
                            function confirmDeleteByFilter(event, filterDisplay) {
                                if (!confirm('PERINGATAN: Apakah Anda yakin ingin menghapus data nilai sesuai filter yang dipilih?\n\n' + filterDisplay + '\n\nTindakan ini TIDAK DAPAT DIBATALKAN!')) {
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
    
    @if(Auth::user()->role === 'guru' && (!Auth::user()->id_kelas || Auth::user()->id_kelas == 0))
        <script>
            // Mapping mata pelajaran -> kelas untuk update dinamis
            const mapelKelasMapping = @json($mapelKelasMapping ?? []);
            // Mapping kelas -> mata pelajaran untuk update dinamis
            // Pastikan key adalah string untuk konsistensi dengan value dari select
            const kelasMapelMappingRaw = @json($kelasMapelMapping ?? []);
            const kelasMapelMapping = {};
            // Konversi key menjadi string untuk konsistensi
            if (kelasMapelMappingRaw && typeof kelasMapelMappingRaw === 'object') {
                for (const key in kelasMapelMappingRaw) {
                    if (kelasMapelMappingRaw.hasOwnProperty(key)) {
                        kelasMapelMapping[key.toString()] = kelasMapelMappingRaw[key];
                    }
                }
            }
            
            function updateKelasDropdown() {
                const mapelSelect = document.getElementById('mapelSelect');
                const kelasSelect = document.getElementById('kelasSelect');
                
                if (!mapelSelect || !kelasSelect) {
                    return;
                }
                
                const selectedMapel = mapelSelect.value;
                
                // Simpan nilai yang dipilih sebelumnya
                const previousValue = kelasSelect.value;
                
                // Reset dropdown kelas
                kelasSelect.innerHTML = '<option value="all">-- Semua Kelas --</option>';
                
                // Jika mata pelajaran dipilih dan ada mapping
                if (selectedMapel && typeof mapelKelasMapping !== 'undefined' && mapelKelasMapping[selectedMapel]) {
                    const kelasList = mapelKelasMapping[selectedMapel];
                    kelasList.forEach(function(kelas) {
                        const option = document.createElement('option');
                        option.value = kelas.id_kelas;
                        option.textContent = kelas.namakelas;
                        // Restore nilai sebelumnya jika masih valid
                        if (previousValue == kelas.id_kelas) {
                            option.selected = true;
                        }
                        kelasSelect.appendChild(option);
                    });
                } else if (!selectedMapel) {
                    // Jika tidak ada mata pelajaran yang dipilih, tampilkan semua kelas
                    @if(isset($kelasList) && count($kelasList) > 0)
                        @foreach($kelasList as $kls)
                            const option = document.createElement('option');
                            option.value = {{ $kls->id_kelas ?? $kls['id_kelas'] }};
                            option.textContent = '{{ $kls->namakelas ?? $kls['namakelas'] }}';
                            if (previousValue == {{ $kls->id_kelas ?? $kls['id_kelas'] }}) {
                                option.selected = true;
                            }
                            kelasSelect.appendChild(option);
                        @endforeach
                    @endif
                }
            }
            
            function updateMapelDropdown() {
                const kelasSelect = document.getElementById('kelasSelect');
                const mapelSelect = document.getElementById('mapelSelect');
                
                if (!kelasSelect || !mapelSelect) {
                    return;
                }
                
                const selectedKelas = kelasSelect.value;
                
                // Simpan nilai yang dipilih sebelumnya
                const previousValue = mapelSelect.value;
                
                // Reset dropdown mata pelajaran
                mapelSelect.innerHTML = '<option value="">-- Semua Mata Pelajaran --</option>';
                
                // Jika kelas dipilih dan ada mapping
                if (selectedKelas && selectedKelas !== 'all') {
                    // Pastikan menggunakan string key
                    const kelasKey = selectedKelas.toString();
                    
                    if (typeof kelasMapelMapping !== 'undefined' && kelasMapelMapping[kelasKey] && kelasMapelMapping[kelasKey].length > 0) {
                        const mapelList = kelasMapelMapping[kelasKey];
                        mapelList.forEach(function(mapel) {
                            const option = document.createElement('option');
                            option.value = mapel.id_mapel;
                            option.textContent = mapel.namamapel;
                            // Restore nilai sebelumnya jika masih valid
                            if (previousValue && previousValue == mapel.id_mapel) {
                                option.selected = true;
                            }
                            mapelSelect.appendChild(option);
                        });
                    } else {
                        // Jika tidak ada mapping untuk kelas ini, tampilkan semua mata pelajaran
                        @if(isset($mapel) && $mapel->count() > 0)
                            @foreach($mapel as $mpl)
                                const option = document.createElement('option');
                                option.value = {{ $mpl->id_mapel ?? '' }};
                                option.textContent = '{{ $mpl->namamapel ?? '' }}';
                                if (previousValue && previousValue == {{ $mpl->id_mapel ?? '' }}) {
                                    option.selected = true;
                                }
                                mapelSelect.appendChild(option);
                            @endforeach
                        @endif
                    }
                } else {
                    // Jika tidak ada kelas yang dipilih atau "Semua Kelas", tampilkan semua mata pelajaran
                    @if(isset($mapel) && $mapel->count() > 0)
                        @foreach($mapel as $mpl)
                            const option = document.createElement('option');
                            option.value = {{ $mpl->id_mapel ?? '' }};
                            option.textContent = '{{ $mpl->namamapel ?? '' }}';
                            if (previousValue && previousValue == {{ $mpl->id_mapel ?? '' }}) {
                                option.selected = true;
                            }
                            mapelSelect.appendChild(option);
                        @endforeach
                    @endif
                }
            }
            
            // Update dropdown saat halaman dimuat
            document.addEventListener('DOMContentLoaded', function() {
                // Pastikan event handler terpasang
                const kelasSelect = document.getElementById('kelasSelect');
                if (kelasSelect) {
                    kelasSelect.addEventListener('change', function() {
                        updateMapelDropdown();
                    });
                }
                
                // Update dropdown saat halaman dimuat
                updateKelasDropdown();
                updateMapelDropdown();
            });
        </script>
    @endif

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

    @if(($selectedMapel ?? '') && Auth::user()->role !== 'siswa')
        <div class="mb-3">
            <a href="/formatnilai/{{ $selectedMapel }}" class="btn btn-warning">
                <i class="bi bi-download"></i> DOWNLOAD FORMAT NILAI
            </a>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th class="text-center" width="5%">No</th>
                            <th width="20%">Nama Siswa</th>
                            <th width="15%">Kelas</th>
                            <th width="20%">Mata Pelajaran</th>
                            <th class="text-center" width="10%">Nilai Akhir</th>
                            <th width="15%">CKM Minimum</th>
                            <th width="15%">CKM Maximum</th>
                            <th class="text-center" width="10%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php 
                            $no = 1;
                            $hasData = false;
                        @endphp
                        @foreach($mapelnilai as $row)
                            @php $hasData = true; @endphp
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
                                            $semesterNilai = $row->nilai_semester ?? $row->semester ?? null;
                                            if ($semesterNilai) {
                                                $semesterText = strtolower($semesterNilai) == 'ganjil' ? 'ganjil' : (strtolower($semesterNilai) == 'genap' ? 'genap' : strtolower($semesterNilai));
                                            } else {
                                                $semesterText = null;
                                            }
                                        @endphp
                                        @if($semesterText)
                                            <br><small class="text-muted">(semester {{ $semesterText }})</small>
                                        @endif
                                    </div>
                                    @if(Auth::user()->role === 'admin' && isset($row->nilai_kelas) && $row->nilai_kelas && $row->nilai_kelas != $row->kelas)
                                        <br><small class="text-muted">(Kelas: {{ $row->nilai_kelas }})</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        {{ $row->namamapel ?? '' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary" style="font-size: 1rem;">
                                        {{ $row->nilai_akhir ?? '-' }}
                                    </span>
                                </td>
                                <td>
                                    <small>{{ $row->ckmin ?? '-' }}</small>
                                </td>
                                <td>
                                    <small>{{ $row->ckmax ?? '-' }}</small>
                                </td>
                                <td class="text-center">
                                    @if(Auth::user()->role !== 'siswa')
                                        <div class="btn-group" role="group">
                                            @php
                                                $idNilai = $row->id_nilai ?? null;
                                            @endphp
                                            @if($idNilai)
                                                <a href="/nilai/{{ $idNilai }}/edit" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form action="/nilai/{{ $idNilai }}" 
                                                      method="post" 
                                                      class="d-inline"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus nilai ini?');">
                                                    @csrf 
                                                    @method("delete")
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted small">ID Tidak Tersedia</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        @if(!$hasData)
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    @if($selectedMapel ?? '')
                                        Tidak Ada Data Nilai Untuk Mata Pelajaran Yang Dipilih.
                                    @else
                                        Belum Ada Data Nilai Yang Diinput. Silakan Input Nilai Terlebih Dahulu.
                                    @endif
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@include('js')    
</body>
</html>