<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan & Statistik | E-Rapor SMK Multistudi High School Batam</title>
    @include('csss')
    <style>
        .laporan-header {
            margin-bottom: 24px;
        }
        .laporan-title h1 {
            font-size: 24px;
            font-weight: 600;
            margin: 0;
            color: #1f2a37;
        }
        .laporan-title p {
            color: #6b7280;
            margin: 4px 0 0 0;
            font-size: 14px;
        }
        .filter-section {
            background: white;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .filter-row {
            display: flex;
            gap: 16px;
            align-items: end;
        }
        .filter-group {
            flex: 1;
        }
        .filter-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            font-weight: 500;
            color: #374151;
        }
        .filter-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
        }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 24px;
        }
        .kpi-card {
            background: white;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .kpi-number {
            font-size: 36px;
            font-weight: 700;
            color: #1f2a37;
            margin: 8px 0;
        }
        .kpi-label {
            font-size: 14px;
            color: #6b7280;
        }
        .chart-section {
            background: white;
            padding: 16px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 24px;
        }
        .chart-title {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 12px;
            color: #1f2a37;
        }
        #chartPerforma {
            max-height: 200px !important;
        }
        .distribusi-section {
            background: white;
            padding: 16px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 24px;
        }
        .distribusi-legend {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .distribusi-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .distribusi-color {
            width: 30px;
            height: 30px;
            border-radius: 4px;
        }
        .distribusi-info {
            flex: 1;
        }
        .distribusi-label {
            font-weight: 500;
            font-size: 12px;
        }
        .distribusi-percentage {
            font-size: 14px;
            font-weight: 600;
            color: #1f2a37;
        }
        .table-section {
            background: white;
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .table-search {
            margin-bottom: 16px;
        }
        .table-search input {
            width: 100%;
            max-width: 400px;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
        }
    </style>
</head>
<body>
@include('navbar')

<div class="app-page-container">
    <!-- Header -->
    <div class="laporan-header">
        <div class="laporan-title">
            <h1>Laporan & Statistik</h1>
            <p>Analisis Data E-Report SMKS Multistudi High School Batam</p>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" action="{{ url('/laporan') }}" id="filterForm">
            <div class="filter-row">
                <div class="filter-group">
                    <label>Kelas</label>
                    <select name="kelas" onchange="document.getElementById('filterForm').submit()">
                        <option value="all" {{ $idKelas == 'all' ? 'selected' : '' }}>Semua Kelas</option>
                        @foreach($allKelas as $kelas)
                            <option value="{{ $kelas->id_kelas }}" {{ $idKelas == $kelas->id_kelas ? 'selected' : '' }}>
                                {{ $kelas->namakelas }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Total Siswa</div>
            <div class="kpi-number">{{ number_format($totalSiswa) }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Rata-Rata Nilai</div>
            <div class="kpi-number">{{ number_format($rataRataNilai, 1) }}%</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Kehadiran</div>
            <div class="kpi-number">{{ number_format($rataRataKehadiran, 1) }}%</div>
        </div>
    </div>

    <!-- Chart and Distribusi Row -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 16px; margin-bottom: 24px;">
        <!-- Chart Section -->
        <div class="chart-section">
            <div class="chart-title">Performa Akademik Per Mata Pelajaran</div>
            <canvas id="chartPerforma" height="200"></canvas>
        </div>

        <!-- Distribusi Nilai Section -->
        <div class="distribusi-section">
            <div class="chart-title">Distribusi Nilai</div>
            <div class="distribusi-legend">
                <div class="distribusi-item">
                    <div class="distribusi-color" style="background: #12b886;"></div>
                    <div class="distribusi-info">
                        <div class="distribusi-label">90-100 (A)</div>
                        <div class="distribusi-percentage">{{ $distribusiA }}%</div>
                    </div>
                </div>
                <div class="distribusi-item">
                    <div class="distribusi-color" style="background: #4c6ef5;"></div>
                    <div class="distribusi-info">
                        <div class="distribusi-label">80-89 (B)</div>
                        <div class="distribusi-percentage">{{ $distribusiB }}%</div>
                    </div>
                </div>
                <div class="distribusi-item">
                    <div class="distribusi-color" style="background: #f59f00;"></div>
                    <div class="distribusi-info">
                        <div class="distribusi-label">70-79 (C)</div>
                        <div class="distribusi-percentage">{{ $distribusiC }}%</div>
                    </div>
                </div>
                <div class="distribusi-item">
                    <div class="distribusi-color" style="background: #fa5252;"></div>
                    <div class="distribusi-info">
                        <div class="distribusi-label">&lt;70 (D)</div>
                        <div class="distribusi-percentage">{{ $distribusiD }}%</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Laporan per Kelas dan Semester Table -->
    <div class="table-section">
        <div class="chart-title">Detail Laporan Per Kelas dan Semester</div>
        <div class="table-search">
            <input type="text" id="searchKelas" placeholder="Cari kelas atau semester..." onkeyup="filterTable()">
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th>Semester</th>
                        <th>Jumlah Siswa</th>
                        <th>Rata-rata Nilai</th>
                        <th>Kehadiran</th>
                        <th>Siswa Lulus</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="kelasTableBody">
                    @forelse($detailKelas as $kelas)
                        <tr>
                            <td>
                                <div><strong>{{ $kelas->namakelas }}</strong></div>
                                <small class="text-muted">Walikelas: {{ $kelas->namawalas ?? '-' }}</small>
                            </td>
                            <td>{{ $kelas->semester ?? '-' }}</td>
                            <td>{{ $kelas->jumlah_siswa }}</td>
                            <td>{{ $kelas->rata_rata_nilai }}</td>
                            <td>{{ $kelas->kehadiran }}%</td>
                            <td>{{ $kelas->siswa_lulus }}/{{ $kelas->jumlah_siswa }}</td>
                            <td>
                                <a href="{{ url('/raport/kelas/' . $kelas->id_kelas . '?semester=' . urlencode($kelas->semester ?? 'Ganjil')) }}" class="btn btn-sm btn-outline-primary" title="Lihat Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted">Tidak Ada Data</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('js')
<script>
    // Chart Performa Akademik
    const ctxPerforma = document.getElementById('chartPerforma');
    if (ctxPerforma) {
        new Chart(ctxPerforma, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'Pengetahuan',
                        data: @json($chartPengetahuan),
                        backgroundColor: '#4c6ef5',
                    },
                    {
                        label: 'Keterampilan',
                        data: @json($chartKeterampilan),
                        backgroundColor: '#12b886',
                    },
                    {
                        label: 'Sikap',
                        data: @json($chartSikap),
                        backgroundColor: '#f59f00',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2.5,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            stepSize: 20,
                            font: {
                                size: 10
                            }
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 10
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 11
                            },
                            boxWidth: 12,
                            padding: 8
                        }
                    }
                }
            }
        });
    }

    // Filter Table
    function filterTable() {
        const input = document.getElementById('searchKelas');
        const filter = input.value.toLowerCase();
        const table = document.getElementById('kelasTableBody');
        const rows = table.getElementsByTagName('tr');

        for (let i = 0; i < rows.length; i++) {
            const text = rows[i].textContent || rows[i].innerText;
            if (text.toLowerCase().indexOf(filter) > -1) {
                rows[i].style.display = '';
            } else {
                rows[i].style.display = 'none';
            }
        }
    }
</script>
</body>
</html>

