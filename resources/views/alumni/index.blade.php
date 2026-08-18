<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Alumni</title>
    @include('csss')
    <style>
        .alumni-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }

        .alumni-title h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
            color: #1f2a37;
        }

        .alumni-title p {
            margin: 6px 0 0;
            color: #6b7280;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .stat-label {
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 30px;
            font-weight: 800;
            color: #111827;
            line-height: 1;
        }

        .stat-subtitle {
            margin-top: 8px;
            font-size: 13px;
            color: #6b7280;
        }

        .filter-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 24px;
        }

        .table-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            overflow: hidden;
        }

        .table-header {
            padding: 18px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .table-header h2 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            color: #1f2a37;
        }

        .table-responsive {
            margin: 0;
        }

        .badge-alumni {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .action-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        @media (max-width: 768px) {
            .alumni-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .table-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
@include('navbar')

<div class="app-page-container">
    <div class="alumni-header">
        <div class="alumni-title">
            <h1>DATA ALUMNI</h1>
            <p>Daftar siswa yang sudah lulus berdasarkan riwayat terakhir berstatus selesai.</p>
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

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Alumni</div>
            <div class="stat-value">{{ number_format($totalAlumni) }}</div>
            <div class="stat-subtitle">Siswa dengan status riwayat terakhir selesai</div>
        </div>
    </div>

    <div class="filter-card">
        <form method="GET" action="{{ url('/alumni') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label">Cari Alumni</label>
                <input
                    type="text"
                    id="q"
                    name="q"
                    class="form-control"
                    value="{{ $search }}"
                    placeholder="Cari berdasarkan nama, NIS, atau kelas terakhir"
                >
            </div>
            <div class="col-md-3">
                <label for="tahun_kelulusan" class="form-label">Tahun Kelulusan</label>
                <select id="tahun_kelulusan" name="tahun_kelulusan" class="form-select">
                    <option value="">Semua Tahun</option>
                    @foreach($alumniYears as $year)
                        <option value="{{ $year }}" {{ (string) $selectedYear === (string) $year ? 'selected' : '' }}>
                            {{ $year }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <div class="flex-grow-1">
                    <label for="program_keahlian" class="form-label">Jurusan</label>
                    <select id="program_keahlian" name="program_keahlian" class="form-select">
                        <option value="">Semua Jurusan</option>
                        @foreach($alumniPrograms as $program)
                            <option value="{{ $program }}" {{ (string) $selectedProgram === (string) $program ? 'selected' : '' }}>
                                {{ $program }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-search"></i> Cari
                </button>
                @if($search !== '' || $selectedYear !== '' || $selectedProgram !== '')
                    <a href="{{ url('/alumni') }}" class="btn btn-outline-secondary">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-card">
        <div class="table-header">
            <div>
                <h2>Daftar Alumni</h2>
                <div class="text-muted small">Data diambil dari riwayat kelas semester terakhir yang selesai.</div>
            </div>
            @if($search !== '' || $selectedYear !== '' || $selectedProgram !== '')
                <span class="badge badge-alumni">Hasil pencarian aktif</span>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" width="5%">No</th>
                        <th class="text-center" width="12%">NIS</th>
                        <th width="20%">Nama Alumni</th>
                        <th width="16%">Kelas Terakhir</th>
                        <th class="text-center" width="10%">Semester</th>
                        <th class="text-center" width="12%">Tahun Pelajaran</th>
                        <th class="text-center" width="10%">Tahun Lulus</th>
                        <th class="text-center" width="12%">Tanggal Lulus</th>
                        <th width="10%">Status</th>
                        <th class="text-center" width="18%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($alumni as $index => $item)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td class="text-center"><strong>{{ $item->nis ?? '-' }}</strong></td>
                            <td>
                                <div class="fw-semibold text-uppercase">{{ $item->nama ?? '-' }}</div>
                                <small class="text-muted">ID Siswa: {{ $item->id_siswa }}</small>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $item->nama_kelas_terakhir ?? 'Tidak diketahui' }}</div>
                                <small class="text-muted">{{ $item->keterangan_terakhir ?? 'Riwayat selesai' }}</small>
                            </td>
                            <td class="text-center">{{ $item->semester_terakhir ?? '-' }}</td>
                            <td class="text-center">{{ $item->tahun_pelajaran_terakhir ?? '-' }}</td>
                            <td class="text-center">{{ $item->tahun_kelulusan ?? '-' }}</td>
                            <td class="text-center">
                                {{ $item->tanggal_raport_terakhir ? \Carbon\Carbon::parse($item->tanggal_raport_terakhir)->format('d M Y') : '-' }}
                            </td>
                            <td>
                                <span class="badge badge-alumni">Lulus</span>
                            </td>
                            <td class="text-center">
                                <div class="action-group justify-content-center">
                                    <a href="{{ route('raport.select', $item->id_siswa) }}" class="btn btn-sm btn-outline-success">
                                        Raport
                                    </a>
                                    <a href="{{ route('admin.riwayat.kelas.semester', $item->id_siswa) }}" class="btn btn-sm btn-outline-info">
                                        Riwayat
                                    </a>
                                    <a href="/siswa/{{ $item->id_siswa }}/edit" class="btn btn-sm btn-outline-primary">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                Tidak ada data alumni yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('js')
</body>
</html>
