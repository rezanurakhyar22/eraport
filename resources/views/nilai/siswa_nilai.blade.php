<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Nilai Saya</title>
    @include('csss')
</head>
<body>
@include('navbar')
<div class="app-page-container">
    <div class="page-heading">
        <div>
            <h1>DATA NILAI SAYA</h1>
            <p class="text-muted">Lihat Nilai Untuk Semua Mata Pelajaran</p>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form action="/siswa/nilai" method="get" class="d-flex gap-2 align-items-end">
                <div class="flex-grow-1">
                    <label class="form-label">Filter Kelas</label>
                    <select name="kelas" class="form-select">
                        <option value="">-- Semua Kelas --</option>
                        @php
                            // Ambil semua kelas unik dari semua kelas yang pernah diikuti siswa
                            $kelasUnik = collect();
                            // Dari riwayat kelas/semester
                            foreach($riwayatKelasSemester ?? [] as $riwayat) {
                                $riwayat = is_object($riwayat) ? $riwayat : (object)$riwayat;
                                if (isset($riwayat->kelas) && !$kelasUnik->contains($riwayat->kelas)) {
                                    $kelasUnik->push($riwayat->kelas);
                                }
                            }
                            // Dari semua kelas siswa (termasuk yang mungkin tidak ada di riwayat)
                            foreach($semuaKelasSiswa ?? [] as $kelasId) {
                                if ($kelasId && !$kelasUnik->contains($kelasId)) {
                                    $kelasUnik->push($kelasId);
                                }
                            }
                            // Sort kelas
                            $kelasUnik = $kelasUnik->sort()->values();
                        @endphp
                        @foreach($kelasUnik as $kelasId)
                            @php
                                $kelasData = null;
                                if (isset($kelasList) && is_object($kelasList) && method_exists($kelasList, 'get')) {
                                    $kelasData = $kelasList->get($kelasId);
                                }
                                $namaKelas = $kelasData ? $kelasData->namakelas : 'Kelas ' . $kelasId;
                            @endphp
                            <option value="{{ $kelasId }}" {{ ($kelasFilter ?? '') == $kelasId ? 'selected' : '' }}>
                                {{ $namaKelas }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-grow-1">
                    <label class="form-label">Filter Semester</label>
                    <select name="semester" class="form-select">
                        <option value="">-- Semua Semester --</option>
                        <option value="Ganjil" {{ ($semesterFilter ?? '') == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                        <option value="Genap" {{ ($semesterFilter ?? '') == 'Genap' ? 'selected' : '' }}>Genap</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    <a href="/siswa/nilai" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-clockwise"></i> Reset
                    </a>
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
                            <th width="25%">Mata Pelajaran</th>
                            <th class="text-center" width="15%">Kelas</th>
                            <th class="text-center" width="12%">Semester</th>
                            <th class="text-center" width="12%">Nilai Akhir</th>
                            <th class="text-center" width="15%">CKM Min</th>
                            <th class="text-center" width="16%">CKM Max</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $no = 1; @endphp
                        @forelse($mapelnilai ?? [] as $row)
                            @php
                                // Pastikan $row adalah object
                                $row = is_object($row) ? $row : (object)$row;
                                $kelasId = $row->kelas ?? null;
                                $kelasData = null;
                                if ($kelasId && isset($kelasList) && is_object($kelasList) && method_exists($kelasList, 'get')) {
                                    $kelasData = $kelasList->get($kelasId);
                                }
                                $namaKelas = $kelasData ? $kelasData->namakelas : ($kelasId ? 'Kelas ' . $kelasId : '-');
                            @endphp
                            <tr>
                                <td class="text-center">{{ $no++ }}</td>
                                <td>{{ $row->namamapel ?? '-' }}</td>
                                <td class="text-center">
                                    @if($namaKelas != '-')
                                        <span class="badge bg-info">{{ $namaKelas }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary">{{ $row->semester ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    @if(isset($row->nilai_akhir) && $row->nilai_akhir !== null)
                                        <span class="badge bg-primary">{{ $row->nilai_akhir }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $row->ckmin ?? '-' }}</td>
                                <td class="text-center">{{ $row->ckmax ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Belum Ada Data Nilai Yang Tersedia.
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

