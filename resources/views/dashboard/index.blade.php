<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda | E-Rapor SMK Multistudi High School Batam</title>
    @include('csss')
</head>
<body @if(session('login_success')) data-login-success="true" @endif>
@include('navbar')

<div class="app-page-container">
    <div class="page-heading">
        <div>
            <p class="subtitle" style="font-size: 1.1rem;">
                Selamat Datang 
                <strong style="color: #000000; font-size: 1.8rem; font-weight: 700;">{{ $user?->namawalas ?? 'Admin' }}</strong>
                @if($role === 'admin')
                    <span style="font-size: 1.5rem; color: #6c757d; font-weight: 700; margin-left: 8px;"></span>
                @elseif($role === 'guru' && ($user->id_kelas ?? null) && ($user->id_kelas ?? 0) > 0)
                    <span style="font-size: 1.5rem; color: #6c757d; font-weight: 700; margin-left: 8px;"></span>
                @elseif($role === 'guru')
                    <span style="font-size: 1.5rem; color: #6c757d; font-weight: 700; margin-left: 8px;"></span>
                @elseif($role === 'siswa')
                    <span style="font-size: 1.5rem; color: #6c757d; font-weight: 700; margin-left: 8px;"></span>
                @endif
            </p>
            <p class="text-muted">Pantau Ringkasan Data Akademik Terbaru dan Progres Penilaian.</p>
        </div>
        @php
            $isWalikelas = ($role === 'guru' && ($user->id_kelas ?? null) && ($user->id_kelas ?? 0) > 0);
        @endphp
        @if($role === 'admin' || $isWalikelas)
        <div class="quick-action">
            <button class="btn btn-primary shadow-sm" onclick="location.href='{{ url('/nilai') }}'">
                <i class="bi bi-clipboard-check"></i> INPUT NILAI
            </button>
            <button class="btn btn-outline-secondary" onclick="location.href='{{ url('/raport') }}'">
                <i class="bi bi-printer"></i> CETAK RAPORT
            </button>
        </div>
        @endif
    </div>

    <div class="stats-grid">
        @if($role === 'admin')
            <!-- Statistik untuk Admin -->
            <div class="stat-card bg-siswa">
                <div>
                    <p>Total Siswa</p>
                    <h2>{{ number_format($stats['total_siswa'] ?? 0) }}</h2>
                </div>
                <span class="stat-icon">
                    <i class="bi bi-people-fill"></i>
                </span>
            </div>
            <div class="stat-card bg-primary">
                <div>
                    <p>Rata-rata Nilai Keseluruhan</p>
                    <h2>{{ number_format($stats['rata_rata_nilai'] ?? 0, 2) }}</h2>
                </div>
                <span class="stat-icon">
                    <i class="bi bi-graph-up"></i>
                </span>
            </div>
            <div class="stat-card bg-success">
                <div>
                    <p>Kehadiran Keseluruhan</p>
                    <h2>{{ number_format($stats['kehadiran'] ?? 0, 1) }}%</h2>
                </div>
                <span class="stat-icon">
                    <i class="bi bi-calendar-check"></i>
                </span>
            </div>
        @elseif($role === 'guru')
            @if(isset($stats['total_siswa_kelas']))
                <!-- Statistik untuk Wali Kelas -->
                <div class="stat-card bg-siswa">
                    <div>
                        <p>Total Siswa </p>
                        <h2>{{ number_format($stats['total_siswa_kelas'] ?? 0) }}</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-people-fill"></i>
                    </span>
                </div>
                <div class="stat-card bg-primary">
                    <div>
                        <p>Rata-Rata </p>
                        <h2>{{ number_format($stats['rata_rata_kelas'] ?? 0, 2) }}</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-graph-up"></i>
                    </span>
                </div>
                <div class="stat-card bg-success">
                    <div>
                        <p>Kehadiran </p>
                        <h2>{{ number_format($stats['kehadiran_kelas'] ?? 0, 1) }}%</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-calendar-check"></i>
                    </span>
                </div>
            @else
                <!-- Statistik untuk Guru yang tidak menjadi walikelas -->
                <div class="stat-card bg-siswa">
                    <div>
                        <p>Total Siswa</p>
                        <h2>{{ number_format($stats['total_siswa'] ?? 0) }}</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-people-fill"></i>
                    </span>
                </div>
                <div class="stat-card bg-primary">
                    <div>
                        <p>Total Guru</p>
                        <h2>{{ number_format($stats['total_guru'] ?? 0) }}</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-person-lines-fill"></i>
                    </span>
                </div>
                <div class="stat-card bg-success">
                    <div>
                        <p>Total Kelas</p>
                        <h2>{{ number_format($stats['total_kelas'] ?? 0) }}</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-diagram-3"></i>
                    </span>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #ff6b6b, #ee5a6f);">
                    <div>
                        <p>Total Mapel</p>
                        <h2>{{ number_format($stats['total_mapel'] ?? 0) }}</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-journal-text"></i>
                    </span>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #4c6ef5, #845ef7);">
                    <div>
                        <p>Rata-Rata Nilai</p>
                        <h2>{{ number_format($stats['rata_rata_nilai'] ?? 0, 2) }}</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-graph-up"></i>
                    </span>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #12b886, #40c057);">
                    <div>
                        <p>Rata-Rata Kehadiran</p>
                        <h2>{{ number_format($stats['rata_rata_kehadiran'] ?? 0, 1) }}%</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-calendar-check"></i>
                    </span>
                </div>
            @endif
        @else
            <!-- Statistik untuk Siswa -->
            <div class="stat-card bg-siswa">
                <div>
                    <p>Total Siswa</p>
                    <h2>{{ number_format($stats['total_siswa'] ?? 0) }}</h2>
                </div>
                <span class="stat-icon">
                    <i class="bi bi-people-fill"></i>
                </span>
            </div>
            <div class="stat-card bg-primary">
                <div>
                    <p>Total Guru</p>
                    <h2>{{ number_format($stats['total_guru'] ?? 0) }}</h2>
                </div>
                <span class="stat-icon">
                    <i class="bi bi-person-lines-fill"></i>
                </span>
            </div>
            <div class="stat-card bg-success">
                <div>
                    <p>Total Kelas</p>
                    <h2>{{ number_format($stats['total_kelas'] ?? 0) }}</h2>
                </div>
                <span class="stat-icon">
                    <i class="bi bi-diagram-3"></i>
                </span>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #ff6b6b, #ee5a6f);">
                <div>
                    <p>Total Mapel</p>
                    <h2>{{ number_format($stats['total_mapel'] ?? 0) }}</h2>
                </div>
                <span class="stat-icon">
                    <i class="bi bi-journal-text"></i>
                </span>
            </div>
            @if(isset($stats['rata_rata_siswa']))
                <div class="stat-card" style="background: linear-gradient(135deg, #4c6ef5, #845ef7);">
                    <div>
                        <p>Rata-Rata Nilai</p>
                        <h2>{{ number_format($stats['rata_rata_siswa'] ?? 0, 2) }}</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-graph-up"></i>
                    </span>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #12b886, #40c057);">
                    <div>
                        <p>Kehadiran</p>
                        <h2>{{ number_format($stats['kehadiran_siswa'] ?? 0, 1) }}%</h2>
                    </div>
                    <span class="stat-icon">
                        <i class="bi bi-calendar-check"></i>
                    </span>
                </div>
            @endif
        @endif
    </div>

    @if($role === 'guru' && !isset($stats['total_siswa_kelas']))
        <!-- Grafik Nilai Total Semua Mata Pelajaran Semua Kelas untuk Guru Non-Walikelas -->
        <div class="row mt-4">
            <div class="col-12 mb-4">
                <div class="panel-card h-100">
                    <div class="panel-header">
                        <h5>Grafik Nilai Total Semua Mata Pelajaran</h5>
                        <small class="text-muted">Total Nilai Untuk Semua Mata Pelajaran Dari Semua Kelas</small>
                    </div>
                    <div style="padding: 20px; position: relative; height: 400px;">
                        @if(isset($stats['chart_mapel']) && count($stats['chart_mapel']) > 0)
                            <canvas id="chartNilaiMapel"></canvas>
                        @else
                            <div class="text-center text-muted py-5">
                                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                <p class="mt-3 mb-0">Belum Ada Data Nilai Untuk Ditampilkan</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @elseif($role === 'admin')
        <!-- Data Laporan untuk Admin -->
        <div class="row mt-4">
            <!-- Chart and Distribusi Row -->
            <div class="col-lg-8 col-md-12 mb-4">
                <div class="panel-card h-100">
                    <div class="panel-header">
                        <h5>Performa Akademik Per Mata Pelajaran</h5>
                        <small class="text-muted">Rata-Rata Nilai Per Jenis Mata Pelajaran</small>
                    </div>
                    <div style="padding: 20px; position: relative; height: 300px;">
                        <canvas id="chartPerforma"></canvas>
                    </div>
                </div>
            </div>

            <!-- Distribusi Nilai Section -->
            <div class="col-lg-4 col-md-12 mb-4">
                <div class="panel-card h-100">
                    <div class="panel-header">
                        <h5>Distribusi Nilai</h5>
                        <small class="text-muted">Persentase Distribusi Nilai Siswa</small>
                    </div>
                    <div style="padding: 20px;">
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 30px; height: 30px; background: #12b886; border-radius: 4px;"></div>
                                <div style="flex: 1;">
                                    <div style="font-weight: 500; font-size: 12px;">90-100 (A)</div>
                                    <div style="font-size: 14px; font-weight: 600; color: #1f2a37;">{{ $distribusiA ?? 0 }}%</div>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 30px; height: 30px; background: #4c6ef5; border-radius: 4px;"></div>
                                <div style="flex: 1;">
                                    <div style="font-weight: 500; font-size: 12px;">80-89 (B)</div>
                                    <div style="font-size: 14px; font-weight: 600; color: #1f2a37;">{{ $distribusiB ?? 0 }}%</div>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 30px; height: 30px; background: #f59f00; border-radius: 4px;"></div>
                                <div style="flex: 1;">
                                    <div style="font-weight: 500; font-size: 12px;">70-79 (C)</div>
                                    <div style="font-size: 14px; font-weight: 600; color: #1f2a37;">{{ $distribusiC ?? 0 }}%</div>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 30px; height: 30px; background: #fa5252; border-radius: 4px;"></div>
                                <div style="flex: 1;">
                                    <div style="font-weight: 500; font-size: 12px;">&lt;70 (D)</div>
                                    <div style="font-size: 14px; font-weight: 600; color: #1f2a37;">{{ $distribusiD ?? 0 }}%</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail Laporan per Kelas Table -->
            <div class="col-12 mb-4">
                <div class="panel-card h-100" style="width: 100%;">
                    <div class="panel-header">
                        <h5>Detail Laporan Per Kelas dan Semester</h5>
                        <small class="text-muted">Ringkasan Data Lengkap Per Kelas per Semester</small>
                    </div>
                    <div style="padding: 16px;">
                        <!-- Search Box -->
                        <div style="margin-bottom: 16px;">
                            <input type="text" id="searchKelasDashboard" placeholder="Cari kelas, semester, atau walikelas..." 
                                   style="width: 100%; max-width: 400px; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px;"
                                   onkeyup="filterTableDashboard()">
                        </div>
                        
                        <div class="table-responsive" style="width: 100%; overflow-x: auto;">
                            <table class="table table-hover" style="width: 100%; margin: 0;">
                                <thead>
                                    <tr>
                                        <th style="width: 16%;">Kelas</th>
                                        <th style="width: 10%; text-align: center;">Semester</th>
                                        <th style="width: 10%; text-align: center;">Jumlah Siswa</th>
                                        <th style="width: 12%; text-align: center;">Rata-Rata Nilai</th>
                                        <th style="width: 10%; text-align: center;">Kehadiran</th>
                                        <th style="width: 12%; text-align: center;">Siswa Lulus</th>
                                        <th style="width: 12%; text-align: center;">Siswa Tidak Lulus</th>
                                        <th style="width: 10%; text-align: center;">% Lulus</th>
                                        <th style="width: 10%; text-align: center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="kelasTableBodyDashboard">
                                    @forelse($detailKelas ?? [] as $kelas)
                                        <tr>
                                            <td>
                                                <div><strong>{{ $kelas->namakelas }}</strong></div>
                                                <small class="text-muted">Walikelas: {{ $kelas->namawalas ?? '-' }}</small>
                                            </td>
                                            <td style="text-align: center;">
                                                <span class="badge bg-secondary">{{ $kelas->semester ?? '-' }}</span>
                                            </td>
                                            <td style="text-align: center;">{{ $kelas->jumlah_siswa }}</td>
                                            <td style="text-align: center;">
                                                <span class="badge bg-primary">{{ $kelas->rata_rata_nilai }}</span>
                                            </td>
                                            <td style="text-align: center;">
                                                <span class="badge bg-success">{{ $kelas->kehadiran }}%</span>
                                            </td>
                                            <td style="text-align: center;">
                                                <span class="badge bg-info">{{ $kelas->siswa_lulus }}/{{ $kelas->jumlah_siswa }}</span>
                                            </td>
                                            <td style="text-align: center;">
                                                <span class="badge bg-warning text-dark">{{ $kelas->siswa_tidak_lulus ?? 0 }}/{{ $kelas->jumlah_siswa }}</span>
                                            </td>
                                            <td style="text-align: center;">
                                                <span class="badge {{ ($kelas->persentase_lulus ?? 0) >= 75 ? 'bg-success' : (($kelas->persentase_lulus ?? 0) >= 50 ? 'bg-warning text-dark' : 'bg-danger') }}">
                                                    {{ $kelas->persentase_lulus ?? 0 }}%
                                                </span>
                                            </td>
                                            <td style="text-align: center;">
                                                <a href="{{ url('/raport/kelas/' . $kelas->id_kelas . '?semester=' . urlencode($kelas->semester ?? 'Ganjil')) }}" class="btn btn-sm btn-outline-primary" title="Lihat Detail">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center text-muted">Tidak Ada Data</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @elseif(isset($stats['total_siswa_kelas']) && $role !== 'siswa')
        <!-- Ringkasan Data Akademik Terbaru untuk Wali Kelas -->
        <div class="row mt-4">
            <div class="col-12 mb-4">
                <div class="panel-card h-100">
                    <div class="panel-header">
                        <h5>Ringkasan Data Akademik Terbaru</h5>
                        <small class="text-muted">Data Penilaian Terbaru Yang Telah Di Input</small>
                    </div>
                    <div class="recent-data-list">
                        @forelse($recentNilai as $item)
                            <div class="recent-data-item">
                                <div class="recent-data-icon">
                                    <i class="bi bi-clipboard-check"></i>
                                </div>
                                <div class="recent-data-content">
                                    <strong>{{ $item['siswa'] }}</strong>
                                    <p class="mb-0">
                                        <span class="badge bg-info">{{ $item['mapel'] }}</span>
                                        <span class="badge bg-primary ms-2">Nilai: {{ $item['nilai'] }}</span>
                                    </p>
                                    <small class="text-muted">{{ $item['tanggal'] }}</small>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-3">
                                <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                                <p class="mt-2 mb-0">Belum Ada Data Penilaian Terbaru</p>
                            </div>
                        @endforelse
                        @php
                            $isWalikelasDashboard = ($role === 'guru' && ($user->id_kelas ?? null) && ($user->id_kelas ?? 0) > 0);
                        @endphp
                        @if($recentNilai->count() > 0 && $isWalikelasDashboard)
                            <div class="text-center mt-3">
                                <a href="{{ url('/datanilai') }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-arrow-right"></i> Lihat Semua Data Nilai
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@include('js')
<script src="{{ url('/js/rooster-sound.js') }}"></script>

