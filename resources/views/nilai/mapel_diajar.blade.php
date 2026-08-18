<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Nilai Mapel Yang Dajar</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>INPUT NILAI MAPEL YANG DIAJAR</h1>
            <p class="text-muted">Pilih Mata Pelajaran Yang Diajar (Selain Nilai Kelas Walikelas) Untuk Input Nilai Atau Download Format</p>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">
                <i class="bi bi-pencil-square"></i> INPUT NILAI MANUAL
            </h5>
            <p class="text-muted mb-3">Pilih Mata Pelajaran Untuk Input Nilai Secara Manual:</p>
            <form action="/nilai-mapel-diajar/create" method="get" class="d-flex gap-2">
                <select name="id_mapel" class="form-select" required>
                    <option value="">-- Pilih Mata Pelajaran --</option>
                    @foreach($mapel as $mpl)
                        <option value="{{ $mpl->id_mapel ?? $mpl['id_mapel'] }}">
                            {{ $mpl->namamapel ?? $mpl['namamapel'] }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-arrow-right"></i> INPUT NILAI
                </button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">
                <i class="bi bi-download"></i> DOWNLOAD FORMAT NILAI
            </h5>
            <p class="text-muted mb-3">Pilih Mata Pelajaran @if(isset($kelasList) && count($kelasList) > 0)dan Kelas @endif Untuk Mendownload Format Excel Nilai:</p>
            <div class="row g-2">
                <div class="{{ isset($kelasList) && count($kelasList) > 0 ? 'col-md-4' : 'col-md-8' }}">
                    <label class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                    <select id="mapelSelect" class="form-select" onchange="updateFormatLink()">
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        @foreach($mapel as $mpl)
                            <option value="{{ $mpl->id_mapel ?? $mpl['id_mapel'] }}">
                                {{ $mpl->namamapel ?? $mpl['namamapel'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @if(isset($kelasList) && count($kelasList) > 0)
                <div class="col-md-4">
                    <label class="form-label">Kelas <span class="text-danger">*</span></label>
                    <select id="kelasSelect" class="form-select" onchange="updateFormatLink()">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($kelasList as $kls)
                            <option value="{{ $kls->id_kelas ?? $kls['id_kelas'] }}">
                                {{ $kls->namakelas ?? $kls['namakelas'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                
                @if(isset($mapelKelasMapping))
                <script>
                    // Mapping mata pelajaran -> kelas untuk update dinamis
                    const mapelKelasMapping = @json($mapelKelasMapping);
                </script>
                @endif
                <div class="{{ isset($kelasList) && count($kelasList) > 0 ? 'col-md-4' : 'col-md-4' }}">
                    <label class="form-label">&nbsp;</label>
                    <a href="#" id="formatLink" class="btn btn-warning w-100" onclick="return downloadFormat()">
                        <i class="bi bi-download"></i> DOWNLOAD FORMAT
                    </a>
                </div>
            </div>
            <script>
                function updateKelasDropdown() {
                    const mapelSelect = document.getElementById('mapelSelect');
                    const kelasSelect = document.getElementById('kelasSelect');
                    
                    if (!mapelSelect || !kelasSelect) {
                        return;
                    }
                    
                    const selectedMapel = mapelSelect.value;
                    
                    // Reset dropdown kelas
                    kelasSelect.innerHTML = '<option value="">-- Pilih Kelas --</option>';
                    
                    // Jika mata pelajaran dipilih dan ada mapping
                    if (selectedMapel && typeof mapelKelasMapping !== 'undefined' && mapelKelasMapping[selectedMapel]) {
                        const kelasList = mapelKelasMapping[selectedMapel];
                        kelasList.forEach(function(kelas) {
                            const option = document.createElement('option');
                            option.value = kelas.id_kelas;
                            option.textContent = kelas.namakelas;
                            kelasSelect.appendChild(option);
                        });
                    }
                    
                    // Update link setelah update dropdown
                    updateFormatLink();
                }
                
                function updateFormatLink() {
                    const mapelSelect = document.getElementById('mapelSelect');
                    const kelasSelect = document.getElementById('kelasSelect');
                    const link = document.getElementById('formatLink');
                    
                    if (mapelSelect && mapelSelect.value) {
                        let url = '/formatnilai/' + mapelSelect.value;
                        
                        // Tambahkan parameter kelas jika ada
                        if (kelasSelect && kelasSelect.value) {
                            url += '?kelas=' + encodeURIComponent(kelasSelect.value);
                        }
                        
                        link.href = url;
                        link.classList.remove('disabled');
                    } else {
                        link.href = '#';
                        link.classList.add('disabled');
                    }
                }
                
                function downloadFormat() {
                    const mapelSelect = document.getElementById('mapelSelect');
                    const kelasSelect = document.getElementById('kelasSelect');
                    
                    if (!mapelSelect || !mapelSelect.value) {
                        alert('Silakan pilih mata pelajaran terlebih dahulu');
                        return false;
                    }
                    
                    // Validasi kelas jika ada
                    if (kelasSelect && !kelasSelect.value) {
                        alert('Silakan pilih kelas terlebih dahulu');
                        return false;
                    }
                    
                    // Pastikan URL sudah diupdate sebelum download
                    updateFormatLink();
                    
                    return true;
                }
                
                // Update link dan dropdown kelas saat halaman dimuat
                document.addEventListener('DOMContentLoaded', function() {
                    const mapelSelect = document.getElementById('mapelSelect');
                    if (mapelSelect) {
                        // Tambahkan event listener untuk update dropdown kelas saat mata pelajaran berubah
                        mapelSelect.addEventListener('change', function() {
                            updateKelasDropdown();
                        });
                    }
                    updateFormatLink();
                });
            </script>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <h5 class="card-title mb-3">
                <i class="bi bi-upload"></i> IMPORT NILAI DARI EXCEL
            </h5>
            <p class="text-muted mb-3">Upload File Excel Yang Sudah Diisi Dengan Data Nilai:</p>
            <form action="/import" method="post" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="id_mapel_import" class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                    <select name="id_mapel" id="id_mapel_import" class="form-select" required>
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        @foreach($mapel as $mpl)
                            <option value="{{ $mpl->id_mapel ?? $mpl['id_mapel'] }}">
                                {{ $mpl->namamapel ?? $mpl['namamapel'] }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Pilih Mata Pelajaran Untuk Data Nilai Yang Akan Diimport</small>
                </div>
                <div class="mb-3">
                    <label for="excel_file" class="form-label">File Excel <span class="text-danger">*</span></label>
                    <input type="file" name="excel_file" id="excel_file" class="form-control" accept=".xlsx,.xls" required>
                    <small class="text-muted">Format file: .xlsx atau .xls (Format harus sesuai dengan template download)</small>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-upload"></i> IMPORT NILAI
                </button>
            </form>
        </div>
    </div>
</div>
@include('js')    
</body>
</html>

