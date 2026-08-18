<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Nilai Manual</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>Input Nilai Manual</h1>
            <p class="text-muted">
                Masukkan Nilai Untuk Mata Pelajaran: <strong>{{ $mapel->namamapel ?? $mapel['namamapel'] }}</strong>
                @php
                    $isGuruNonWalikelas = Auth::user()->role === 'guru' && (!Auth::user()->id_kelas || Auth::user()->id_kelas == 0);
                    $isWalikelasMapelDiajar = Auth::user()->role === 'guru' && Auth::user()->id_kelas && Auth::user()->id_kelas > 0 && request()->is('nilai-mapel-diajar*');
                @endphp
                @if($isGuruNonWalikelas || $isWalikelasMapelDiajar)
                    <br>
                    <small class="text-info">
                        <i class="bi bi-info-circle"></i> Menampilkan Siswa Dari Kelas Yang Diajar Untuk Mata Pelajaran Ini.
                    </small>
                @endif
            </p>
        </div>
        <div>
            <a href="/nilai" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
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

    <div class="card shadow-sm">
        <div class="card-body">
            @php
                $isGuruNonWalikelas = Auth::user()->role === 'guru' && (!Auth::user()->id_kelas || Auth::user()->id_kelas == 0);
                $isWalikelasMapelDiajar = Auth::user()->role === 'guru' && Auth::user()->id_kelas && Auth::user()->id_kelas > 0 && request()->is('nilai-mapel-diajar*');
                $showFilterKelas = ($isGuruNonWalikelas || $isWalikelasMapelDiajar) && isset($kelasList) && count($kelasList) > 0;
                $formAction = $isWalikelasMapelDiajar ? '/nilai-mapel-diajar/create' : '/nilai/create';
                $resetUrl = $isWalikelasMapelDiajar ? '/nilai-mapel-diajar/create?id_mapel=' : '/nilai/create?id_mapel=';
            @endphp
            @if($showFilterKelas)
            <div class="mb-4">
                <form action="{{ $formAction }}" method="get" class="d-flex gap-2 align-items-end">
                    <input type="hidden" name="id_mapel" value="{{ $mapel->id_mapel ?? $mapel['id_mapel'] }}">
                    <div class="flex-grow-1">
                        <label for="filterKelas" class="form-label">Filter Kelas</label>
                        <select name="id_kelas" id="filterKelas" class="form-select" onchange="this.form.submit()">
                            <option value="all" {{ (!isset($selectedKelas) || $selectedKelas == 'all' || $selectedKelas == '') ? 'selected' : '' }}>Semua Kelas</option>
                            @foreach($kelasList as $kls)
                                <option value="{{ $kls->id_kelas ?? $kls['id_kelas'] }}" {{ (isset($selectedKelas) && $selectedKelas == ($kls->id_kelas ?? $kls['id_kelas'])) ? 'selected' : '' }}>
                                    {{ $kls->namakelas ?? $kls['namakelas'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='{{ $resetUrl }}{{ $mapel->id_mapel ?? $mapel['id_mapel'] }}'">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
            @endif

            <form action="/nilai/store" method="post">
                @csrf
                <input type="hidden" name="id_mapel" value="{{ $mapel->id_mapel ?? $mapel['id_mapel'] }}">
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th class="text-center" width="10%">NIS / NISN</th>
                                <th width="25%">Nama Siswa</th>
                                <th width="15%">Kelas</th>
                                <th class="text-center" width="15%">Nilai Akhir <span class="text-danger">*</span></th>
                                <th width="17%">CKM Minimum</th>
                                <th width="18%">CKM Maximum</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($mapelnilai as $index => $row)
                                <tr>
                                    <td class="text-center">
                                        <strong>{{ $row->nis ?? $row['nis'] }}</strong>
                                    </td>
                                    <td class="text-uppercase">
                                        {{ $row->nama ?? $row['nama'] }}
                                    </td>
                                    <td>
                                        {{ $row->namakelas ?? $row['namakelas'] }}
                                    </td>
                                    <td>
                                        <input type="number" 
                                               name="nilai_akhir[]" 
                                               class="form-control" 
                                               min="0" 
                                               max="100"
                                               placeholder="0-100">
                                    </td>
                                    <td>
                                        <input type="text" 
                                               name="ckmin[]" 
                                               class="form-control" 
                                               placeholder="CKM Minimum">
                                    </td>
                                    <td>
                                        <input type="text" 
                                               name="ckmax[]" 
                                               class="form-control" 
                                               placeholder="CKM Maximum">
                                    </td>
                                    <input type="hidden" name="nis[]" value="{{ $row->id_siswa ?? $row['id_siswa'] }}">
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Tidak Ada Data Siswa Yang Ditemukan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(count($mapelnilai) > 0)
                    <div class="mt-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Simpan Nilai
                        </button>
                        <a href="/nilai" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Batal
                        </a>
                    </div>
                    <small class="text-muted d-block mt-2">
                        <span class="text-danger">*</span> Nilai Akhir Wajib Diisi (0-100). CKM Minimum dan Maximum Bersifat Opsional.
                    </small>
                @endif
            </form>
        </div>
    </div>
</div>
@include('js')    
</body>
</html>