@if($role === 'admin')
<script>
    // Filter Table untuk Dashboard
    function filterTableDashboard() {
        const input = document.getElementById('searchKelasDashboard');
        if (!input) return;
        
        const filter = input.value.toLowerCase();
        const table = document.getElementById('kelasTableBodyDashboard');
        if (!table) return;
        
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
@endif

@if($role === 'admin' && isset($chartLabels))
<script>
    // Chart Performa Akademik untuk Admin
    const ctxPerforma = document.getElementById('chartPerforma');
    if (ctxPerforma) {
        new Chart(ctxPerforma, {
            type: 'bar',
            data: {
                labels: @json($chartLabels ?? []),
                datasets: [
                    {
                        label: 'Pengetahuan',
                        data: @json($chartPengetahuan ?? []),
                        backgroundColor: '#4c6ef5',
                    },
                    {
                        label: 'Keterampilan',
                        data: @json($chartKeterampilan ?? []),
                        backgroundColor: '#12b886',
                    },
                    {
                        label: 'Sikap',
                        data: @json($chartSikap ?? []),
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
</script>
@endif

@if($role === 'guru' && !isset($stats['total_siswa_kelas']) && isset($stats['chart_mapel']))
<script>
    // Grafik Nilai Total Semua Mata Pelajaran untuk Guru Non-Walikelas
    const ctxNilaiMapel = document.getElementById('chartNilaiMapel');
    if (ctxNilaiMapel) {
        const chartData = @json($stats['chart_mapel']);
        const labels = chartData.map(item => item.namamapel);
        const totalNilai = chartData.map(item => item.total_nilai);
        const rataRata = chartData.map(item => item.rata_rata);

        new Chart(ctxNilaiMapel, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Total Nilai',
                        data: totalNilai,
                        backgroundColor: 'rgba(76, 110, 245, 0.8)',
                        borderColor: 'rgba(76, 110, 245, 1)',
                        borderWidth: 1,
                        yAxisID: 'y',
                    },
                    {
                        label: 'Rata-rata Nilai',
                        data: rataRata,
                        backgroundColor: 'rgba(18, 184, 134, 0.8)',
                        borderColor: 'rgba(18, 184, 134, 1)',
                        borderWidth: 1,
                        type: 'line',
                        yAxisID: 'y1',
                        tension: 0.4,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    title: {
                        display: true,
                        text: 'Total dan Rata-rata Nilai per Mata Pelajaran (Semua Kelas)',
                        font: {
                            size: 16,
                            weight: 'bold'
                        },
                        padding: {
                            top: 10,
                            bottom: 20
                        }
                    },
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 15,
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            afterLabel: function(context) {
                                const index = context.dataIndex;
                                const data = chartData[index];
                                return [
                                    'Jumlah Siswa: ' + data.jumlah_siswa,
                                    'Jumlah Nilai: ' + data.jumlah_nilai
                                ];
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: false,
                        ticks: {
                            font: {
                                size: 11
                            },
                            maxRotation: 45,
                            minRotation: 45
                        },
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Total Nilai',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        beginAtZero: true,
                        ticks: {
                            font: {
                                size: 10
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Rata-rata Nilai',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        beginAtZero: true,
                        max: 100,
                        grid: {
                            drawOnChartArea: false,
                        },
                        ticks: {
                            font: {
                                size: 10
                            }
                        }
                    }
                }
            }
        });
    }
</script>
@endif

</body>
</html>
