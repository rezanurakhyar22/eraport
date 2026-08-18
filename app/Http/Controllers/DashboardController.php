<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Ekskul;
use App\Models\GuruMapelKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Siswa;
use App\Models\Walas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $role = $user->role ?? 'guru';
        $idKelas = $user->id_kelas ?? null;

        // Statistik berdasarkan role
        if ($role === 'admin') {
            // Admin: Total Siswa, Rata-rata Nilai Keseluruhan, Kehadiran Keseluruhan
            $totalSiswa = Siswa::count();
            
            $rataRataNilaiKeseluruhan = DB::table('tb_nilai')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                ->join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
                ->avg('tb_nilai.nilai_akhir') ?? 0;
            
            // Hitung rata-rata kehadiran secara real-time
            $absensiData = DB::table('tb_absensi')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_absensi.nis')
                ->join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
                ->selectRaw('AVG(CASE 
                    WHEN (
                        CAST(COALESCE(NULLIF(TRIM(sakit), "-"), "0") AS UNSIGNED) + 
                        CAST(COALESCE(NULLIF(TRIM(izin), "-"), "0") AS UNSIGNED) + 
                        CAST(COALESCE(NULLIF(TRIM(alpha), "-"), "0") AS UNSIGNED)
                    ) = 0 THEN 100
                    ELSE GREATEST(0, 100 - (
                        (
                            CAST(COALESCE(NULLIF(TRIM(sakit), "-"), "0") AS UNSIGNED) + 
                            CAST(COALESCE(NULLIF(TRIM(izin), "-"), "0") AS UNSIGNED) + 
                            CAST(COALESCE(NULLIF(TRIM(alpha), "-"), "0") AS UNSIGNED)
                        ) * 100.0 / 
                        NULLIF((
                            CAST(COALESCE(NULLIF(TRIM(sakit), "-"), "0") AS UNSIGNED) + 
                            CAST(COALESCE(NULLIF(TRIM(izin), "-"), "0") AS UNSIGNED) + 
                            CAST(COALESCE(NULLIF(TRIM(alpha), "-"), "0") AS UNSIGNED) + 100
                        ), 0)
                    ))
                END) as avg_attendance')
                ->value('avg_attendance');
            
            $kehadiranKeseluruhan = $absensiData !== null && $absensiData !== false ? round($absensiData, 1) : 0;

            $stats = [
                'total_siswa' => $totalSiswa,
                'rata_rata_nilai' => round($rataRataNilaiKeseluruhan, 1),
                'kehadiran' => $kehadiranKeseluruhan,
            ];
            
            // Data untuk laporan (chart, distribusi, detail kelas)
            // Data untuk chart Performa Akademik per Mata Pelajaran
            $chartData = DB::table('tb_nilai')
                ->join('tb_mapel', 'tb_mapel.id_mapel', '=', 'tb_nilai.id_mapel')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                ->join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
                ->select(
                    'tb_mapel.jenis_mapel',
                    DB::raw('AVG(tb_nilai.nilai_akhir) as avg_nilai'),
                    DB::raw('COUNT(DISTINCT tb_nilai.nis) as jumlah_siswa')
                )
                ->groupBy('tb_mapel.jenis_mapel')
                ->havingRaw('COUNT(DISTINCT tb_nilai.nis) > 0')
                ->orderBy('tb_mapel.jenis_mapel')
                ->get();

            // Urutkan jenis mapel sesuai urutan yang diinginkan
            $urutanMapel = ['UMUM', 'MULOK', 'MAPIL', 'JURUSAN', 'PKK', 'PKL'];
            
            $chartLabels = [];
            $chartPengetahuan = [];
            $chartKeterampilan = [];
            $chartSikap = [];

            // Buat array untuk mapping data
            $dataMap = [];
            foreach ($chartData as $item) {
                if ($item->jenis_mapel && $item->avg_nilai !== null) {
                    $dataMap[$item->jenis_mapel] = [
                        'avg_nilai' => $item->avg_nilai,
                        'keterampilan' => $item->avg_nilai * 0.95,
                        'sikap' => $item->avg_nilai * 0.98
                    ];
                }
            }

            // Ambil data sesuai urutan yang diinginkan
            foreach ($urutanMapel as $jenis) {
                if (isset($dataMap[$jenis])) {
                    $chartLabels[] = $jenis;
                    $chartPengetahuan[] = round($dataMap[$jenis]['avg_nilai'], 1);
                    $chartKeterampilan[] = round($dataMap[$jenis]['keterampilan'], 1);
                    $chartSikap[] = round($dataMap[$jenis]['sikap'], 1);
                }
            }
            
            // Jika tidak ada data chart, beri nilai default
            if (empty($chartLabels)) {
                $chartLabels = ['UMUM', 'MULOK', 'MAPIL', 'JURUSAN', 'PKK', 'PKL'];
                $chartPengetahuan = [0, 0, 0, 0, 0, 0];
                $chartKeterampilan = [0, 0, 0, 0, 0, 0];
                $chartSikap = [0, 0, 0, 0, 0, 0];
            }

            // Distribusi Nilai
            $distribusiNilai = DB::table('tb_nilai')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                ->join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
                ->selectRaw('
                    SUM(CASE WHEN nilai_akhir >= 90 THEN 1 ELSE 0 END) as a,
                    SUM(CASE WHEN nilai_akhir >= 80 AND nilai_akhir < 90 THEN 1 ELSE 0 END) as b,
                    SUM(CASE WHEN nilai_akhir >= 70 AND nilai_akhir < 80 THEN 1 ELSE 0 END) as c,
                    SUM(CASE WHEN nilai_akhir < 70 THEN 1 ELSE 0 END) as d,
                    COUNT(*) as total
                ')
                ->first();

            $totalNilai = $distribusiNilai && $distribusiNilai->total > 0 ? $distribusiNilai->total : 1;
            $distribusiA = $totalNilai > 0 ? round(($distribusiNilai->a ?? 0) / $totalNilai * 100, 1) : 0;
            $distribusiB = $totalNilai > 0 ? round(($distribusiNilai->b ?? 0) / $totalNilai * 100, 1) : 0;
            $distribusiC = $totalNilai > 0 ? round(($distribusiNilai->c ?? 0) / $totalNilai * 100, 1) : 0;
            $distribusiD = $totalNilai > 0 ? round(($distribusiNilai->d ?? 0) / $totalNilai * 100, 1) : 0;

            // Detail laporan per kelas per semester (Ganjil/Genap)
            $detailKelas = Kelas::leftJoin('siswa', 'siswa.kelas', '=', 'kelas.id_kelas')
                ->leftJoin('tb_walas', 'tb_walas.id_kelas', '=', 'kelas.id_kelas')
                ->select(
                    'kelas.id_kelas',
                    'kelas.namakelas',
                    'tb_walas.namawalas',
                    DB::raw('COUNT(DISTINCT siswa.id_siswa) as jumlah_siswa')
                )
                ->groupBy('kelas.id_kelas', 'kelas.namakelas', 'tb_walas.namawalas')
                ->orderBy('kelas.namakelas', 'asc')
                ->get()
                ->flatMap(function ($kelas) {
                    return collect(['Ganjil', 'Genap'])->map(function ($semester) use ($kelas) {
                        // Hitung rata-rata nilai per kelas + semester
                        $avgNilai = DB::table('tb_nilai')
                            ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                            ->where('siswa.kelas', $kelas->id_kelas)
                            ->where('tb_nilai.semester', $semester)
                            ->avg('nilai_akhir');
                        $avgNilai = $avgNilai !== null ? round($avgNilai, 1) : 0;

                        // Hitung kehadiran per kelas + semester secara real-time
                        $avgKehadiran = DB::table('tb_absensi')
                            ->join('siswa', 'siswa.id_siswa', '=', 'tb_absensi.nis')
                            ->where('siswa.kelas', $kelas->id_kelas)
                            ->where('tb_absensi.semester', $semester)
                            ->selectRaw('AVG(CASE 
                                WHEN (
                                    CAST(COALESCE(NULLIF(TRIM(sakit), "-"), "0") AS UNSIGNED) + 
                                    CAST(COALESCE(NULLIF(TRIM(izin), "-"), "0") AS UNSIGNED) + 
                                    CAST(COALESCE(NULLIF(TRIM(alpha), "-"), "0") AS UNSIGNED)
                                ) = 0 THEN 100
                                ELSE GREATEST(0, 100 - (
                                    (
                                        CAST(COALESCE(NULLIF(TRIM(sakit), "-"), "0") AS UNSIGNED) + 
                                        CAST(COALESCE(NULLIF(TRIM(izin), "-"), "0") AS UNSIGNED) + 
                                        CAST(COALESCE(NULLIF(TRIM(alpha), "-"), "0") AS UNSIGNED)
                                    ) * 100.0 / 
                                    NULLIF((
                                        CAST(COALESCE(NULLIF(TRIM(sakit), "-"), "0") AS UNSIGNED) + 
                                        CAST(COALESCE(NULLIF(TRIM(izin), "-"), "0") AS UNSIGNED) + 
                                        CAST(COALESCE(NULLIF(TRIM(alpha), "-"), "0") AS UNSIGNED) + 100
                                    ), 0)
                                ))
                            END) as avg_attendance')
                            ->value('avg_attendance');
                        $avgKehadiran = $avgKehadiran !== null && $avgKehadiran !== false ? round($avgKehadiran, 1) : 0;

                        // Hitung siswa lulus/tidak lulus per kelas + semester
                        $siswaLulus = DB::table('tb_nilai')
                            ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                            ->where('siswa.kelas', $kelas->id_kelas)
                            ->where('tb_nilai.semester', $semester)
                            ->selectRaw('COUNT(DISTINCT CASE WHEN nilai_akhir >= 75 THEN siswa.id_siswa END) as lulus')
                            ->value('lulus') ?? 0;

                        $siswaTidakLulus = DB::table('tb_nilai')
                            ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                            ->where('siswa.kelas', $kelas->id_kelas)
                            ->where('tb_nilai.semester', $semester)
                            ->selectRaw('COUNT(DISTINCT CASE WHEN nilai_akhir < 75 THEN siswa.id_siswa END) as tidak_lulus')
                            ->value('tidak_lulus') ?? 0;

                        $totalSiswaDinilai = $siswaLulus + $siswaTidakLulus;
                        $persentaseLulus = $totalSiswaDinilai > 0 ? round(($siswaLulus / $totalSiswaDinilai) * 100, 1) : 0;

                        return (object) [
                            'id_kelas' => $kelas->id_kelas,
                            'namakelas' => $kelas->namakelas,
                            'namawalas' => $kelas->namawalas,
                            'jumlah_siswa' => $kelas->jumlah_siswa,
                            'semester' => $semester,
                            'rata_rata_nilai' => $avgNilai,
                            'kehadiran' => $avgKehadiran,
                            'siswa_lulus' => $siswaLulus,
                            'siswa_tidak_lulus' => $siswaTidakLulus,
                            'persentase_lulus' => $persentaseLulus,
                        ];
                    });
                })
                ->values();
        } elseif ($role === 'guru' && $idKelas) {
            // Wali Kelas: Total Siswa per Kelas, Rata-rata per Kelas, Kehadiran per Kelas
            $totalSiswaPerKelas = Siswa::where('kelas', $idKelas)->count();
            
            $rataRataPerKelas = DB::table('tb_nilai')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                ->where('siswa.kelas', $idKelas)
                ->avg('tb_nilai.nilai_akhir') ?? 0;
            
            $kehadiranPerKelas = DB::table('tb_absensi')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_absensi.nis')
                ->where('siswa.kelas', $idKelas)
                ->selectRaw('AVG(CASE 
                    WHEN (sakit + izin + alpha) = 0 THEN 100
                    ELSE GREATEST(0, 100 - ((sakit + izin + alpha) * 100.0 / NULLIF((sakit + izin + alpha + 100), 0)))
                END) as avg_attendance')
                ->value('avg_attendance') ?? 0;

            $stats = [
                'total_siswa_kelas' => $totalSiswaPerKelas,
                'rata_rata_kelas' => round($rataRataPerKelas, 2),
                'kehadiran_kelas' => round($kehadiranPerKelas, 1),
            ];
        } elseif ($role === 'guru') {
            // Guru yang tidak menjadi walikelas: Total Siswa, Total Guru, Total Kelas, Total Mapel, Rata-rata Nilai, Rata-rata Kehadiran
            // Hitung rata-rata nilai keseluruhan
            $rataRataNilaiKeseluruhan = DB::table('tb_nilai')
                ->avg('nilai_akhir') ?? 0;
            
            // Hitung rata-rata kehadiran keseluruhan (real-time)
            $kehadiranKeseluruhan = DB::table('tb_absensi')
                ->selectRaw('AVG(CASE 
                    WHEN (
                        CAST(COALESCE(NULLIF(TRIM(sakit), "-"), "0") AS UNSIGNED) + 
                        CAST(COALESCE(NULLIF(TRIM(izin), "-"), "0") AS UNSIGNED) + 
                        CAST(COALESCE(NULLIF(TRIM(alpha), "-"), "0") AS UNSIGNED)
                    ) = 0 THEN 100
                    ELSE GREATEST(0, 100 - (
                        (
                            CAST(COALESCE(NULLIF(TRIM(sakit), "-"), "0") AS UNSIGNED) + 
                            CAST(COALESCE(NULLIF(TRIM(izin), "-"), "0") AS UNSIGNED) + 
                            CAST(COALESCE(NULLIF(TRIM(alpha), "-"), "0") AS UNSIGNED)
                        ) * 100.0 / 
                        NULLIF((
                            CAST(COALESCE(NULLIF(TRIM(sakit), "-"), "0") AS UNSIGNED) + 
                            CAST(COALESCE(NULLIF(TRIM(izin), "-"), "0") AS UNSIGNED) + 
                            CAST(COALESCE(NULLIF(TRIM(alpha), "-"), "0") AS UNSIGNED) + 100
                        ), 0)
                    ))
                END) as avg_attendance')
                ->value('avg_attendance') ?? 0;
            
            $stats = [
                'total_siswa' => Siswa::count(),
                'total_guru' => Walas::count(),
                'total_kelas' => Kelas::count(),
                'total_mapel' => Mapel::count(),
                'rata_rata_nilai' => round($rataRataNilaiKeseluruhan, 2),
                'rata_rata_kehadiran' => round($kehadiranKeseluruhan, 1),
            ];
            
            // Data grafik nilai total semua mata pelajaran semua kelas untuk guru non-walikelas
            $chartMapelData = [];
            if (!$idKelas) {
                $chartMapelData = DB::table('tb_nilai')
                    ->join('tb_mapel', 'tb_mapel.id_mapel', '=', 'tb_nilai.id_mapel')
                    ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                    ->select(
                        'tb_mapel.id_mapel',
                        'tb_mapel.namamapel',
                        DB::raw('SUM(tb_nilai.nilai_akhir) as total_nilai'),
                        DB::raw('AVG(tb_nilai.nilai_akhir) as rata_rata'),
                        DB::raw('COUNT(DISTINCT tb_nilai.nis) as jumlah_siswa'),
                        DB::raw('COUNT(tb_nilai.id_nilai) as jumlah_nilai')
                    )
                    ->groupBy('tb_mapel.id_mapel', 'tb_mapel.namamapel')
                    ->orderBy('tb_mapel.namamapel')
                    ->get()
                    ->map(function($item) {
                        return [
                            'namamapel' => $item->namamapel,
                            'total_nilai' => (int)($item->total_nilai ?? 0),
                            'rata_rata' => round($item->rata_rata ?? 0, 1),
                            'jumlah_siswa' => (int)($item->jumlah_siswa ?? 0),
                            'jumlah_nilai' => (int)($item->jumlah_nilai ?? 0),
                        ];
                    });
            }
            $stats['chart_mapel'] = $chartMapelData;
        } else {
            // Siswa: Total Siswa, Total Guru, Total Kelas, Total Mapel, Rata-rata per Siswa, Kehadiran per Siswa
            $siswaId = $user->reference_id ?? null;
            
            // Statistik umum untuk siswa
            $totalSiswa = Siswa::count();
            $totalGuru = Walas::count();
            $totalKelas = Kelas::count();
            $totalMapel = Mapel::count();
            
            if ($siswaId) {
                $rataRataPerSiswa = DB::table('tb_nilai')
                    ->where('nis', $siswaId)
                    ->avg('nilai_akhir') ?? 0;
                
                $kehadiranPerSiswa = DB::table('tb_absensi')
                    ->where('nis', $siswaId)
                    ->selectRaw('AVG(CASE 
                        WHEN (sakit + izin + alpha) = 0 THEN 100
                        ELSE GREATEST(0, 100 - ((sakit + izin + alpha) * 100.0 / NULLIF((sakit + izin + alpha + 100), 0)))
                    END) as avg_attendance')
                    ->value('avg_attendance') ?? 0;

                $stats = [
                    'total_siswa' => $totalSiswa,
                    'total_guru' => $totalGuru,
                    'total_kelas' => $totalKelas,
                    'total_mapel' => $totalMapel,
                    'rata_rata_siswa' => round($rataRataPerSiswa, 2),
                    'kehadiran_siswa' => round($kehadiranPerSiswa, 1),
                ];
            } else {
                $stats = [
                    'total_siswa' => $totalSiswa,
                    'total_guru' => $totalGuru,
                    'total_kelas' => $totalKelas,
                    'total_mapel' => $totalMapel,
                    'rata_rata_siswa' => 0,
                    'kehadiran_siswa' => 0,
                ];
            }
        }

        // Data ringkasan akademik terbaru
        $queryRecentNilai = DB::table('tb_nilai')
            ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
            ->join('tb_mapel', 'tb_mapel.id_mapel', '=', 'tb_nilai.id_mapel');
        
        // Filter berdasarkan role
        if ($role === 'guru' && $idKelas) {
            // Wali Kelas: hanya tampilkan data dari kelas saat ini
            // Filter berdasarkan kelas di tb_nilai atau siswa.kelas (prioritaskan tb_nilai.kelas jika ada)
            $queryRecentNilai->where(function($q) use ($idKelas) {
                $q->where('tb_nilai.kelas', $idKelas)
                  ->orWhere(function($subQ) use ($idKelas) {
                      $subQ->whereNull('tb_nilai.kelas')
                           ->where('siswa.kelas', $idKelas);
                  });
            });
        } elseif ($role === 'guru' && !$idKelas) {
            // Guru non-walikelas: hanya tampilkan nilai dari mata pelajaran yang diajar
            try {
                $guruMapelKelas = GuruMapelKelas::where('id_walas', $user->reference_id)
                    ->pluck('id_mapel')
                    ->unique()
                    ->toArray();
                
                if (!empty($guruMapelKelas)) {
                    // Filter nilai hanya untuk mapel yang diajar
                    $queryRecentNilai->whereIn('tb_nilai.id_mapel', $guruMapelKelas);
                } else {
                    // Fallback: cek id_mapel di tb_walas (untuk backward compatibility)
                    if ($user->id_mapel) {
                        $queryRecentNilai->where('tb_nilai.id_mapel', $user->id_mapel);
                    } else {
                        // Jika tidak ada mapel yang ditugaskan, tidak tampilkan apa-apa
                        $queryRecentNilai->whereRaw('1 = 0'); // Query yang selalu false
                    }
                }
            } catch (\Exception $e) {
                // Jika tabel belum ada, gunakan fallback
                if ($user->id_mapel) {
                    $queryRecentNilai->where('tb_nilai.id_mapel', $user->id_mapel);
                } else {
                    // Jika tidak ada mapel yang ditugaskan, tidak tampilkan apa-apa
                    $queryRecentNilai->whereRaw('1 = 0'); // Query yang selalu false
                }
            }
        } elseif ($role === 'siswa' && isset($siswaId)) {
            $queryRecentNilai->where('siswa.id_siswa', $siswaId);
        }
        
        $recentNilai = $queryRecentNilai
            ->select(
                'siswa.nama as siswa',
                'tb_mapel.namamapel as mapel',
                'tb_nilai.nilai_akhir as nilai',
                'tb_nilai.created_at as tanggal'
            )
            ->orderBy('tb_nilai.created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                $tanggal = $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d M Y') : '-';
                return [
                    'siswa' => $item->siswa ?? 'N/A',
                    'mapel' => $item->mapel ?? 'N/A',
                    'nilai' => $item->nilai ?? '-',
                    'tanggal' => $tanggal,
                ];
            });

        $viewData = [
            'stats' => $stats,
            'role' => $role,
            'recentNilai' => $recentNilai,
            'user' => $user,
        ];
        
        // Tambahkan data laporan untuk admin
        if ($role === 'admin') {
            $viewData['chartLabels'] = $chartLabels ?? [];
            $viewData['chartPengetahuan'] = $chartPengetahuan ?? [];
            $viewData['chartKeterampilan'] = $chartKeterampilan ?? [];
            $viewData['chartSikap'] = $chartSikap ?? [];
            $viewData['distribusiA'] = $distribusiA ?? 0;
            $viewData['distribusiB'] = $distribusiB ?? 0;
            $viewData['distribusiC'] = $distribusiC ?? 0;
            $viewData['distribusiD'] = $distribusiD ?? 0;
            $viewData['detailKelas'] = $detailKelas ?? collect();
        }
        
        return view('dashboard.index', $viewData);
    }
}

