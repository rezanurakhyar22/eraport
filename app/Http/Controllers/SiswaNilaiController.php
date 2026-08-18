<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Siswa;
use App\Models\Nilai;
use App\Models\Kelas;
use App\Models\Walas;
use App\Models\Mapel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class SiswaNilaiController extends Controller
{
    protected $siswa;
    protected $mapel;
    protected $kelas;

    public function __construct(Siswa $siswa, Mapel $mapel, Kelas $kelas)
    {
        $this->siswa = $siswa;
        $this->mapel = $mapel;
        $this->kelas = $kelas;
    }

    /**
     * Tampilkan data nilai untuk siswa
     */
    public function datanilai(Request $request)
    {
        $user = Auth::user();
        
        // Pastikan hanya siswa yang bisa akses
        if ($user->role !== 'siswa') {
            return redirect()->route('dashboard')->with('error', 'Akses ditolak.');
        }

        $selectedMapel = $request->input('cari');
        $selectedKelas = $request->input('kelas');
        
        $siswaId = $user->reference_id ?? null;
        
        if (!$siswaId) {
            return redirect()->route('dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }
        
        // Query nilai untuk siswa - ambil semua nilai tanpa filter kelas yang terlalu ketat
        $query = DB::table('tb_nilai')
            ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
            ->leftJoin('kelas as kelas_nilai', 'kelas_nilai.id_kelas', '=', 'tb_nilai.kelas')
            ->leftJoin('kelas as kelas_siswa', 'kelas_siswa.id_kelas', '=', 'siswa.kelas')
            ->leftJoin('tb_walas', function($join) {
                $join->on('tb_walas.id_kelas', '=', DB::raw('COALESCE(tb_nilai.kelas, siswa.kelas)'));
            })
            ->join('tb_mapel', 'tb_mapel.id_mapel', '=', 'tb_nilai.id_mapel')
            ->where('tb_nilai.nis', $siswaId)
            ->select(
                'siswa.id_siswa',
                'siswa.nis',
                'siswa.nama',
                'siswa.kelas',
                'siswa.fase',
                'siswa.keahlian',
                'siswa.semester',
                DB::raw('COALESCE(kelas_nilai.namakelas, kelas_siswa.namakelas) as namakelas'),
                'tb_walas.id_walas',
                'tb_walas.namawalas',
                'tb_walas.id_kelas',
                'tb_mapel.id_mapel',
                'tb_mapel.namamapel',
                'tb_mapel.jenis_mapel',
                'tb_mapel.urutan_mapel',
                'tb_nilai.id_nilai',
                'tb_nilai.nilai_akhir',
                'tb_nilai.ckmin',
                'tb_nilai.ckmax',
                'tb_nilai.kelas as nilai_kelas',
                'tb_nilai.semester as nilai_semester',
                'tb_nilai.created_at',
                'tb_nilai.updated_at'
            );
        
        // Filter berdasarkan mapel jika dipilih
        if ($selectedMapel) {
            $query->where('tb_mapel.id_mapel', $selectedMapel);
        }
        
        // Filter berdasarkan kelas jika dipilih
        if ($selectedKelas && $selectedKelas !== 'all') {
            $query->where('tb_nilai.kelas', $selectedKelas);
        }
        
        // Format data untuk view datanilai
        $mapelnilai = $query->select(
                'tb_nilai.id_nilai',
                'tb_nilai.nis',
                'tb_nilai.id_mapel',
                'tb_nilai.nilai_akhir',
                'tb_nilai.ckmin',
                'tb_nilai.ckmax',
                'tb_nilai.kelas as nilai_kelas',
                'tb_nilai.semester as nilai_semester',
                'tb_nilai.created_at',
                'tb_nilai.updated_at',
                'siswa.id_siswa',
                'siswa.nis as siswa_nis',
                'siswa.nama',
                'siswa.kelas',
                'siswa.fase',
                'siswa.keahlian',
                'siswa.semester',
                DB::raw('COALESCE(kelas_nilai.namakelas, kelas_siswa.namakelas) as namakelas'),
                'tb_mapel.id_mapel as mapel_id_mapel',
                'tb_mapel.namamapel',
                'tb_mapel.jenis_mapel',
                'tb_mapel.urutan_mapel',
                DB::raw('MAX(tb_walas.id_walas) as id_walas'),
                DB::raw('MAX(tb_walas.namawalas) as namawalas'),
                DB::raw('MAX(tb_walas.id_kelas) as walas_id_kelas')
            )
            ->groupBy(
                'tb_nilai.id_nilai',
                'tb_nilai.nis',
                'tb_nilai.id_mapel',
                'tb_nilai.nilai_akhir',
                'tb_nilai.ckmin',
                'tb_nilai.ckmax',
                'tb_nilai.kelas',
                'tb_nilai.semester',
                'tb_nilai.created_at',
                'tb_nilai.updated_at',
                'siswa.id_siswa',
                'siswa.nis',
                'siswa.nama',
                'siswa.kelas',
                'siswa.fase',
                'siswa.keahlian',
                'siswa.semester',
                'kelas_nilai.namakelas',
                'kelas_siswa.namakelas',
                'tb_mapel.id_mapel',
                'tb_mapel.namamapel',
                'tb_mapel.jenis_mapel',
                'tb_mapel.urutan_mapel'
            )
            ->orderBy('tb_mapel.id_mapel', 'asc')
            ->get();
        
        // Ambil semua mapel untuk filter
        $mapel = $this->mapel->all();
        
        // Ambil kelas yang pernah diikuti siswa untuk filter
        $semuaKelasSiswa = DB::table('tb_nilai')
            ->where('nis', $siswaId)
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->select('kelas')
            ->distinct()
            ->pluck('kelas')
            ->filter()
            ->toArray();
        
        $kelasList = collect();
        if (!empty($semuaKelasSiswa)) {
            $kelasList = $this->kelas->whereIn('id_kelas', $semuaKelasSiswa)
                ->orderBy('kelas', 'asc')
                ->orderBy('namakelas', 'asc')
                ->get();
        }
        
        $mapelKelasMapping = [];
        $kelasMapelMapping = [];
        
        return view('nilai.datanilai', compact('mapel', 'mapelnilai', 'selectedMapel', 'kelasList', 'selectedKelas', 'mapelKelasMapping', 'kelasMapelMapping'));
    }

    /**
     * Tampilkan nilai siswa dengan filter kelas dan semester
     */
    public function siswaNilai(Request $request = null)
    {
        $user = Auth::user();
        
        // Pastikan hanya siswa yang bisa akses
        if ($user->role !== 'siswa') {
            return redirect()->route('dashboard')->with('error', 'Akses ditolak.');
        }

        $siswaId = $user->reference_id ?? null;

        if (!$siswaId) {
            return redirect()->route('dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        // Ambil semua nilai dari semua kelas yang pernah diikuti siswa
        // Gunakan leftJoin untuk kelas agar tidak kehilangan data jika kelas NULL
        $query = DB::table('tb_nilai')
            ->join('tb_mapel', 'tb_mapel.id_mapel', '=', 'tb_nilai.id_mapel')
            ->leftJoin('kelas', 'kelas.id_kelas', '=', 'tb_nilai.kelas')
            ->leftJoin('tb_walas', 'tb_walas.id_kelas', '=', 'tb_nilai.kelas')
            ->select(
                'tb_nilai.*',
                'tb_mapel.namamapel',
                'tb_mapel.jenis_mapel',
                'tb_mapel.urutan_mapel',
                'kelas.namakelas',
                'tb_walas.namawalas'
            )
            ->where('tb_nilai.nis', $siswaId);

        // Filter berdasarkan kelas jika dipilih
        $kelasFilter = $request ? $request->input('kelas') : null;
        if ($kelasFilter) {
            $query->where('tb_nilai.kelas', $kelasFilter);
        }

        // Filter berdasarkan semester jika dipilih
        $semesterFilter = $request ? $request->input('semester') : null;
        if ($semesterFilter) {
            $query->where('tb_nilai.semester', $semesterFilter);
        }

        // Order by dengan null handling
        $query->orderByRaw('COALESCE(tb_nilai.kelas, 0) ASC')
              ->orderByRaw('COALESCE(tb_nilai.semester, \'\') ASC')
              ->orderBy('tb_mapel.id_mapel', 'asc');

        $mapelnilai = $query->get();

        // Ambil semua kelas yang pernah diikuti siswa (dari semua nilai)
        $semuaKelasSiswa = DB::table('tb_nilai')
            ->where('nis', $siswaId)
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->select('kelas')
            ->distinct()
            ->pluck('kelas')
            ->filter()
            ->toArray();

        // Ambil daftar kelas dan semester yang pernah diikuti siswa (hanya yang valid)
        $riwayatKelasSemester = DB::table('tb_nilai')
            ->where('nis', $siswaId)
            ->whereNotNull('kelas')
            ->whereNotNull('semester')
            ->where('kelas', '!=', '')
            ->where('semester', '!=', '')
            ->select('kelas', 'semester')
            ->distinct()
            ->orderBy('kelas', 'asc')
            ->orderBy('semester', 'asc')
            ->get();

        // Ambil data siswa untuk mendapatkan kelas saat ini
        $siswaData = Siswa::find($siswaId);
        if ($siswaData && $siswaData->kelas && !in_array($siswaData->kelas, $semuaKelasSiswa)) {
            // Tambahkan kelas saat ini jika belum ada di daftar
            $semuaKelasSiswa[] = $siswaData->kelas;
        }

        // Ambil nama kelas untuk semua kelas yang pernah diikuti siswa
        $kelasList = collect();
        if (!empty($semuaKelasSiswa)) {
            $kelasList = Kelas::whereIn('id_kelas', $semuaKelasSiswa)->get()->keyBy('id_kelas');
        }
        
        $mapel = $this->mapel->all();
        return view('nilai.siswa_nilai', compact('mapel', 'mapelnilai', 'riwayatKelasSemester', 'kelasList', 'kelasFilter', 'semesterFilter', 'semuaKelasSiswa'));
    }

    /**
     * Tampilkan pilihan kelas dan semester untuk siswa melihat raport
     */
    public function selectRaportSiswa($id)
    {
        $user = Auth::user();
        
        // Pastikan hanya siswa yang bisa akses
        if ($user->role !== 'siswa') {
            return redirect()->route('dashboard')->with('error', 'Akses ditolak.');
        }
        
        // Validasi: pastikan siswa hanya bisa melihat raport mereka sendiri
        $siswaId = $user->reference_id ?? null;
        if (!$siswaId || $siswaId != $id) {
            return redirect('/dashboard')->with('error', 'Anda tidak memiliki izin untuk melihat raport siswa lain.');
        }
        
        // Ambil data siswa
        $siswa = Siswa::find($id);
        if (!$siswa) {
            return redirect('/raport')->with('error', 'Data siswa tidak ditemukan.');
        }
        
        // Ambil riwayat detail dari tabel tb_riwayat_kelas_semester jika ada (untuk tabel riwayat)
        $riwayatDetail = collect();
        try {
            $riwayatDetail = \App\Models\RiwayatKelasSemester::where('id_siswa', $id)
                ->with('kelas')
                ->orderBy('tanggal_mulai', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();
        } catch (\Exception $e) {
            // Jika tabel belum ada, kosongkan
        }
        
        // Ambil kelas saat ini
        $kelasSaatIni = $siswa->kelas;
        $semesterSaatIni = $siswa->semester ?? 'Ganjil';
        
        // SELALU ambil riwayat kelas dan semester dari tb_nilai, tb_absensi, dan tb_ekskul
        // untuk memastikan semua kelas lama muncul
        // Ambil SEMUA kombinasi kelas/semester yang pernah ada nilai (termasuk yang NULL)
        $riwayatDariNilai = DB::table('tb_nilai')
            ->where('nis', $id)
            ->select('kelas', 'semester')
            ->distinct()
            ->get();
        
        // Ambil juga dari tb_absensi
        $riwayatDariAbsensi = DB::table('tb_absensi')
            ->where('nis', $id)
            ->select('kelas', 'semester')
            ->distinct()
            ->get();
        
        // Ambil juga dari tb_ekskul
        $riwayatDariEkskul = DB::table('tb_ekskul')
            ->where('nis', $id)
            ->select('kelas', 'semester')
            ->distinct()
            ->get();
        
        // Gabungkan semua riwayat
        $riwayatDariNilai = $riwayatDariNilai->merge($riwayatDariAbsensi)->merge($riwayatDariEkskul)->unique(function($item) {
            return ($item->kelas ?? '') . '-' . ($item->semester ?? '');
        });
        
        $riwayatKelasSemester = collect();
        $kelasYangSudahDiproses = [];
        
        // Proses data dari tb_nilai
        foreach ($riwayatDariNilai as $item) {
            $kelasNilai = $item->kelas;
            $semesterNilai = $item->semester;
            
            // JANGAN ubah kelas NULL menjadi kelas saat ini
            // Kelas NULL berarti data lama yang tidak memiliki informasi kelas
            // Kita akan skip data dengan kelas NULL karena tidak bisa ditentukan kelasnya
            if (empty($kelasNilai) || $kelasNilai == '' || $kelasNilai == null) {
                // Skip data dengan kelas NULL, karena tidak bisa ditentukan kelasnya
                continue;
            }
            
            // Konversi ke integer untuk konsistensi
            $kelasNilai = (int)$kelasNilai;
            
            // Jika semester NULL atau kosong, tambahkan untuk kedua semester
            if (empty($semesterNilai) || $semesterNilai == '' || $semesterNilai == null) {
                // Tambahkan untuk semester Ganjil dan Genap
                $keyGanjil = $kelasNilai . '-Ganjil';
                $keyGenap = $kelasNilai . '-Genap';
                
                if (!in_array($keyGanjil, $kelasYangSudahDiproses)) {
                    $riwayatKelasSemester->push((object)[
                        'kelas' => $kelasNilai,
                        'semester' => 'Ganjil'
                    ]);
                    $kelasYangSudahDiproses[] = $keyGanjil;
                }
                
                if (!in_array($keyGenap, $kelasYangSudahDiproses)) {
                    $riwayatKelasSemester->push((object)[
                        'kelas' => $kelasNilai,
                        'semester' => 'Genap'
                    ]);
                    $kelasYangSudahDiproses[] = $keyGenap;
                }
            } else {
                // Jika semester ada, gunakan semester tersebut
                $key = $kelasNilai . '-' . $semesterNilai;
                if (!in_array($key, $kelasYangSudahDiproses)) {
                    $riwayatKelasSemester->push((object)[
                        'kelas' => $kelasNilai,
                        'semester' => $semesterNilai
                    ]);
                    $kelasYangSudahDiproses[] = $key;
                }
            }
        }
        
        // Ambil semua kelas yang pernah diikuti siswa dari tb_nilai, tb_absensi, dan tb_ekskul
        // Ini memastikan semua kelas lama muncul meskipun tidak ada di tb_nilai
        $semuaKelasDariNilai = DB::table('tb_nilai')
            ->where('nis', $id)
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->select('kelas')
            ->distinct()
            ->pluck('kelas')
            ->map(function($kelas) {
                return (int)$kelas;
            })
            ->filter(function($kelas) {
                return !empty($kelas) && $kelas > 0;
            })
            ->toArray();
        
        // Ambil juga dari tb_absensi
        $kelasDariAbsensi = DB::table('tb_absensi')
            ->where('nis', $id)
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->select('kelas')
            ->distinct()
            ->pluck('kelas')
            ->map(function($kelas) {
                return (int)$kelas;
            })
            ->filter(function($kelas) {
                return $kelas > 0;
            })
            ->toArray();
        
        // Ambil juga dari tb_ekskul
        $kelasDariEkskul = DB::table('tb_ekskul')
            ->where('nis', $id)
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->select('kelas')
            ->distinct()
            ->pluck('kelas')
            ->map(function($kelas) {
                return (int)$kelas;
            })
            ->filter(function($kelas) {
                return $kelas > 0;
            })
            ->toArray();
        
        // Gabungkan semua kelas
        $semuaKelasDariNilai = array_unique(array_merge($semuaKelasDariNilai, $kelasDariAbsensi, $kelasDariEkskul));
        
        // Untuk setiap kelas yang pernah diikuti, pastikan ada minimal kombinasi kelas/semester
        // TAPI jangan tambahkan kelas saat ini di sini (akan ditambahkan nanti dengan semester yang tepat)
        foreach ($semuaKelasDariNilai as $kelasId) {
            if ($kelasId && $kelasId > 0) {
                // Skip jika ini adalah kelas saat ini (akan ditambahkan nanti dengan semester yang tepat)
                if ($kelasId == $kelasSaatIni) {
                    continue;
                }
                
                // Cek apakah kelas ini sudah ada di riwayat
                $sudahAdaKelas = $riwayatKelasSemester->contains(function ($item) use ($kelasId) {
                    return (int)$item->kelas == (int)$kelasId;
                });
                
                if (!$sudahAdaKelas) {
                    // Tambahkan dengan semester Ganjil dan Genap
                    $keyGanjil = $kelasId . '-Ganjil';
                    $keyGenap = $kelasId . '-Genap';
                    
                    if (!in_array($keyGanjil, $kelasYangSudahDiproses)) {
                        $riwayatKelasSemester->push((object)[
                            'kelas' => (int)$kelasId,
                            'semester' => 'Ganjil'
                        ]);
                        $kelasYangSudahDiproses[] = $keyGanjil;
                    }
                    
                    if (!in_array($keyGenap, $kelasYangSudahDiproses)) {
                        $riwayatKelasSemester->push((object)[
                            'kelas' => (int)$kelasId,
                            'semester' => 'Genap'
                        ]);
                        $kelasYangSudahDiproses[] = $keyGenap;
                    }
                }
            }
        }
        
        // Tambahkan kelas dan semester saat ini jika belum ada di riwayat
        // Pastikan kelas saat ini hanya ditambahkan jika benar-benar belum ada
        if ($kelasSaatIni && $kelasSaatIni > 0) {
            $keySaatIni = $kelasSaatIni . '-' . $semesterSaatIni;
            $sudahAda = in_array($keySaatIni, $kelasYangSudahDiproses);
            
            // Cek juga apakah sudah ada di collection
            $sudahAdaDiCollection = $riwayatKelasSemester->contains(function ($item) use ($kelasSaatIni, $semesterSaatIni) {
                return (int)$item->kelas == (int)$kelasSaatIni && $item->semester == $semesterSaatIni;
            });
            
            if (!$sudahAda && !$sudahAdaDiCollection) {
                $riwayatKelasSemester->push((object)[
                    'kelas' => (int)$kelasSaatIni,
                    'semester' => $semesterSaatIni
                ]);
                $kelasYangSudahDiproses[] = $keySaatIni;
            }
        }
        
        // Hapus duplikasi dan sort ulang berdasarkan kelas dan semester
        $riwayatKelasSemester = $riwayatKelasSemester->unique(function ($item) {
            return (int)$item->kelas . '-' . $item->semester;
        })->sortBy(function($item) {
            // Sort berdasarkan kelas (numerik) kemudian semester
            $semesterOrder = $item->semester == 'Ganjil' ? 1 : 2;
            return [(int)$item->kelas, $semesterOrder];
        })->values();
        
        // Ambil semua kelas yang pernah diikuti siswa (untuk dropdown form)
        // Ambil dari tb_nilai untuk memastikan semua kelas yang pernah ada nilai
        $semuaKelasSiswa = DB::table('tb_nilai')
            ->where('nis', $id)
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->select('kelas')
            ->distinct()
            ->pluck('kelas')
            ->filter()
            ->toArray();
        
        // Tambahkan kelas saat ini jika belum ada
        $kelasSaatIni = $siswa->kelas;
        if ($kelasSaatIni && !in_array($kelasSaatIni, $semuaKelasSiswa)) {
            $semuaKelasSiswa[] = $kelasSaatIni;
        }
        
        // Ambil nama kelas untuk semua kelas yang pernah diikuti siswa (untuk dropdown)
        $kelasList = collect();
        if (!empty($semuaKelasSiswa)) {
            $kelasList = Kelas::whereIn('id_kelas', $semuaKelasSiswa)
                ->orderBy('kelas', 'asc')
                ->orderBy('namakelas', 'asc')
                ->get()
                ->keyBy('id_kelas');
        }
        
        $semesterSaatIni = $siswa->semester ?? 'Ganjil';
        
        return view('raport.select_kelas_semester_siswa', compact('siswa', 'riwayatKelasSemester', 'riwayatDetail', 'kelasList', 'kelasSaatIni', 'semesterSaatIni'));
    }

    /**
     * Tampilkan raport untuk siswa
     */
    public function printRaport($id, Request $request)
    {
        $user = Auth::user();
        
        // Pastikan hanya siswa yang bisa akses
        if ($user->role !== 'siswa') {
            return redirect()->route('dashboard')->with('error', 'Akses ditolak.');
        }
        
        // Validasi: pastikan siswa hanya bisa melihat raport mereka sendiri
        $siswaId = $user->reference_id ?? null;
        if (!$siswaId || $siswaId != $id) {
            return redirect('/dashboard')->with('error', 'Anda tidak memiliki izin untuk melihat raport siswa lain.');
        }
        
        // Ambil kelas dan semester dari request (jika ada)
        $kelasDipilih = $request->input('kelas');
        $semesterDipilih = $request->input('semester');
        
        // Ambil data siswa dengan kelas - ambil langsung dari database untuk memastikan data terbaru
        $siswaData = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
            ->select('siswa.*','kelas.*','kelas.id_kelas as kelas_id_kelas')
            ->where('siswa.id_siswa','=',"$id")
            ->first();
        
        // Jika tidak ditemukan, redirect
        if (!$siswaData) {
            return redirect('/raport')->with('error', 'Data siswa tidak ditemukan.');
        }
        
        // Tentukan kelas dan semester yang akan digunakan
        // Gunakan id_kelas dari join (sama seperti walikelas) untuk konsistensi
        $kelasSaatIni = (int)($siswaData->kelas_id_kelas ?? $siswaData->id_kelas ?? $siswaData->kelas ?? 0);
        $semesterSaatIni = $siswaData->semester ?? $siswaData['semester'] ?? 'Ganjil';
        
        // Jika kelas dipilih, gunakan kelas yang dipilih, jika tidak gunakan kelas saat ini
        $kelasSiswa = $kelasDipilih ? (int)$kelasDipilih : $kelasSaatIni;
        $semesterSiswa = $semesterDipilih ?? $semesterSaatIni;
        
        // Tentukan apakah ini raport kelas/semester saat ini atau kelas/semester lama
        // Untuk raport kelas/semester saat ini, pastikan:
        // 1. Tidak ada kelas yang dipilih ATAU kelas yang dipilih sama dengan kelas saat ini
        // 2. Tidak ada semester yang dipilih ATAU semester yang dipilih sama dengan semester saat ini
        $isRaportKelasSaatIni = (!$kelasDipilih || $kelasSiswa == $kelasSaatIni) && 
                                (!$semesterDipilih || $semesterSiswa == $semesterSaatIni);
        
        // Ambil data historis dari nilai pertama di kelas/semester yang dipilih (jika bukan kelas/semester saat ini)
        $nilaiPertama = null;
        if (!$isRaportKelasSaatIni) {
            $nilaiPertama = Nilai::where('nis', $id)
                ->where('kelas', $kelasSiswa)
                ->where('semester', $semesterSiswa)
                ->first();
        }
        
        // Tentukan tanggal raport berdasarkan kelas/semester yang dipilih
        $tanggalRaportHistoris = null;
        
        // Jika melihat raport kelas/semester saat ini, SELALU gunakan data siswa saat ini
        // Jika melihat raport kelas/semester lama, gunakan data historis dari nilai
        if ($isRaportKelasSaatIni) {
            $semesterDariNilai = $semesterSaatIni;
            $programKeahlianDariNilai = $siswaData->program_keahlian ?? null;
            $keahlianDariNilai = $siswaData->keahlian ?? '-';
            $tahunPelajaranDariNilai = $siswaData->tahun_pelajaran ?? '2025/2026';
            $tanggalRaportHistoris = $siswaData->tanggal_raport ?? null;
            
            // Jika keahlian masih '-', coba ambil ulang dari database
            if ($keahlianDariNilai == '-' || empty($keahlianDariNilai)) {
                $siswaRefresh = Siswa::find($id);
                if ($siswaRefresh) {
                    $keahlianDariNilai = $siswaRefresh->keahlian ?? '-';
                    $programKeahlianDariNilai = $siswaRefresh->program_keahlian ?? null;
                    $tahunPelajaranDariNilai = $siswaRefresh->tahun_pelajaran ?? '2025/2026';
                    $tanggalRaportHistoris = $siswaRefresh->tanggal_raport ?? $tanggalRaportHistoris;
                }
            }
            
            // Simpan tanggal raport kelas saat ini ke riwayat aktif di database
            // Ini memastikan tanggal raport tersimpan untuk digunakan saat siswa pindah kelas
            if ($tanggalRaportHistoris) {
                try {
                    $riwayatAktif = \App\Models\RiwayatKelasSemester::where('id_siswa', $id)
                        ->where('id_kelas', $kelasSaatIni)
                        ->where('semester', $semesterSaatIni)
                        ->where('status', 'aktif')
                        ->first();
                    
                    if ($riwayatAktif) {
                        // Update tanggal raport jika riwayat aktif sudah ada
                        $riwayatAktif->update([
                            'tanggal_raport' => $tanggalRaportHistoris
                        ]);
                    } else {
                        // Buat riwayat aktif jika belum ada
                        \App\Models\RiwayatKelasSemester::create([
                            'id_siswa' => $id,
                            'id_kelas' => $kelasSaatIni,
                            'semester' => $semesterSaatIni,
                            'tahun_pelajaran' => $tahunPelajaranDariNilai ?? null,
                            'tanggal_mulai' => now()->format('Y-m-d'),
                            'tanggal_raport' => $tanggalRaportHistoris,
                            'status' => 'aktif',
                            'keterangan' => 'Riwayat dari akses raport'
                        ]);
                    }
                } catch (\Exception $e) {
                    // Jika error, lanjutkan tanpa mengganggu proses
                }
            }
        } else {
            // Gunakan data historis dari nilai untuk raport kelas lama
            if ($nilaiPertama) {
                $semesterDariNilai = $nilaiPertama->semester ?? $semesterSiswa;
                $programKeahlianDariNilai = $nilaiPertama->program_keahlian ?? null;
                $keahlianDariNilai = $nilaiPertama->keahlian ?? '-';
                $tahunPelajaranDariNilai = $nilaiPertama->tahun_pelajaran ?? '2025/2026';
                
                // Untuk kelas lama, ambil tanggal raport dari riwayat kelas semester di database
                // Prioritas 1: Ambil tanggal_raport yang tersimpan di riwayat (tanggal raport sebelum pindah kelas)
                try {
                    // Cari riwayat dengan status 'selesai' untuk kelas lama
                    // Ini adalah riwayat yang sudah ditutup saat siswa pindah kelas
                    $riwayatKelas = \App\Models\RiwayatKelasSemester::where('id_siswa', $id)
                        ->where('id_kelas', $kelasSiswa)
                        ->where('semester', $semesterSiswa)
                        ->where('status', 'selesai') // Pastikan ini adalah riwayat kelas lama yang sudah selesai
                        ->orderBy('created_at', 'desc') // Ambil yang terbaru jika ada duplikasi
                        ->first();
                    
                    // Jika tidak ditemukan dengan status selesai, coba tanpa filter status
                    // (untuk backward compatibility dengan data lama)
                    if (!$riwayatKelas) {
                        $riwayatKelas = \App\Models\RiwayatKelasSemester::where('id_siswa', $id)
                            ->where('id_kelas', $kelasSiswa)
                            ->where('semester', $semesterSiswa)
                            ->orderBy('created_at', 'desc')
                            ->first();
                    }
                    
                    // Jika masih tidak ditemukan, coba cari berdasarkan kelas saja (tanpa filter semester)
                    // Ini untuk menangani kasus dimana semester mungkin berbeda
                    if (!$riwayatKelas) {
                        $riwayatKelas = \App\Models\RiwayatKelasSemester::where('id_siswa', $id)
                            ->where('id_kelas', $kelasSiswa)
                            ->where('status', 'selesai')
                            ->orderBy('created_at', 'desc')
                            ->first();
                    }
                    
                    if ($riwayatKelas && $riwayatKelas->tanggal_raport) {
                        // Gunakan tanggal raport yang tersimpan di database (tanggal raport sebelum pindah kelas)
                        $tanggalRaportHistoris = $riwayatKelas->tanggal_raport;
                    }
                } catch (\Exception $e) {
                    // Jika tabel belum ada atau error, lanjutkan ke metode lain
                }
                
                // Prioritas 2: Jika tidak ada tanggal_raport di riwayat, hitung berdasarkan tahun pelajaran dan semester
                // INI ADALAH FALLBACK YANG WAJIB untuk kelas lama, JANGAN gunakan tanggal raport kelas saat ini
                if (!$tanggalRaportHistoris) {
                    $tahunPelajaran = $tahunPelajaranDariNilai ?? '2025/2026';
                    $tahunArray = explode('/', $tahunPelajaran);
                    if (count($tahunArray) == 2) {
                        if ($semesterSiswa == 'Ganjil') {
                            // Semester Ganjil: akhir Desember tahun pertama (mis. 2024/2025 → 31 Des 2024)
                            $tanggalRaportHistoris = $tahunArray[0] . '-12-31';
                        } else {
                            // Semester Genap: akhir Juni tahun kedua (mis. 2024/2025 → 30 Jun 2025)
                            $tanggalRaportHistoris = $tahunArray[1] . '-06-30';
                        }
                    }
                }
                
                // Prioritas 3: Jika masih belum ada, gunakan created_at atau updated_at dari nilai
                // INI ADALAH FALLBACK TAMBAHAN untuk kelas lama
                if (!$tanggalRaportHistoris) {
                    if ($nilaiPertama->created_at) {
                        $tanggalCreated = strtotime($nilaiPertama->created_at);
                        $tahunCreated = date('Y', $tanggalCreated);
                        if ($semesterSiswa == 'Ganjil') {
                            // Semester Ganjil: akhir Desember tahun yang sama
                            $tanggalRaportHistoris = $tahunCreated . '-12-31';
                        } else {
                            // Semester Genap: akhir Juni tahun berikutnya
                            $tahunBerikutnya = $tahunCreated + 1;
                            $tanggalRaportHistoris = $tahunBerikutnya . '-06-30';
                        }
                    } elseif ($nilaiPertama->updated_at) {
                        $tanggalUpdated = strtotime($nilaiPertama->updated_at);
                        $tahunUpdated = date('Y', $tanggalUpdated);
                        if ($semesterSiswa == 'Ganjil') {
                            $tanggalRaportHistoris = $tahunUpdated . '-12-31';
                        } else {
                            $tahunBerikutnya = $tahunUpdated + 1;
                            $tanggalRaportHistoris = $tahunBerikutnya . '-06-30';
                        }
                    }
                }
                
                // Pastikan tanggal raport historis selalu ada untuk kelas lama
                // JANGAN gunakan tanggal raport kelas saat ini sebagai fallback
                if (!$tanggalRaportHistoris) {
                    // Fallback terakhir: gunakan tanggal default berdasarkan semester saat ini
                    $tahunSekarang = date('Y');
                    if ($semesterSiswa == 'Ganjil') {
                        $tanggalRaportHistoris = ($tahunSekarang - 1) . '-12-31';
                    } else {
                        $tanggalRaportHistoris = $tahunSekarang . '-06-30';
                    }
                }
            } else {
                // Jika tidak ada nilai, coba ambil tanggal raport dari riwayat terlebih dahulu
                // JANGAN gunakan tanggal raport kelas saat ini
                try {
                    // Cari riwayat untuk kelas lama
                    $riwayatKelas = \App\Models\RiwayatKelasSemester::where('id_siswa', $id)
                        ->where('id_kelas', $kelasSiswa)
                        ->where('semester', $semesterSiswa)
                        ->where('status', 'selesai')
                        ->orderBy('created_at', 'desc')
                        ->first();
                    
                    // Jika tidak ditemukan, coba tanpa filter status
                    if (!$riwayatKelas) {
                        $riwayatKelas = \App\Models\RiwayatKelasSemester::where('id_siswa', $id)
                            ->where('id_kelas', $kelasSiswa)
                            ->where('semester', $semesterSiswa)
                            ->orderBy('created_at', 'desc')
                            ->first();
                    }
                    
                    // Jika masih tidak ditemukan, coba berdasarkan kelas saja
                    if (!$riwayatKelas) {
                        $riwayatKelas = \App\Models\RiwayatKelasSemester::where('id_siswa', $id)
                            ->where('id_kelas', $kelasSiswa)
                            ->where('status', 'selesai')
                            ->orderBy('created_at', 'desc')
                            ->first();
                    }
                    
                    if ($riwayatKelas && $riwayatKelas->tanggal_raport) {
                        $tanggalRaportHistoris = $riwayatKelas->tanggal_raport;
                    }
                } catch (\Exception $e) {
                    // Jika error, lanjutkan ke perhitungan
                }
                
                $semesterDariNilai = $semesterSaatIni;
                $programKeahlianDariNilai = $siswaData->program_keahlian ?? null;
                $keahlianDariNilai = $siswaData->keahlian ?? '-';
                $tahunPelajaranDariNilai = $siswaData->tahun_pelajaran ?? '2025/2026';
                
                // Jika belum ada dari riwayat, hitung tanggal raport berdasarkan tahun pelajaran dan semester
                if (!$tanggalRaportHistoris) {
                    $tahunPelajaran = $tahunPelajaranDariNilai ?? '2025/2026';
                    $tahunArray = explode('/', $tahunPelajaran);
                    if (count($tahunArray) == 2) {
                        if ($semesterSiswa == 'Ganjil') {
                            $tanggalRaportHistoris = $tahunArray[0] . '-12-31';
                        } else {
                            $tanggalRaportHistoris = $tahunArray[1] . '-06-30';
                        }
                    } else {
                        // Fallback jika tahun pelajaran tidak valid
                        $tahunSekarang = date('Y');
                        if ($semesterSiswa == 'Ganjil') {
                            $tanggalRaportHistoris = ($tahunSekarang - 1) . '-12-31';
                        } else {
                            $tanggalRaportHistoris = $tahunSekarang . '-06-30';
                        }
                    }
                }
            }
        }
        
        // Update data siswa untuk ditampilkan di raport
        $kelasSiswaAktual = $siswaData->kelas_id_kelas ?? $siswaData->id_kelas ?? $siswaData->kelas ?? null;
        if ($kelasDipilih && $kelasDipilih != $kelasSiswaAktual) {
            // Ambil data kelas yang dipilih
            $kelasDipilihData = Kelas::find($kelasDipilih);
            if ($kelasDipilihData) {
                $siswaData->namakelas = $kelasDipilihData->namakelas;
                $siswaData->kelas_id_kelas = $kelasDipilihData->id_kelas;
                $siswaData->id_kelas = $kelasDipilihData->id_kelas;
            }
        }
        
        // Gunakan data historis dari kelas/semester yang dipilih
        $siswaData->semester = $semesterDariNilai;
        $siswaData->program_keahlian = $programKeahlianDariNilai;
        $siswaData->keahlian = $keahlianDariNilai;
        $siswaData->tahun_pelajaran = $tahunPelajaranDariNilai;
        
        // Convert ke array untuk memastikan data bisa diakses sebagai array di view
        $siswaDataArray = [
            'id_siswa' => $siswaData->id_siswa ?? $siswaData['id_siswa'] ?? null,
            'nis' => $siswaData->nis ?? $siswaData['nis'] ?? null,
            'nama' => $siswaData->nama ?? $siswaData['nama'] ?? null,
            'kelas' => $siswaData->kelas ?? $siswaData['kelas'] ?? null,
            'fase' => $siswaData->fase ?? $siswaData['fase'] ?? null,
            'namakelas' => $siswaData->namakelas ?? $siswaData['namakelas'] ?? null,
            'id_kelas' => $siswaData->kelas_id_kelas ?? $siswaData->id_kelas ?? $siswaData->kelas ?? null,
            'semester' => $semesterDariNilai,
            'program_keahlian' => $programKeahlianDariNilai ?? null,
            'keahlian' => $keahlianDariNilai ?? '-',
            'tahun_pelajaran' => $tahunPelajaranDariNilai ?? '2025/2026',
            'tanggal_raport' => $isRaportKelasSaatIni 
                ? ($tanggalRaportHistoris ?? $siswaData->tanggal_raport ?? $siswaData['tanggal_raport'] ?? null)
                : $tanggalRaportHistoris, // Untuk kelas lama, SELALU gunakan tanggal raport historis, JANGAN gunakan tanggal raport kelas saat ini
        ];
        
        // Convert single result to collection untuk compatibility dengan view
        $walas = collect([$siswaDataArray]);
        
        // Ambil walas yang sesuai dengan kelas yang dipilih
        $idKelasSiswa = $siswaData->kelas_id_kelas ?? $siswaData->id_kelas ?? $siswaData->kelas ?? null;
        $walikelas = Walas::where('id_kelas', $idKelasSiswa)->first();
        
        // Jika tidak ada walas untuk kelas ini, ambil walas pertama (fallback)
        if (!$walikelas) {
            $walikelas = Walas::where('id_kelas', '>', 0)->first();
        }

        // Query nilai untuk siswa - filter berdasarkan kelas yang dipilih
        $queryMapelnilai = DB::table('tb_nilai')
            ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
            ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
            ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
            ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
            ->where('tb_nilai.nis','=',"$id")
            ->where('tb_mapel.jenis_mapel','=','UMUM');
        
        // Filter berdasarkan kelas dan semester yang dipilih
        if ($isRaportKelasSaatIni) {
            // Untuk kelas saat ini, HANYA tampilkan nilai kelas saat ini
            // Filter ketat: hanya ambil data dengan kelas dan semester saat ini
            $queryMapelnilai->where(function($q) use ($kelasSaatIni, $semesterSaatIni) {
                // Prioritas 1: Data dengan kelas dan semester saat ini
                $q->where(function($subQ) use ($kelasSaatIni, $semesterSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->where('tb_nilai.semester', $semesterSaatIni);
                })
                // Prioritas 2: Data dengan kelas saat ini tapi semester NULL (untuk data lama yang belum lengkap)
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->whereNull('tb_nilai.semester');
                })
                // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas saat ini (untuk data lama)
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSaatIni);
                });
            });
        } else {
            // Untuk kelas lama, filter berdasarkan kelas dan semester yang dipilih
            $queryMapelnilai->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                // Prioritas 1: Data dengan kelas dan semester yang dipilih
                $q->where(function($subQ) use ($kelasSiswa, $semesterSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->where('tb_nilai.semester', $semesterSiswa);
                })
                // Prioritas 2: Data dengan kelas yang dipilih tapi semester NULL
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->whereNull('tb_nilai.semester');
                })
                // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        }
        
        $mapelnilai = $queryMapelnilai->orderBy('tb_mapel.urutan_mapel', 'asc')
            ->get()
            ->map(function($item) {
                return (array) $item;
            })
            ->toArray();

        // Query untuk MULOK
        $queryMulok = DB::table('tb_nilai')
            ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
            ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
            ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
            ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
            ->where('tb_nilai.nis','=',"$id")
            ->where('tb_mapel.jenis_mapel','=','MULOK');
        
        // Filter berdasarkan kelas dan semester yang dipilih
        if ($isRaportKelasSaatIni) {
            // Untuk kelas saat ini, HANYA tampilkan nilai kelas saat ini
            $queryMulok->where(function($q) use ($kelasSaatIni, $semesterSaatIni) {
                $q->where(function($subQ) use ($kelasSaatIni, $semesterSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->where('tb_nilai.semester', $semesterSaatIni);
                })
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->whereNull('tb_nilai.semester');
                })
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSaatIni);
                });
            });
        } else {
            $queryMulok->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                $q->where(function($subQ) use ($kelasSiswa, $semesterSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->where('tb_nilai.semester', $semesterSiswa);
                })
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->whereNull('tb_nilai.semester');
                })
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        }
        
        $mulok = $queryMulok->get()
            ->map(function($item) {
                return (array) $item;
            })
            ->toArray();

        // Query untuk MAPIL
        $queryPilihan = DB::table('tb_nilai')
            ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
            ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
            ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
            ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
            ->where('tb_nilai.nis','=',"$id")
            ->where('tb_mapel.jenis_mapel','=','MAPIL');
        
        // Filter berdasarkan kelas dan semester yang dipilih
        if ($isRaportKelasSaatIni) {
            // Untuk kelas saat ini, HANYA tampilkan nilai kelas saat ini
            $queryPilihan->where(function($q) use ($kelasSaatIni, $semesterSaatIni) {
                $q->where(function($subQ) use ($kelasSaatIni, $semesterSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->where('tb_nilai.semester', $semesterSaatIni);
                })
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->whereNull('tb_nilai.semester');
                })
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSaatIni);
                });
            });
        } else {
            $queryPilihan->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                $q->where(function($subQ) use ($kelasSiswa, $semesterSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->where('tb_nilai.semester', $semesterSiswa);
                })
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->whereNull('tb_nilai.semester');
                })
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        }
        
        $pilihan = $queryPilihan->get()
            ->map(function($item) {
                return (array) $item;
            })
            ->toArray();

        // Query untuk JURUSAN
        $queryMapeljur = DB::table('tb_nilai')
            ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
            ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
            ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
            ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
            ->where('tb_nilai.nis','=',"$id")
            ->where('tb_mapel.jenis_mapel','=','JURUSAN');
        
        // Filter berdasarkan kelas dan semester yang dipilih
        if ($isRaportKelasSaatIni) {
            // Untuk kelas saat ini, HANYA tampilkan nilai kelas saat ini
            $queryMapeljur->where(function($q) use ($kelasSaatIni, $semesterSaatIni) {
                $q->where(function($subQ) use ($kelasSaatIni, $semesterSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->where('tb_nilai.semester', $semesterSaatIni);
                })
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->whereNull('tb_nilai.semester');
                })
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSaatIni);
                });
            });
        } else {
            $queryMapeljur->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                $q->where(function($subQ) use ($kelasSiswa, $semesterSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->where('tb_nilai.semester', $semesterSiswa);
                })
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->whereNull('tb_nilai.semester');
                })
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        }
        
        $mapeljur = $queryMapeljur->orderBy('tb_mapel.urutan_mapel', 'asc')
            ->get()
            ->map(function($item) {
                return (array) $item;
            })
            ->toArray();

        // Query untuk PKK
        $queryMapelpkk = DB::table('tb_nilai')
            ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
            ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
            ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
            ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
            ->where('tb_nilai.nis','=',"$id")
            ->where('tb_mapel.jenis_mapel','=','PKK');
        
        // Filter berdasarkan kelas dan semester yang dipilih
        if ($isRaportKelasSaatIni) {
            // Untuk kelas saat ini, HANYA tampilkan nilai kelas saat ini
            $queryMapelpkk->where(function($q) use ($kelasSaatIni, $semesterSaatIni) {
                $q->where(function($subQ) use ($kelasSaatIni, $semesterSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->where('tb_nilai.semester', $semesterSaatIni);
                })
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->whereNull('tb_nilai.semester');
                })
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSaatIni);
                });
            });
        } else {
            $queryMapelpkk->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                $q->where(function($subQ) use ($kelasSiswa, $semesterSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->where('tb_nilai.semester', $semesterSiswa);
                })
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->whereNull('tb_nilai.semester');
                })
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        }
        
        $mapelpkk = $queryMapelpkk->get()
            ->map(function($item) {
                return (array) $item;
            })
            ->toArray();
        
        // Query untuk PKL
        $queryMapelpkl = DB::table('tb_nilai')
            ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
            ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
            ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
            ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
            ->where('tb_nilai.nis','=',"$id")
            ->where('tb_mapel.jenis_mapel','=','PKL');
        
        // Filter berdasarkan kelas dan semester yang dipilih
        if ($isRaportKelasSaatIni) {
            // Untuk kelas saat ini, HANYA tampilkan nilai kelas saat ini
            $queryMapelpkl->where(function($q) use ($kelasSaatIni, $semesterSaatIni) {
                $q->where(function($subQ) use ($kelasSaatIni, $semesterSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->where('tb_nilai.semester', $semesterSaatIni);
                })
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->where('tb_nilai.kelas', $kelasSaatIni)
                         ->whereNull('tb_nilai.semester');
                })
                ->orWhere(function($subQ) use ($kelasSaatIni) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSaatIni);
                });
            });
        } else {
            $queryMapelpkl->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                $q->where(function($subQ) use ($kelasSiswa, $semesterSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->where('tb_nilai.semester', $semesterSiswa);
                })
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->where('tb_nilai.kelas', $kelasSiswa)
                         ->whereNull('tb_nilai.semester');
                })
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        }
        
        $mapelpkl = $queryMapelpkl->get()
            ->map(function($item) {
                return (array) $item;
            })
            ->toArray();

        // Query ekskul dan absen untuk siswa - filter berdasarkan kelas yang dipilih
        if ($isRaportKelasSaatIni) {
            // Untuk kelas saat ini, gunakan filter yang lebih fleksibel
            // Untuk kelas saat ini, HANYA tampilkan ekskul dan absen kelas saat ini
            $ekskul = DB::table('tb_ekskul')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_ekskul.nis')
                ->leftJoin('kelas', function($join) {
                    $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_ekskul.kelas, siswa.kelas)'));
                })
                ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas', 'tb_ekskul.*')
                ->where('tb_ekskul.nis', '=', $id)
                ->where(function($query) use ($kelasSaatIni, $semesterSaatIni) {
                    $query->where(function($q) use ($kelasSaatIni, $semesterSaatIni) {
                        $q->where('tb_ekskul.kelas', $kelasSaatIni)
                          ->where('tb_ekskul.semester', $semesterSaatIni);
                    })
                    ->orWhere(function($q) use ($kelasSaatIni) {
                        $q->where('tb_ekskul.kelas', $kelasSaatIni)
                          ->whereNull('tb_ekskul.semester');
                    })
                    ->orWhere(function($q) use ($kelasSaatIni) {
                        $q->whereNull('tb_ekskul.kelas')
                          ->where('siswa.kelas', $kelasSaatIni);
                    });
                })
                ->get()
                ->map(function($item) {
                    return (array) $item;
                })
                ->toArray();

            $absen = DB::table('tb_absensi')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_absensi.nis')
                ->leftJoin('kelas', function($join) {
                    $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_absensi.kelas, siswa.kelas)'));
                })
                ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas', 'tb_absensi.*')
                ->where('tb_absensi.nis', '=', $id)
                ->where(function($query) use ($kelasSaatIni, $semesterSaatIni) {
                    $query->where(function($q) use ($kelasSaatIni, $semesterSaatIni) {
                        $q->where('tb_absensi.kelas', $kelasSaatIni)
                          ->where('tb_absensi.semester', $semesterSaatIni);
                    })
                    ->orWhere(function($q) use ($kelasSaatIni) {
                        $q->where('tb_absensi.kelas', $kelasSaatIni)
                          ->whereNull('tb_absensi.semester');
                    })
                    ->orWhere(function($q) use ($kelasSaatIni) {
                        $q->whereNull('tb_absensi.kelas')
                          ->where('siswa.kelas', $kelasSaatIni);
                    });
                })
                ->get()
                ->map(function($item) {
                    return (array) $item;
                })
                ->toArray();
        } else {
            // Untuk kelas lama, filter berdasarkan kelas dan semester yang dipilih
            $ekskul = DB::table('tb_ekskul')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_ekskul.nis')
                ->leftJoin('kelas', function($join) {
                    $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_ekskul.kelas, siswa.kelas)'));
                })
                ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas', 'tb_ekskul.*')
                ->where('tb_ekskul.nis', '=', $id)
                ->where(function($query) use ($kelasSiswa, $semesterSiswa) {
                    $query->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                        $q->where('tb_ekskul.kelas', $kelasSiswa)
                          ->where('tb_ekskul.semester', $semesterSiswa);
                    })->orWhere(function($q) use ($kelasSiswa) {
                        $q->whereNull('tb_ekskul.kelas')
                          ->where('siswa.kelas', $kelasSiswa);
                    });
                })
                ->get()
                ->map(function($item) {
                    return (array) $item;
                })
                ->toArray();

            $absen = DB::table('tb_absensi')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_absensi.nis')
                ->leftJoin('kelas', function($join) {
                    $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_absensi.kelas, siswa.kelas)'));
                })
                ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas', 'tb_absensi.*')
                ->where('tb_absensi.nis', '=', $id)
                ->where(function($query) use ($kelasSiswa, $semesterSiswa) {
                    $query->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                        $q->where('tb_absensi.kelas', $kelasSiswa)
                          ->where('tb_absensi.semester', $semesterSiswa);
                    })->orWhere(function($q) use ($kelasSiswa) {
                        $q->whereNull('tb_absensi.kelas')
                          ->where('siswa.kelas', $kelasSiswa);
                    });
                })
                ->get()
                ->map(function($item) {
                    return (array) $item;
                })
                ->toArray();
        }

        $guru = Walas::all();
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();

        // Pass walikelas ke view untuk memudahkan tampilan
        return view('raport.print',compact('walas', 'mapelnilai','mapeljur','absen','ekskul','guru','kelas','mulok','pilihan','mapelpkk','mapelpkl','walikelas'));
    }
}

