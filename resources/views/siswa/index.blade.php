<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>DATA SISWA</h1>
            <p class="text-muted">Kelola Data Siswa</p>
        </div>
        <div>
            <a href="/siswa/create" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> TAMBAH SISWA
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

    @if(Auth::user()->role === 'admin' || ($show_all ?? false))
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form action="/carisiswa" method="get" class="d-flex gap-2 align-items-end">
                    <div class="flex-grow-1">
                        <label class="form-label">Filter Kelas</label>
                        <select name="cari" class="form-select">
                            <option value="">-- Semua Kelas --</option>
                            @foreach($kelas as $kls)
                                <option value="{{ $kls->id_kelas ?? $kls['id_kelas'] }}" 
                                        {{ (request('cari') ?? '') == ($kls->id_kelas ?? $kls['id_kelas']) ? 'selected' : '' }}>
                                    {{ $kls->namakelas ?? $kls['namakelas'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary" name="search">
                            <i class="bi bi-search"></i> Cari
                        </button>
                        @if(request('cari'))
                            <a href="/siswa" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive table-wrapper-scroll">
                <table class="table table-striped table-hover" style="min-width: 1200px;">
                    <thead class="table-header-sticky">
                        <tr>
                            <th class="text-center" width="5%">No</th>
                            <th class="text-center" width="10%">ID Siswa</th>
                            <th class="text-center" width="12%">NIS / NISN</th>
                            <th width="18%">Nama Siswa</th>
                            <th class="text-center" width="12%">Kelas</th>
                            <th class="text-center" width="15%">Program Keahlian</th>
                            <th class="text-center" width="8%">Fase</th>
                            <th class="text-center" width="10%">Semester</th>
                            <th class="text-center" width="12%">Tahun Pelajaran</th>
                            <th width="13%">Konsentrasi Keahlian</th>
                            <th class="text-center" width="13%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; @endphp
                        @if(Auth::user()->role !== 'admin' && !($show_all ?? false))
                            @forelse($walas as $row)
                                @if(Auth::user()->id_kelas == ($row->id_kelas ?? $row['id_kelas']))
                                    <tr>
                                        <td class="text-center">{{ $no++ }}</td>
                                        <td class="text-center">{{ $row->id_siswa ?? $row['id_siswa'] }}</td>
                                        <td class="text-center">
                                            <strong>{{ $row->nis ?? $row['nis'] ?? '-' }}</strong>
                                        </td>
                                        <td class="text-uppercase">
                                            {{ $row->nama ?? $row['nama'] }}
                                            @php
                                                $statusRiwayat = $row->status_riwayat ?? null;
                                                $namaKelas = strtoupper($row->namakelas ?? $row['namakelas'] ?? '');
                                                $isKelas12 = strpos($namaKelas, 'XII') !== false || strpos($namaKelas, '12') !== false;
                                            @endphp
                                            @if($statusRiwayat === 'selesai')
                                                <div><span class="badge bg-success mt-1">Lulus</span></div>
                                            @elseif($isKelas12)
                                                <div><span class="badge bg-warning text-dark mt-1">Kelas 12</span></div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-info">{{ $row->namakelas ?? $row['namakelas'] }}</span>
                                        </td>
                                        <td class="text-center">
                                            @php
                                                // Gunakan program_keahlian dari database jika ada, jika tidak hitung dari namakelas
                                                $programKeahlian = $row->program_keahlian ?? $row['program_keahlian'] ?? null;
                                                if(!$programKeahlian || $programKeahlian == ''){
                                                    $namakelas = strtoupper($row->namakelas ?? $row['namakelas'] ?? '');
                                                    $programKeahlian = '-';
                                                    if(strpos($namakelas, 'PPLG') !== false){
                                                        $programKeahlian = 'PPLG';
                                                    }else if(strpos($namakelas, 'TJKT') !== false){
                                                        $programKeahlian = 'TJKT';
                                                    }else if(strpos($namakelas, 'DKV') !== false){
                                                        $programKeahlian = 'Desain Komunikasi Visual';
                                                    }else if(strpos($namakelas, 'AKL') !== false){
                                                        $programKeahlian = 'Akuntansi Keuangan dan Lembaga';
                                                    }else if(strpos($namakelas, 'SENI') !== false){
                                                        $programKeahlian = 'SENI PERTUNJUKAN';
                                                    }
                                                }
                                            @endphp
                                            <span class="badge bg-primary">{{ $programKeahlian }}</span>
                                        </td>
                                        <td class="text-center">{{ $row->fase ?? $row['fase'] ?? '-' }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $row->semester ?? $row['semester'] ?? '-' }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-warning text-dark">{{ $row->tahun_pelajaran ?? $row['tahun_pelajaran'] ?? '-' }}</span>
                                        </td>
                                        <td>{{ $row->keahlian ?? $row['keahlian'] ?? '-' }}</td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <a href="/siswa/{{ $row->id_siswa ?? $row['id_siswa'] }}/edit" 
                                                   class="btn btn-sm btn-outline-primary" 
                                                   title="Edit">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a>
                                                <a href="{{ route('admin.riwayat.kelas.semester', $row->id_siswa ?? $row['id_siswa']) }}" 
                                                   class="btn btn-sm btn-outline-info" 
                                                   title="Riwayat Kelas Semester">
                                                    <i class="bi bi-clock-history"></i> Riwayat
                                                </a>
                                                @if($isKelas12 && $statusRiwayat !== 'selesai')
                                                    <form action="{{ route('admin.siswa.lulus', $row->id_siswa ?? $row['id_siswa']) }}" method="post" class="d-inline" onsubmit="return confirm('Tandai siswa ini lulus?');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Luluskan">
                                                            <i class="bi bi-mortarboard"></i> Luluskan
                                                        </button>
                                                    </form>
                                                @endif
                                                <form action="/siswa/{{ $row->id_siswa ?? $row['id_siswa'] }}" 
                                                      method="post" 
                                                      class="d-inline"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus data siswa ini?');">
                                                    @csrf 
                                                    @method("delete")
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                        <i class="bi bi-trash"></i> HAPUS
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-4">
                                        Belum Ada Data Siswa Di Kelas Anda.
                                    </td>
                                </tr>
                            @endforelse
                        @else
                            @if(($show_all ?? false) || (isset($_GET['search']) && request('cari')))
                                @forelse($siswa as $row)
                                    <tr>
                                        <td class="text-center">{{ $no++ }}</td>
                                        <td class="text-center">{{ $row->id_siswa ?? $row['id_siswa'] }}</td>
                                        <td class="text-center">
                                            <strong>{{ $row->nis ?? $row['nis'] ?? '-' }}</strong>
                                        </td>
                                        <td class="text-uppercase">
                                            {{ $row->nama ?? $row['nama'] }}
                                            @php
                                                $statusRiwayat = $row->status_riwayat ?? null;
                                                $namaKelas = strtoupper($row->namakelas ?? $row['namakelas'] ?? '');
                                                $isKelas12 = strpos($namaKelas, 'XII') !== false || strpos($namaKelas, '12') !== false;
                                            @endphp
                                            @if($statusRiwayat === 'selesai')
                                                <div><span class="badge bg-success mt-1">Lulus</span></div>
                                            @elseif($isKelas12)
                                                <div><span class="badge bg-warning text-dark mt-1">Kelas 12</span></div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-info">{{ $row->namakelas ?? $row['namakelas'] }}</span>
                                        </td>
                                        <td class="text-center">
                                            @php
                                                // Gunakan program_keahlian dari database jika ada, jika tidak hitung dari namakelas
                                                $programKeahlian = $row->program_keahlian ?? $row['program_keahlian'] ?? null;
                                                if(!$programKeahlian || $programKeahlian == ''){
                                                    $namakelas = strtoupper($row->namakelas ?? $row['namakelas'] ?? '');
                                                    $programKeahlian = '-';
                                                    if(strpos($namakelas, 'PPLG') !== false){
                                                        $programKeahlian = 'PPLG';
                                                    }else if(strpos($namakelas, 'TJKT') !== false){
                                                        $programKeahlian = 'TJKT';
                                                    }else if(strpos($namakelas, 'DKV') !== false){
                                                        $programKeahlian = 'Desain Komunikasi Visual';
                                                    }else if(strpos($namakelas, 'AKL') !== false){
                                                        $programKeahlian = 'Akuntansi Keuangan dan Lembaga';
                                                    }else if(strpos($namakelas, 'SENI') !== false){
                                                        $programKeahlian = 'SENI PERTUNJUKAN';
                                                    }
                                                }
                                            @endphp
                                            <span class="badge bg-primary">{{ $programKeahlian }}</span>
                                        </td>
                                        <td class="text-center">{{ $row->fase ?? $row['fase'] ?? '-' }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $row->semester ?? $row['semester'] ?? '-' }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-warning text-dark">{{ $row->tahun_pelajaran ?? $row['tahun_pelajaran'] ?? '-' }}</span>
                                        </td>
                                        <td>{{ $row->keahlian ?? $row['keahlian'] ?? '-' }}</td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <a href="/siswa/{{ $row->id_siswa ?? $row['id_siswa'] }}/edit" 
                                                   class="btn btn-sm btn-outline-primary" 
                                                   title="Edit">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a>
                                                <a href="{{ route('admin.riwayat.kelas.semester', $row->id_siswa ?? $row['id_siswa']) }}" 
                                                   class="btn btn-sm btn-outline-info" 
                                                   title="Riwayat Kelas Semester">
                                                    <i class="bi bi-clock-history"></i> Riwayat
                                                </a>
                                                @if($isKelas12 && $statusRiwayat !== 'selesai')
                                                    <form action="{{ route('admin.siswa.lulus', $row->id_siswa ?? $row['id_siswa']) }}" method="post" class="d-inline" onsubmit="return confirm('Tandai siswa ini lulus?');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Luluskan">
                                                            <i class="bi bi-mortarboard"></i> Luluskan
                                                        </button>
                                                    </form>
                                                @endif
                                                <form action="/siswa/{{ $row->id_siswa ?? $row['id_siswa'] }}" 
                                                      method="post" 
                                                      class="d-inline"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus data siswa ini?');">
                                                    @csrf 
                                                    @method("delete")
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                        <i class="bi bi-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center text-muted py-4">
                                            Tidak ada data siswa untuk kelas yang dipilih.
                                        </td>
                                    </tr>
                                @endforelse
                            @else
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-4">
                                        Silakan pilih kelas untuk melihat data siswa atau gunakan filter di atas.
                                    </td>
                                </tr>
                            @endif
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
