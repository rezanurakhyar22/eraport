<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Siswa;
use App\Models\Nilai;
use App\Models\Kelas;
use App\Models\Walas;
use App\Models\Mapel;
use App\Models\Absensi;
use App\Models\Ekskul;

use Maatwebsite\Excel\Facades\Excel;
use App\Imports\YourImportClass;
use App\Imports\YourImportAbsen;
use App\Imports\YourImportEkskul;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use ZipArchive;
use Illuminate\Support\Facades\Response;
use App\Http\Controllers\SiswaNilaiController;


class NilaiController extends Controller
{
    protected $siswa;
    protected $guru;
    protected $nilai;
    protected $mapel;
    protected $kelas;



    
    public function __construct(Siswa $siswa,Nilai $nilai,Mapel $mapel, Walas $guru,Kelas $kelas){
        $this->siswa = $siswa;
        $this->nilai = $nilai;
        $this->mapel = $mapel;
        $this->guru = $guru;
        $this->kelas = $kelas;




    }

    /**
     * Sembunyikan siswa alumni (status riwayat terakhir = selesai).
     */
    protected function applySiswaAktifFilter($query, string $siswaColumn = 'siswa.id_siswa')
    {
        return $query->whereRaw("
            COALESCE(
                (
                    SELECT r.status
                    FROM tb_riwayat_kelas_semester r
                    WHERE r.id_siswa = {$siswaColumn}
                    ORDER BY r.id DESC
                    LIMIT 1
                ),
                'aktif'
            ) != 'selesai'
        ");
    }

    public function index()
    {
        $user = Auth::user();
        
        // Untuk admin dan walikelas: tampilkan semua mapel
        // Untuk guru non-walikelas: hanya tampilkan mapel yang diajar
        if ($user->role === 'admin') {
            $mapel = $this->mapel->all();
        } elseif ($user->role === 'guru') {
            if ($user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: tampilkan semua mapel
                $mapel = $this->mapel->all();
            } else {
                // Guru non-walikelas: ambil mapel dari relasi tb_guru_mapel_kelas
                try {
                    $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                        ->with('mapel')
                        ->get();
                    
                    if ($guruMapelKelas->count() > 0) {
                        // Ambil unique id_mapel dari relasi
                        $mapelIds = $guruMapelKelas->pluck('id_mapel')->unique()->toArray();
                        $mapel = $this->mapel->whereIn('id_mapel', $mapelIds)->get();
                    } else {
                        // Fallback: cek id_mapel di tb_walas (untuk backward compatibility)
                        if ($user->id_mapel) {
                            $mapel = $this->mapel->where('id_mapel', $user->id_mapel)->get();
                        } else {
                            $mapel = collect([]); // Tidak ada mapel yang ditugaskan
                        }
                    }
                } catch (\Exception $e) {
                    // Jika tabel belum ada, gunakan fallback
                    if ($user->id_mapel) {
                        $mapel = $this->mapel->where('id_mapel', $user->id_mapel)->get();
                    } else {
                        $mapel = collect([]);
                    }
                }
            }
        } else {
            $mapel = $this->mapel->all();
        }
        
        // Ambil data kelas untuk dropdown (untuk admin dan guru non-walikelas)
        // Sertakan juga mapping kelas per mata pelajaran untuk JavaScript
        $kelasList = collect([]);
        $mapelKelasMapping = [];
        
        if ($user->role === 'admin') {
            // Admin: semua kelas
            $kelasList = $this->kelas->orderBy('kelas', 'asc')
                ->orderBy('namakelas', 'asc')
                ->get();
        } elseif ($user->role === 'guru' && (!$user->id_kelas || $user->id_kelas == 0)) {
            try {
                $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                    ->with(['kelas', 'mapel'])
                    ->get();
                
                if ($guruMapelKelas->count() > 0) {
                    // Ambil unique kelas dari relasi (untuk dropdown awal)
                    $kelasIds = $guruMapelKelas->pluck('id_kelas')->unique()->toArray();
                    $kelasList = $this->kelas->whereIn('id_kelas', $kelasIds)
                        ->orderBy('kelas', 'asc')
                        ->orderBy('namakelas', 'asc')
                        ->get();
                    
                    // Buat mapping mata pelajaran -> kelas untuk JavaScript
                    foreach ($guruMapelKelas as $item) {
                        $idMapel = $item->id_mapel;
                        $idKelas = $item->id_kelas;
                        $kelasData = $item->kelas;
                        
                        if (!isset($mapelKelasMapping[$idMapel])) {
                            $mapelKelasMapping[$idMapel] = [];
                        }
                        
                        if ($kelasData) {
                            $mapelKelasMapping[$idMapel][] = [
                                'id_kelas' => $idKelas,
                                'namakelas' => $kelasData->namakelas ?? 'Kelas ' . $idKelas
                            ];
                        }
                    }
                }
            } catch (\Exception $e) {
                // Jika tabel belum ada, kosongkan
            }
        }
        
        return view('nilai.index', compact('mapel', 'kelasList', 'mapelKelasMapping'));
    }

    public function create(Request $request)
    {
        $id_mapel = $request->input('id_mapel');
        $selectedKelas = $request->input('id_kelas'); // Parameter filter kelas
        
        if (!$id_mapel) {
            return redirect('/nilai')->with('error', 'Silakan pilih mata pelajaran terlebih dahulu.');
        }

        $mapel = $this->mapel->find($id_mapel);
        if (!$mapel) {
            return redirect('/nilai')->with('error', 'Mata pelajaran tidak ditemukan.');
        }

        $user = Auth::user();
        
        // Validasi: untuk guru non-walikelas, pastikan mapel yang dipilih sesuai dengan yang diajar
        if ($user->role === 'guru' && (!$user->id_kelas || $user->id_kelas == 0)) {
            $hasAccess = false;
            
            // Cek dari relasi tb_guru_mapel_kelas
            try {
                $hasAccess = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                    ->where('id_mapel', $id_mapel)
                    ->exists();
            } catch (\Exception $e) {
                // Jika tabel belum ada, gunakan fallback
            }
            
            // Fallback: cek id_mapel di tb_walas (untuk backward compatibility)
            if (!$hasAccess && $user->id_mapel) {
                $hasAccess = ($id_mapel == $user->id_mapel);
            }
            
            if (!$hasAccess) {
                return redirect('/nilai')->with('error', 'Anda tidak memiliki akses untuk input nilai mata pelajaran ini.');
            }
        }
        
        // Ambil daftar kelas untuk dropdown filter (hanya untuk guru non-walikelas)
        $kelasList = collect([]);
        if ($user->role === 'guru' && (!$user->id_kelas || $user->id_kelas == 0)) {
            try {
                $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                    ->where('id_mapel', $id_mapel)
                    ->with('kelas')
                    ->get();
                
                if ($guruMapelKelas->count() > 0) {
                    // Ambil unique kelas dari relasi
                    $kelasIds = $guruMapelKelas->pluck('id_kelas')->unique()->toArray();
                    $kelasList = $this->kelas->whereIn('id_kelas', $kelasIds)
                        ->orderBy('kelas', 'asc')
                        ->orderBy('namakelas', 'asc')
                        ->get();
                }
            } catch (\Exception $e) {
                // Jika tabel belum ada, kosongkan
            }
        }
        
        // Query siswa berdasarkan kelas
        $query = Siswa::join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
            ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas');
        
        // Filter berdasarkan kelas
        if ($user->role === 'admin') {
            // Admin: semua siswa
        } elseif ($user->role === 'guru') {
            if ($user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: hanya siswa di kelas mereka
                $query->where('kelas.id_kelas', $user->id_kelas);
            } else {
                // Guru non-walikelas: filter siswa berdasarkan kelas yang diajar untuk mapel ini
                try {
                    $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                        ->where('id_mapel', $id_mapel)
                        ->pluck('id_kelas')
                        ->unique()
                        ->toArray();
                    
                    if (!empty($guruMapelKelas)) {
                        // Jika ada filter kelas yang dipilih, validasi dan filter
                        if ($selectedKelas && $selectedKelas !== 'all' && $selectedKelas !== '') {
                            // Pastikan kelas yang dipilih adalah kelas yang diajar untuk mapel ini
                            if (in_array((int)$selectedKelas, array_map('intval', $guruMapelKelas), true)) {
                                // Filter siswa hanya dari kelas yang dipilih
                                $query->where('kelas.id_kelas', (int)$selectedKelas);
                            } else {
                                // Jika kelas tidak valid, gunakan semua kelas yang diajar
                                $query->whereIn('kelas.id_kelas', $guruMapelKelas);
                            }
                        } else {
                            // Jika tidak ada filter, tampilkan semua siswa dari kelas yang diajar
                            $query->whereIn('kelas.id_kelas', $guruMapelKelas);
                        }
                    } else {
                        // Jika tidak ada relasi, tampilkan semua siswa (fallback)
                    }
                } catch (\Exception $e) {
                    // Jika tabel belum ada, tampilkan semua siswa (fallback)
                }
            }
        }
        
        $mapelnilai = $query->orderBy('kelas.namakelas', 'asc')
            ->orderBy('siswa.nama', 'asc')
            ->get();

        if ($mapelnilai->isEmpty()) {
            $errorMsg = ($user->role === 'guru' && (!$user->id_kelas || $user->id_kelas == 0)) 
                ? 'Tidak ada data siswa yang ditemukan.' 
                : 'Tidak ada data siswa yang ditemukan untuk kelas Anda.';
            return redirect('/nilai')->with('error', $errorMsg);
        }

        return view('nilai.create', compact('mapel', 'mapelnilai', 'kelasList', 'selectedKelas'));
    }

    public function indexMapelDiajar()
    {
        $user = Auth::user();
        
        // Hanya untuk walikelas
        if ($user->role !== 'guru' || !$user->id_kelas || $user->id_kelas == 0) {
            return redirect('/nilai')->with('error', 'Akses ditolak. Menu ini hanya untuk walikelas.');
        }
        
        // Ambil mapel yang diajar oleh walikelas ini dari relasi tb_guru_mapel_kelas
        // (mapel yang diajar di kelas selain kelas walikelas mereka)
        $mapel = collect([]);
        $kelasList = collect([]);
        $mapelKelasMapping = [];
        
        try {
            $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                ->where('id_kelas', '!=', $user->id_kelas) // Exclude kelas walikelas mereka
                ->with(['kelas', 'mapel'])
                ->get();
            
            if ($guruMapelKelas->count() > 0) {
                // Ambil unique id_mapel dari relasi
                $mapelIds = $guruMapelKelas->pluck('id_mapel')->unique()->toArray();
                $mapel = $this->mapel->whereIn('id_mapel', $mapelIds)->get();
                
                // Ambil unique kelas dari relasi (untuk dropdown awal)
                $kelasIds = $guruMapelKelas->pluck('id_kelas')->unique()->toArray();
                $kelasList = $this->kelas->whereIn('id_kelas', $kelasIds)
                    ->orderBy('kelas', 'asc')
                    ->orderBy('namakelas', 'asc')
                    ->get();
                
                // Buat mapping mata pelajaran -> kelas untuk JavaScript
                foreach ($guruMapelKelas as $item) {
                    $idMapel = $item->id_mapel;
                    $idKelas = $item->id_kelas;
                    $kelasData = $item->kelas;
                    
                    if (!isset($mapelKelasMapping[$idMapel])) {
                        $mapelKelasMapping[$idMapel] = [];
                    }
                    
                    if ($kelasData) {
                        $mapelKelasMapping[$idMapel][] = [
                            'id_kelas' => $idKelas,
                            'namakelas' => $kelasData->namakelas ?? 'Kelas ' . $idKelas
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            // Jika tabel belum ada, kosongkan
        }
        
        return view('nilai.mapel_diajar', compact('mapel', 'kelasList', 'mapelKelasMapping'));
    }

    public function createMapelDiajar(Request $request)
    {
        $id_mapel = $request->input('id_mapel');
        $selectedKelas = $request->input('id_kelas'); // Parameter filter kelas
        
        if (!$id_mapel) {
            return redirect('/nilai-mapel-diajar')->with('error', 'Silakan pilih mata pelajaran terlebih dahulu.');
        }

        $mapel = $this->mapel->find($id_mapel);
        if (!$mapel) {
            return redirect('/nilai-mapel-diajar')->with('error', 'Mata pelajaran tidak ditemukan.');
        }

        $user = Auth::user();
        
        // Hanya untuk walikelas
        if ($user->role !== 'guru' || !$user->id_kelas || $user->id_kelas == 0) {
            return redirect('/nilai-mapel-diajar')->with('error', 'Akses ditolak. Menu ini hanya untuk walikelas.');
        }
        
        // Validasi: pastikan mapel yang dipilih adalah mapel yang diajar oleh walikelas ini
        // dan bukan di kelas walikelas mereka sendiri
        $hasAccess = false;
        try {
            $hasAccess = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                ->where('id_mapel', $id_mapel)
                ->where('id_kelas', '!=', $user->id_kelas) // Bukan kelas walikelas mereka
                ->exists();
        } catch (\Exception $e) {
            // Jika tabel belum ada, gunakan fallback
        }
        
        if (!$hasAccess) {
            return redirect('/nilai-mapel-diajar')->with('error', 'Anda tidak memiliki akses untuk input nilai mata pelajaran ini.');
        }
        
        // Ambil daftar kelas untuk dropdown filter
        $kelasList = collect([]);
        try {
            $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                ->where('id_mapel', $id_mapel)
                ->where('id_kelas', '!=', $user->id_kelas) // Exclude kelas walikelas mereka
                ->with('kelas')
                ->get();
            
            if ($guruMapelKelas->count() > 0) {
                // Ambil unique kelas dari relasi
                $kelasIds = $guruMapelKelas->pluck('id_kelas')->unique()->toArray();
                $kelasList = $this->kelas->whereIn('id_kelas', $kelasIds)
                    ->orderBy('kelas', 'asc')
                    ->orderBy('namakelas', 'asc')
                    ->get();
            }
        } catch (\Exception $e) {
            // Jika tabel belum ada, kosongkan
        }
        
        // Query siswa berdasarkan kelas
        $query = Siswa::join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
            ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas');
        
        // Filter siswa berdasarkan kelas yang diajar untuk mapel ini (bukan kelas walikelas)
        try {
            $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                ->where('id_mapel', $id_mapel)
                ->where('id_kelas', '!=', $user->id_kelas) // Exclude kelas walikelas mereka
                ->pluck('id_kelas')
                ->unique()
                ->toArray();
            
            if (!empty($guruMapelKelas)) {
                // Jika ada filter kelas yang dipilih, validasi dan filter
                if ($selectedKelas && $selectedKelas !== 'all' && $selectedKelas !== '') {
                    // Pastikan kelas yang dipilih adalah kelas yang diajar untuk mapel ini
                    if (in_array((int)$selectedKelas, array_map('intval', $guruMapelKelas), true)) {
                        // Filter siswa hanya dari kelas yang dipilih
                        $query->where('kelas.id_kelas', (int)$selectedKelas);
                    } else {
                        // Jika kelas tidak valid, gunakan semua kelas yang diajar
                        $query->whereIn('kelas.id_kelas', $guruMapelKelas);
                    }
                } else {
                    // Jika tidak ada filter, tampilkan semua siswa dari kelas yang diajar
                    $query->whereIn('kelas.id_kelas', $guruMapelKelas);
                }
            } else {
                // Jika tidak ada relasi, tidak ada siswa yang bisa ditampilkan
                $query->whereRaw('1 = 0'); // Query yang selalu false
            }
        } catch (\Exception $e) {
            // Jika tabel belum ada, tidak ada siswa yang bisa ditampilkan
            $query->whereRaw('1 = 0'); // Query yang selalu false
        }
        
        $mapelnilai = $query->orderBy('kelas.namakelas', 'asc')
            ->orderBy('siswa.nama', 'asc')
            ->get();

        if ($mapelnilai->isEmpty()) {
            return redirect('/nilai-mapel-diajar')->with('error', 'Tidak ada data siswa yang ditemukan untuk mata pelajaran dan kelas yang Anda ajar.');
        }

        return view('nilai.create', compact('mapel', 'mapelnilai', 'kelasList', 'selectedKelas'));
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'id_mapel' => 'required|exists:tb_mapel,id_mapel',
            'nis' => 'required|array',
            'nis.*' => 'required|exists:siswa,id_siswa',
            'nilai_akhir' => 'required|array',
            'nilai_akhir.*' => 'nullable|numeric|min:0|max:100',
            'ckmin' => 'nullable|array',
            'ckmax' => 'nullable|array',
        ]);

        $id_mapel = $request->input('id_mapel');
        $user = Auth::user();
        $nisArray = $request->input('nis', []);
        
        // Validasi: untuk guru non-walikelas, pastikan mapel yang dipilih sesuai dengan yang diajar
        if ($user->role === 'guru' && (!$user->id_kelas || $user->id_kelas == 0)) {
            $hasAccess = false;
            
            // Cek dari relasi tb_guru_mapel_kelas
            try {
                $hasAccess = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                    ->where('id_mapel', $id_mapel)
                    ->exists();
            } catch (\Exception $e) {
                // Jika tabel belum ada, gunakan fallback
            }
            
            // Fallback: cek id_mapel di tb_walas (untuk backward compatibility)
            if (!$hasAccess && $user->id_mapel) {
                $hasAccess = ($id_mapel == $user->id_mapel);
            }
            
            if (!$hasAccess) {
                return redirect('/nilai')->with('error', 'Anda tidak memiliki akses untuk input nilai mata pelajaran ini.');
            }
        } elseif ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            // Untuk walikelas: validasi apakah mapel ini adalah mapel yang diajar di kelas selain kelas walikelas mereka
            // (untuk membedakan antara input nilai kelas walikelas vs input nilai mapel yang diajar)
            // Cek apakah ada siswa yang kelasnya bukan kelas walikelas mereka
            if (!empty($nisArray)) {
                // Cek apakah ada siswa yang kelasnya bukan kelas walikelas
                $siswaKelas = Siswa::whereIn('id_siswa', $nisArray)
                    ->where('kelas', '!=', $user->id_kelas)
                    ->exists();
                
                if ($siswaKelas) {
                    // Jika ada siswa dari kelas lain, validasi bahwa mapel ini adalah mapel yang diajar
                    $hasAccess = false;
                    try {
                        $hasAccess = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                            ->where('id_mapel', $id_mapel)
                            ->where('id_kelas', '!=', $user->id_kelas) // Bukan kelas walikelas mereka
                            ->exists();
                    } catch (\Exception $e) {
                        // Jika tabel belum ada, gunakan fallback
                    }
                    
                    if (!$hasAccess) {
                        return redirect('/nilai-mapel-diajar')->with('error', 'Anda tidak memiliki akses untuk input nilai mata pelajaran ini di kelas tersebut.');
                    }
                }
                // Jika semua siswa dari kelas walikelas, tidak perlu validasi tambahan (bisa input nilai untuk kelas walikelas)
            }
        }
        $nilaiAkhirArray = $request->input('nilai_akhir');
        $ckminArray = $request->input('ckmin', []);
        $ckmaxArray = $request->input('ckmax', []);

        $saved = 0;
        $skipped = 0;

        foreach ($nisArray as $index => $nis) {
            // Skip jika nilai_akhir kosong
            if (empty($nilaiAkhirArray[$index])) {
                $skipped++;
                continue;
            }

            // Ambil data siswa untuk mendapatkan kelas, semester, dan data historis
            $siswa = Siswa::find($nis);
            if (!$siswa) {
                $skipped++;
                continue;
            }

            $kelasSiswa = $siswa->kelas;
            $semesterSiswa = $siswa->semester ?? 'Ganjil';
            $programKeahlianSiswa = $siswa->program_keahlian ?? null;
            $keahlianSiswa = $siswa->keahlian ?? '-';
            $tahunPelajaranSiswa = $siswa->tahun_pelajaran ?? '2025/2026';

            // Pembulatan nilai akhir: jika desimal >= 0.5 bulatkan ke atas, jika < 0.5 bulatkan ke bawah
            $nilaiAkhirRaw = $nilaiAkhirArray[$index] ?? null;
            $nilaiAkhirRounded = null;
            if (!empty($nilaiAkhirRaw) && is_numeric($nilaiAkhirRaw)) {
                $nilaiAkhirFloat = (float) $nilaiAkhirRaw;
                $nilaiAkhirRounded = (int) round($nilaiAkhirFloat);
                // Validasi range 0-100
                if ($nilaiAkhirRounded < 0 || $nilaiAkhirRounded > 100) {
                    $nilaiAkhirRounded = null;
                }
            }

            // Cek apakah sudah ada nilai untuk siswa, mapel, kelas, dan semester ini
            $existingNilai = Nilai::where('nis', $nis)
                ->where('id_mapel', $id_mapel)
                ->where('kelas', $kelasSiswa)
                ->where('semester', $semesterSiswa)
                ->first();

            if ($existingNilai) {
                // Update nilai yang sudah ada
                $existingNilai->nilai_akhir = $nilaiAkhirRounded;
                $existingNilai->ckmin = $ckminArray[$index] ?? null;
                $existingNilai->ckmax = $ckmaxArray[$index] ?? null;
                // Update juga data historis
                $existingNilai->kelas = $kelasSiswa;
                $existingNilai->semester = $semesterSiswa;
                $existingNilai->program_keahlian = $programKeahlianSiswa;
                $existingNilai->keahlian = $keahlianSiswa;
                $existingNilai->tahun_pelajaran = $tahunPelajaranSiswa;
                $existingNilai->save();
                $saved++;
            } else {
                // Buat nilai baru dengan data historis
                Nilai::create([
                    'nis' => $nis,
                    'kelas' => $kelasSiswa,
                    'semester' => $semesterSiswa,
                    'program_keahlian' => $programKeahlianSiswa,
                    'keahlian' => $keahlianSiswa,
                    'tahun_pelajaran' => $tahunPelajaranSiswa,
                    'id_mapel' => $id_mapel,
                    'nilai_akhir' => $nilaiAkhirRounded,
                    'ckmin' => $ckminArray[$index] ?? null,
                    'ckmax' => $ckmaxArray[$index] ?? null,
                ]);
                $saved++;
            }
        }

        $message = "Data nilai berhasil disimpan. ($saved data tersimpan";
        if ($skipped > 0) {
            $message .= ", $skipped data dilewati karena nilai kosong";
        }
        $message .= ")";

        return redirect('/datanilai')->with('success', $message);
    }

    public function edit($id)
    {
        $nilai = Nilai::find($id);
        if (!$nilai) {
            return redirect('/datanilai')->with('error', 'Data nilai tidak ditemukan.');
        }
        
        // Ambil data siswa
        $siswa = Siswa::find($nilai->nis);
        if (!$siswa) {
            return redirect('/datanilai')->with('error', 'Data siswa tidak ditemukan.');
        }
        
        // Ambil data mata pelajaran
        $mapel = Mapel::find($nilai->id_mapel);
        if (!$mapel) {
            return redirect('/datanilai')->with('error', 'Data mata pelajaran tidak ditemukan.');
        }
        
        // Cek akses: guru hanya bisa edit nilai yang sesuai dengan akses mereka
        $user = Auth::user();
        if ($user->role === 'guru') {
            if ($user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: hanya bisa edit nilai siswa di kelasnya
                if ($siswa->kelas != $user->id_kelas) {
                    return redirect('/datanilai')->with('error', 'Anda hanya dapat mengedit nilai siswa di kelas Anda.');
                }
            } else {
                // Guru non-walikelas: hanya bisa edit nilai untuk mapel yang diajar
                $hasAccess = false;
                try {
                    $hasAccess = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                        ->where('id_mapel', $nilai->id_mapel)
                        ->exists();
                } catch (\Exception $e) {
                    // Jika tabel belum ada, gunakan fallback
                }
                
                // Fallback: cek id_mapel di tb_walas
                if (!$hasAccess && $user->id_mapel) {
                    $hasAccess = ($nilai->id_mapel == $user->id_mapel);
                }
                
                if (!$hasAccess) {
                    return redirect('/datanilai')->with('error', 'Anda tidak memiliki akses untuk mengedit nilai mata pelajaran ini.');
                }
            }
        }
        
        return view('nilai.edit', compact('nilai', 'siswa', 'mapel'));
    }

    public function update(Request $request, $id)
    {
        $nilai = Nilai::find($id);
        if (!$nilai) {
            return redirect('/datanilai')->with('error', 'Data nilai tidak ditemukan.');
        }
        
        // Ambil data siswa untuk validasi akses
        $siswa = Siswa::find($nilai->nis);
        if (!$siswa) {
            return redirect('/datanilai')->with('error', 'Data siswa tidak ditemukan.');
        }
        
        // Cek akses: guru hanya bisa update nilai yang sesuai dengan akses mereka
        $user = Auth::user();
        if ($user->role === 'guru') {
            if ($user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: hanya bisa update nilai siswa di kelasnya
                if ($siswa->kelas != $user->id_kelas) {
                    return redirect('/datanilai')->with('error', 'Anda hanya dapat mengupdate nilai siswa di kelas Anda.');
                }
            } else {
                // Guru non-walikelas: hanya bisa update nilai untuk mapel yang diajar
                $hasAccess = false;
                try {
                    $hasAccess = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                        ->where('id_mapel', $nilai->id_mapel)
                        ->exists();
                } catch (\Exception $e) {
                    // Jika tabel belum ada, gunakan fallback
                }
                
                // Fallback: cek id_mapel di tb_walas
                if (!$hasAccess && $user->id_mapel) {
                    $hasAccess = ($nilai->id_mapel == $user->id_mapel);
                }
                
                if (!$hasAccess) {
                    return redirect('/datanilai')->with('error', 'Anda tidak memiliki akses untuk mengupdate nilai mata pelajaran ini.');
                }
            }
        }
        
        $this->validate($request, [
            'nilai_akhir' => 'nullable|numeric|min:0|max:100',
            'ckmin' => 'nullable|string|max:255',
            'ckmax' => 'nullable|string|max:255',
        ]);

        // Pembulatan nilai akhir: jika desimal >= 0.5 bulatkan ke atas, jika < 0.5 bulatkan ke bawah
        $nilaiAkhirRaw = $request->input('nilai_akhir');
        $nilaiAkhirRounded = null;
        if (!empty($nilaiAkhirRaw) && is_numeric($nilaiAkhirRaw)) {
            $nilaiAkhirFloat = (float) $nilaiAkhirRaw;
            $nilaiAkhirRounded = (int) round($nilaiAkhirFloat);
            // Validasi range 0-100
            if ($nilaiAkhirRounded < 0 || $nilaiAkhirRounded > 100) {
                $nilaiAkhirRounded = null;
            }
        }

        // Update nilai
        $nilai->nilai_akhir = $nilaiAkhirRounded;
        $nilai->ckmin = $request->input('ckmin');
        $nilai->ckmax = $request->input('ckmax');
        
        // Jika nilai belum memiliki kelas/semester, isi dengan data siswa saat ini
        // Jika sudah ada, pertahankan (untuk menjaga data historis)
        if (empty($nilai->kelas) || empty($nilai->semester)) {
            $nilai->kelas = $siswa->kelas;
            $nilai->semester = $siswa->semester ?? 'Ganjil';
            $nilai->program_keahlian = $siswa->program_keahlian ?? null;
            $nilai->keahlian = $siswa->keahlian ?? '-';
            $nilai->tahun_pelajaran = $siswa->tahun_pelajaran ?? '2025/2026';
        }
        
        $nilai->save();

        return redirect('/datanilai')->with('success', 'Data nilai berhasil diupdate');
    }

    public function datanilai(Request $request){
        $selectedMapel = $request->input('cari');
        $selectedKelas = $request->input('kelas');
        $selectedSemester = $request->input('semester');
        
        $user = Auth::user();
        
        // Redirect siswa ke controller khusus siswa
        if ($user->role === 'siswa') {
            return app(SiswaNilaiController::class)->datanilai($request);
        }
        
        // Untuk admin: ambil semua nilai termasuk yang lama (dari kelas sebelumnya)
        // Untuk walikelas: hanya ambil nilai dari kelas saat ini
        if ($user->role === 'admin') {
            // Admin bisa melihat semua nilai, termasuk dari kelas sebelumnya
            $query = DB::table('tb_nilai')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                ->leftJoin('kelas as kelas_nilai', 'kelas_nilai.id_kelas', '=', 'tb_nilai.kelas')
                ->leftJoin('kelas as kelas_siswa', 'kelas_siswa.id_kelas', '=', 'siswa.kelas')
                ->leftJoin('tb_walas', function($join) {
                    $join->on('tb_walas.id_kelas', '=', DB::raw('COALESCE(tb_nilai.kelas, siswa.kelas)'));
                })
                ->join('tb_mapel', 'tb_mapel.id_mapel', '=', 'tb_nilai.id_mapel')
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
            
            // Filter berdasarkan kelas jika dipilih (hanya untuk admin)
            if ($selectedKelas && $selectedKelas !== 'all') {
                $query->where(function($q) use ($selectedKelas) {
                    $q->where('tb_nilai.kelas', $selectedKelas)
                      ->orWhere('siswa.kelas', $selectedKelas);
                });
            }

            // Filter berdasarkan semester jika dipilih (hanya untuk admin)
            if ($selectedSemester && $selectedSemester !== 'all') {
                $query->where(function($q) use ($selectedSemester) {
                    $q->where('tb_nilai.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          $subQ->whereNull('tb_nilai.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            }
        } else {
            // Walikelas atau Guru non-walikelas: lihat nilai sesuai dengan akses mereka
            // Mulai dari tb_nilai untuk memastikan semua nilai tampil
            $query = DB::table('tb_nilai')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                ->leftJoin('kelas as kelas_nilai', 'kelas_nilai.id_kelas', '=', 'tb_nilai.kelas')
                ->leftJoin('kelas as kelas_siswa', 'kelas_siswa.id_kelas', '=', 'siswa.kelas')
                ->leftJoin('tb_walas', function($join) use ($user) {
                    // Untuk walikelas, pastikan join hanya mengambil walas dari kelas mereka
                    if ($user->id_kelas && $user->id_kelas > 0) {
                        // Untuk walikelas, hanya ambil walas dari kelas mereka
                        $idKelas = (int)$user->id_kelas;
                        $join->on('tb_walas.id_kelas', '=', DB::raw($idKelas));
                    } else {
                        // Untuk guru non-walikelas, gunakan COALESCE
                        $join->on('tb_walas.id_kelas', '=', DB::raw('COALESCE(tb_nilai.kelas, siswa.kelas)'));
                    }
                })
                ->join('tb_mapel', 'tb_mapel.id_mapel', '=', 'tb_nilai.id_mapel')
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
            
            // Filter berdasarkan akses guru
            if ($user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: hanya tampilkan nilai dari siswa yang masih di kelas mereka saat ini
                // Jangan tampilkan nilai lama dari siswa yang sudah pindah kelas
                // 
                // Filter utama: tampilkan siswa dari kelas walikelas saja
                $query->where(function($q) use ($user) {
                    $q->where('siswa.kelas', $user->id_kelas)
                         ->where(function($qKelas) {
                             $qKelas->whereNull('tb_nilai.kelas')
                                    ->orWhereColumn('tb_nilai.kelas', 'siswa.kelas');
                         });
                });
                
                // Filter berdasarkan semester jika dipilih (untuk walikelas)
                if ($selectedSemester && $selectedSemester !== 'all') {
                    $query->where(function($q) use ($selectedSemester) {
                        $q->where('tb_nilai.semester', $selectedSemester)
                          ->orWhere(function($subQ) use ($selectedSemester) {
                              // Jika nilai.semester NULL, cek semester siswa
                              $subQ->whereNull('tb_nilai.semester')
                                   ->where('siswa.semester', $selectedSemester);
                          });
                    });
                }
            } else {
                // Guru non-walikelas: filter berdasarkan mapel yang diajar dari relasi tb_guru_mapel_kelas
                try {
                    $guruMapelKelasQuery = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id);
                    
                    // Jika mata pelajaran dipilih, filter juga berdasarkan mata pelajaran
                    if ($selectedMapel) {
                        $guruMapelKelasQuery->where('id_mapel', $selectedMapel);
                    }
                    
                    $guruMapelKelas = $guruMapelKelasQuery->pluck('id_mapel')
                        ->unique()
                        ->toArray();
                    
                    if (!empty($guruMapelKelas)) {
                        // Filter nilai hanya untuk mapel yang diajar
                        $query->whereIn('tb_nilai.id_mapel', $guruMapelKelas);
                    } else {
                        // Fallback: cek id_mapel di tb_walas (untuk backward compatibility)
                        if ($user->id_mapel) {
                            $query->where('tb_nilai.id_mapel', $user->id_mapel);
                        } else {
                            // Jika tidak ada mapel yang ditugaskan, tidak tampilkan apa-apa
                            $query->whereRaw('1 = 0'); // Query yang selalu false
                        }
                    }
                    
                    // Filter berdasarkan kelas jika dipilih (untuk guru non-walikelas)
                    if ($selectedKelas && $selectedKelas !== 'all') {
                        // Pastikan kelas yang dipilih adalah kelas yang diajar untuk mapel yang dipilih
                        $guruMapelKelasKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id);
                        if ($selectedMapel) {
                            $guruMapelKelasKelas->where('id_mapel', $selectedMapel);
                        }
                        $guruMapelKelasKelas->where('id_kelas', $selectedKelas);
                        
                        if ($guruMapelKelasKelas->exists()) {
                            // Filter nilai berdasarkan kelas yang dipilih
                            $query->where(function($q) use ($selectedKelas) {
                                $q->where('tb_nilai.kelas', $selectedKelas)
                                  ->orWhere('siswa.kelas', $selectedKelas);
                            });
                        }
                    }
                } catch (\Exception $e) {
                    // Jika tabel belum ada, gunakan fallback
                    if ($user->id_mapel) {
                        $query->where('tb_nilai.id_mapel', $user->id_mapel);
                    } else {
                        $query->whereRaw('1 = 0'); // Query yang selalu false
                    }
                }
            }
        }

        // Sembunyikan siswa yang sudah menjadi alumni
        $this->applySiswaAktifFilter($query);
        
        // Filter berdasarkan mapel jika dipilih (untuk admin dan walikelas)
        if ($selectedMapel && $user->role === 'admin') {
            $query->where('tb_mapel.id_mapel', $selectedMapel);
        } elseif ($selectedMapel && $user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            // Untuk walikelas, filter berdasarkan mapel jika dipilih
            $query->where('tb_mapel.id_mapel', $selectedMapel);
        }
        
        // Gunakan groupBy dengan semua kolom yang diperlukan untuk menghindari duplikasi
        // Duplikasi bisa terjadi karena join dengan tb_walas yang mungkin memiliki multiple records
        // Gunakan MAX atau MIN untuk kolom tb_walas karena bisa ada multiple walas untuk kelas yang sama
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
            ->orderBy('siswa.nama', 'asc')
            ->get();
        
        // Ambil data mapel untuk filter dropdown
        if ($user->role === 'admin') {
            $mapel = $this->mapel->all();
        } elseif ($user->role === 'guru') {
            if ($user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: semua mapel
                $mapel = $this->mapel->all();
            } else {
                // Guru non-walikelas: hanya mapel yang diajar
                try {
                    $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                        ->with('mapel')
                        ->get();
                    
                    if ($guruMapelKelas->count() > 0) {
                        // Ambil unique id_mapel dari relasi
                        $mapelIds = $guruMapelKelas->pluck('id_mapel')->unique()->toArray();
                        $mapel = $this->mapel->whereIn('id_mapel', $mapelIds)->get();
                    } else {
                        // Fallback: cek id_mapel di tb_walas (untuk backward compatibility)
                        if ($user->id_mapel) {
                            $mapel = $this->mapel->where('id_mapel', $user->id_mapel)->get();
                        } else {
                            $mapel = collect([]);
                        }
                    }
                } catch (\Exception $e) {
                    // Jika tabel belum ada, gunakan fallback
                    if ($user->id_mapel) {
                        $mapel = $this->mapel->where('id_mapel', $user->id_mapel)->get();
                    } else {
                        $mapel = collect([]);
                    }
                }
            }
        } else {
            $mapel = $this->mapel->all();
        }
        
        // Ambil data kelas untuk filter
        $kelasList = [];
        $mapelKelasMapping = [];
        $kelasMapelMapping = [];
        
        if ($user->role === 'admin') {
            // Admin: semua kelas
            $kelasList = $this->kelas->orderBy('kelas', 'asc')
                ->orderBy('namakelas', 'asc')
                ->get();
        } elseif ($user->role === 'guru' && (!$user->id_kelas || $user->id_kelas == 0)) {
            // Guru non-walikelas: hanya kelas yang diajar
            // Sertakan juga mapping kelas per mata pelajaran untuk JavaScript
            $mapelKelasMapping = [];
            $kelasMapelMapping = [];
            
            try {
                $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                    ->with(['kelas', 'mapel'])
                    ->get();
                
                if ($guruMapelKelas->count() > 0) {
                    // Ambil unique kelas dari relasi (untuk dropdown awal)
                    $kelasIds = $guruMapelKelas->pluck('id_kelas')->unique()->toArray();
                    $kelasList = $this->kelas->whereIn('id_kelas', $kelasIds)
                        ->orderBy('kelas', 'asc')
                        ->orderBy('namakelas', 'asc')
                        ->get();
                    
                    // Buat mapping mata pelajaran -> kelas untuk JavaScript
                    foreach ($guruMapelKelas as $item) {
                        $idMapel = $item->id_mapel;
                        $idKelas = $item->id_kelas;
                        $kelasData = $item->kelas;
                        $mapelData = $item->mapel;
                        
                        // Mapping mata pelajaran -> kelas
                        if (!isset($mapelKelasMapping[$idMapel])) {
                            $mapelKelasMapping[$idMapel] = [];
                        }
                        
                        if ($kelasData) {
                            $mapelKelasMapping[$idMapel][] = [
                                'id_kelas' => $idKelas,
                                'namakelas' => $kelasData->namakelas ?? 'Kelas ' . $idKelas
                            ];
                        }
                        
                        // Mapping kelas -> mata pelajaran
                        if (!isset($kelasMapelMapping[$idKelas])) {
                            $kelasMapelMapping[$idKelas] = [];
                        }
                        
                        if ($mapelData) {
                            $kelasMapelMapping[$idKelas][] = [
                                'id_mapel' => $idMapel,
                                'namamapel' => $mapelData->namamapel ?? 'Mapel ' . $idMapel
                            ];
                        }
                    }
                } else {
                    $kelasList = collect([]);
                }
            } catch (\Exception $e) {
                // Jika tabel belum ada, kosongkan
                $kelasList = collect([]);
                $mapelKelasMapping = [];
                $kelasMapelMapping = [];
            }
        }
        
        // Ambil daftar semester untuk filter (untuk walikelas)
        $semesterList = ['Ganjil', 'Genap'];
        
        return view('nilai.datanilai', compact('mapel', 'mapelnilai', 'selectedMapel', 'kelasList', 'selectedKelas', 'mapelKelasMapping', 'kelasMapelMapping', 'semesterList', 'selectedSemester'));
    }

    public function siswaNilai(Request $request = null){
        // Redirect ke controller khusus siswa
        return app(SiswaNilaiController::class)->siswaNilai($request);
    }

    public function import(Request $request)
    {
        $this->validate($request, [
            'excel_file' => 'required|mimes:xls,xlsx',
            'id_mapel' => 'required|exists:tb_mapel,id_mapel',
        ]);
        
        $file = $request->file('excel_file');
        $id_mapel = $request->input('id_mapel');
        
        $user = Auth::user();
        
        // Validasi akses untuk guru non-walikelas
        if ($user->role === 'guru' && (!$user->id_kelas || $user->id_kelas == 0)) {
            $hasAccess = false;
            try {
                $hasAccess = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                    ->where('id_mapel', $id_mapel)
                    ->exists();
            } catch (\Exception $e) {
                // Jika tabel belum ada, gunakan fallback
            }
            
            // Fallback: cek id_mapel di tb_walas
            if (!$hasAccess && $user->id_mapel) {
                $hasAccess = ($id_mapel == $user->id_mapel);
            }
            
            if (!$hasAccess) {
                return redirect('/nilai')->with('error', 'Anda tidak memiliki akses untuk import nilai mata pelajaran ini.');
            }
        }
        
        try {
            Excel::import(new YourImportClass($id_mapel), $file);
            return redirect('/datanilai?cari=' . $id_mapel)->with('success', 'Data nilai berhasil diimport.');
        } catch (\Exception $e) {
            \Log::error('Error importing nilai: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect('/nilai')->with('error', 'Gagal import data nilai: ' . $e->getMessage());
        }
    }

    public function cari(Request $request){
        $search = $request->input('cari');
        $mapelnilai  = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
        ->join('tb_nilai','tb_nilai.nis','=','siswa.id_siswa')
        ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
        ->select('siswa.*','kelas.namakelas','tb_walas.*','tb_mapel.*','tb_nilai.*')
        ->where('tb_mapel.id_mapel','=',"$search")
        ->get();
        $mapel = $this->mapel->all();
        
        
       return view('nilai.datanilai', compact('mapel','mapelnilai'));  

    }

    public function formatnilai($id, Request $request){
        $user = Auth::user();
        // Ambil parameter kelas dari request (untuk GET request, gunakan query())
        // Coba berbagai cara untuk memastikan parameter terambil
        $selectedKelas = null;
        if ($request->has('kelas')) {
            $selectedKelas = $request->query('kelas') ?? $request->input('kelas');
        } else {
            $selectedKelas = request('kelas');
        }
        
        // Konversi ke integer jika ada
        if ($selectedKelas) {
            $selectedKelas = (int)$selectedKelas;
        }
        
        $mapel = $this->mapel->find($id);
        
        if (!$mapel) {
            return redirect('/nilai')->with('error', 'Mata pelajaran tidak ditemukan.');
        }
        
        // Validasi akses untuk guru (walikelas dan non-walikelas)
        $allowedKelas = [];
        $isWalikelasAccessingMapelDiajar = false;
        
        if ($user->role === 'guru') {
            // Cek apakah mapel ini adalah mapel yang diajar oleh guru
            $hasAccess = false;
            try {
                $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                    ->where('id_mapel', $id)
                    ->pluck('id_kelas')
                    ->unique()
                    ->toArray();
                
                if (!empty($guruMapelKelas)) {
                    $hasAccess = true;
                    $allowedKelas = $guruMapelKelas;
                    
                    // Jika walikelas dan ada kelas yang dipilih, cek apakah kelas tersebut ada di daftar mapel yang diajar
                    // dan bukan kelas walikelas mereka (untuk akses dari "mapel yang diajar")
                    if ($user->id_kelas && $user->id_kelas > 0 && $selectedKelas && $selectedKelas > 0) {
                        $allowedKelasInt = array_map('intval', $allowedKelas);
                        if (in_array($selectedKelas, $allowedKelasInt, true) && $selectedKelas != $user->id_kelas) {
                            $isWalikelasAccessingMapelDiajar = true;
                        }
                    }
                }
            } catch (\Exception $e) {
                // Jika tabel belum ada, gunakan fallback
            }
            
            // Fallback: cek id_mapel di tb_walas (untuk backward compatibility)
            if (!$hasAccess && $user->id_mapel) {
                $hasAccess = ($user->id_mapel == $id);
            }
            
            // Untuk guru non-walikelas, validasi akses
            if (!$user->id_kelas || $user->id_kelas == 0) {
                if (!$hasAccess) {
                    return redirect('/nilai')->with('error', 'Anda tidak memiliki akses untuk download format mata pelajaran ini.');
                }
                
                // Validasi kelas yang dipilih untuk guru non-walikelas
                if ($selectedKelas && !empty($allowedKelas)) {
                    $allowedKelasInt = array_map('intval', $allowedKelas);
                    if (!in_array($selectedKelas, $allowedKelasInt, true)) {
                        return redirect('/nilai')->with('error', 'Anda tidak memiliki akses untuk kelas yang dipilih.');
                    }
                }
            } else {
                // Untuk walikelas yang mengakses mapel yang diajar (bukan kelas walikelas mereka)
                if ($isWalikelasAccessingMapelDiajar) {
                    // Validasi sudah dilakukan di atas, lanjutkan
                } elseif ($selectedKelas && $selectedKelas > 0 && $selectedKelas != $user->id_kelas) {
                    // Walikelas memilih kelas lain, validasi apakah mereka mengajar mapel ini di kelas tersebut
                    if (!empty($allowedKelas)) {
                        $allowedKelasInt = array_map('intval', $allowedKelas);
                        if (!in_array($selectedKelas, $allowedKelasInt, true)) {
                            return redirect('/nilai-mapel-diajar')->with('error', 'Anda tidak memiliki akses untuk kelas yang dipilih.');
                        }
                        $isWalikelasAccessingMapelDiajar = true;
                    } else {
                        return redirect('/nilai-mapel-diajar')->with('error', 'Anda tidak memiliki akses untuk kelas yang dipilih.');
                    }
                }
            }
        }
        
        // Query siswa berdasarkan akses user
        if ($user->role === 'admin') {
            // Admin: filter berdasarkan kelas jika dipilih
            $query = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas');
            
            // Filter berdasarkan kelas jika dipilih
            if ($selectedKelas && $selectedKelas > 0) {
                $query->where('kelas.id_kelas', $selectedKelas);
            }
            
            $mapelnilai = $query->orderBy('kelas.namakelas', 'asc')
                ->orderBy('siswa.nama', 'asc')
                ->get();
            
            $walasQuery = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas');
            
            // Filter berdasarkan kelas jika dipilih
            if ($selectedKelas && $selectedKelas > 0) {
                $walasQuery->where('kelas.id_kelas', $selectedKelas);
            }
            
            $walas = $walasQuery->orderBy('kelas.namakelas', 'asc')
                ->orderBy('siswa.nama', 'asc')
                ->get();
        } elseif ($user->role === 'guru') {
            if ($user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: cek apakah mengakses mapel yang diajar di kelas lain
                if ($isWalikelasAccessingMapelDiajar && $selectedKelas && $selectedKelas > 0) {
                    // Walikelas mengakses mapel yang diajar di kelas yang dipilih (bukan kelas walikelas)
                    $mapelnilai = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                        ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                        ->where('kelas.id_kelas', $selectedKelas)
                        ->orderBy('siswa.nama', 'asc')
                        ->get();
                    
                    $walas = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                        ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                        ->where('kelas.id_kelas', $selectedKelas)
                        ->orderBy('siswa.nama', 'asc')
                        ->get();
                } else {
                    // Walikelas: hanya siswa di kelas mereka (untuk mapel kelas walikelas)
                    $mapelnilai = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                        ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                        ->where('kelas.id_kelas', $user->id_kelas)
                        ->orderBy('siswa.nama', 'asc')
                        ->get();
                    
                    $walas = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                        ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                        ->where('kelas.id_kelas', $user->id_kelas)
                        ->orderBy('siswa.nama', 'asc')
                        ->get();
                }
            } else {
                // Guru non-walikelas: filter siswa berdasarkan kelas yang diajar untuk mapel ini
                try {
                    $guruMapelKelas = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                        ->where('id_mapel', $id)
                        ->pluck('id_kelas')
                        ->unique()
                        ->toArray();
                    
                    if (!empty($guruMapelKelas)) {
                        // Tentukan kelas filter berdasarkan pilihan user
                        $kelasFilter = [];
                        
                        if ($selectedKelas && $selectedKelas > 0) {
                            // Jika kelas dipilih, pastikan kelas tersebut ada di daftar kelas yang diajar
                            $guruMapelKelasInt = array_map('intval', $guruMapelKelas);
                            if (in_array($selectedKelas, $guruMapelKelasInt, true)) {
                                // Filter hanya kelas yang dipilih - PASTIKAN HANYA SATU KELAS
                                $kelasFilter = [(int)$selectedKelas];
                            } else {
                                // Jika kelas tidak ada di daftar, gunakan semua kelas yang diajar
                                $kelasFilter = $guruMapelKelas;
                            }
                        } else {
                            // Jika tidak ada kelas yang dipilih, tampilkan semua kelas yang diajar
                            $kelasFilter = $guruMapelKelas;
                        }
                        
                        // Pastikan $kelasFilter tidak kosong
                        if (empty($kelasFilter)) {
                            $kelasFilter = $guruMapelKelas;
                        }
                        
                        // Filter siswa hanya dari kelas yang dipilih (atau semua kelas jika tidak dipilih)
                        // Gunakan whereIn untuk memastikan filter benar-benar diterapkan
                        $mapelnilai = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                            ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                            ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                            ->whereIn('kelas.id_kelas', $kelasFilter)
                            ->orderBy('kelas.namakelas', 'asc')
                            ->orderBy('siswa.nama', 'asc')
                            ->get();
                        
                        $walas = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                            ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                            ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                            ->whereIn('kelas.id_kelas', $kelasFilter)
                            ->orderBy('kelas.namakelas', 'asc')
                            ->orderBy('siswa.nama', 'asc')
                            ->get();
                    } else {
                        // Fallback: jika tidak ada relasi, tampilkan semua siswa
                        $mapelnilai = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                            ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                            ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                            ->orderBy('kelas.namakelas', 'asc')
                            ->orderBy('siswa.nama', 'asc')
                            ->get();
                        
                        $walas = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                            ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                            ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                            ->orderBy('kelas.namakelas', 'asc')
                            ->orderBy('siswa.nama', 'asc')
                            ->get();
                    }
                } catch (\Exception $e) {
                    // Jika tabel belum ada, tampilkan semua siswa
                    $mapelnilai = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                        ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                        ->orderBy('kelas.namakelas', 'asc')
                        ->orderBy('siswa.nama', 'asc')
                        ->get();
                    
                    $walas = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                        ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                        ->orderBy('kelas.namakelas', 'asc')
                        ->orderBy('siswa.nama', 'asc')
                        ->get();
                }
            }
        } else {
            // Role lain: semua siswa
            $mapelnilai = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                ->orderBy('kelas.namakelas', 'asc')
                ->orderBy('siswa.nama', 'asc')
                ->get();
            
            $walas = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->leftJoin('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_walas.id_kelas as walas_kelas')
                ->orderBy('kelas.namakelas', 'asc')
                ->orderBy('siswa.nama', 'asc')
                ->get();
        }
        
       return view('nilai.formatnilai', compact('mapel','mapelnilai','walas'));  

    }

    public function formatabsen(){
        $mapelnilai  = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
        ->select('siswa.*','kelas.namakelas','tb_walas.*')
        ->orderBy('siswa.nama', 'asc')
        ->get();

        // $mapel = $this->mapel->find();

        $walas = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
        ->select('siswa.*','kelas.namakelas','tb_walas.id_kelas')
        ->orderBy('siswa.nama', 'asc')
        ->get();
        
       return view('absen.formatabsen', compact('mapelnilai','walas'));  

    }

    public function formatekskul(){
        $mapelnilai  = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
        ->select('siswa.*','kelas.namakelas','tb_walas.*')
        ->orderBy('siswa.nama', 'asc')
        ->get();

        // $mapel = $this->mapel->find();

        $walas = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
        ->select('siswa.*','kelas.namakelas','tb_walas.id_kelas')
        ->orderBy('siswa.nama', 'asc')
        ->get();
        
       return view('ekskul.formatekskul', compact('mapelnilai','walas'));  

    }



    public function importAbsen(Request $request)
    {
        $file = $request->file('excel_file');

        $data = Excel::import(new YourImportAbsen, $file);

        return redirect('/absen');
    }

    public function Absen(Request $request)
    {
        $user = Auth::user();
        $selectedKelas = $request->input('kelas');
        $selectedSemester = $request->input('semester');
        
        // Untuk admin: gunakan leftJoin agar bisa melihat semua data termasuk riwayat
        // Untuk walikelas: gunakan join biasa karena hanya perlu data dari kelas mereka
        if ($user->role === 'admin') {
            // Admin: mulai dari tb_absensi untuk melihat semua data termasuk riwayat
            // Filter berdasarkan kolom kelas di tb_absensi, bukan siswa.kelas
            // Ini memastikan data lama siswa yang pindah tetap tersimpan dengan kelas lama
            $query = DB::table('tb_absensi')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_absensi.nis')
                ->leftJoin('kelas', function($join) {
                    // Join dengan kelas berdasarkan kolom kelas di tb_absensi
                    // Jika tb_absensi.kelas NULL, fallback ke siswa.kelas untuk backward compatibility
                    $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_absensi.kelas, siswa.kelas)'));
                })
                ->select('siswa.*', 'kelas.*', 'tb_absensi.*', 'tb_absensi.semester as absensi_semester');
            
            // Admin bisa filter per kelas dan melihat semua data termasuk riwayat
            // Filter berdasarkan kolom kelas di tb_absensi, bukan siswa.kelas
            if ($selectedKelas && $selectedKelas !== 'all') {
                $query->where(function($q) use ($selectedKelas) {
                    $q->where('tb_absensi.kelas', $selectedKelas)
                      ->orWhere(function($subQ) use ($selectedKelas) {
                          // Fallback: jika kolom kelas NULL, gunakan siswa.kelas
                          $subQ->whereNull('tb_absensi.kelas')
                               ->where('siswa.kelas', $selectedKelas);
                      });
                });
            }
            
            // Filter berdasarkan semester jika dipilih (untuk admin)
            if ($selectedSemester && $selectedSemester !== 'all') {
                $query->where(function($q) use ($selectedSemester) {
                    $q->where('tb_absensi.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          // Jika absensi.semester NULL, cek semester siswa
                          $subQ->whereNull('tb_absensi.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            }
        } else {
            // Walikelas: hanya kelas mereka saat ini
            // Hanya tampilkan data dari siswa yang masih di kelas walikelas
            // Filter berdasarkan kolom kelas di tb_absensi untuk menghindari data lama
            if ($user->id_kelas && $user->id_kelas > 0) {
                $query = DB::table('tb_absensi')
                    ->join('siswa', 'siswa.id_siswa', '=', 'tb_absensi.nis')
                    ->join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
                    ->select('siswa.*', 'kelas.*', 'tb_absensi.*', 'tb_absensi.semester as absensi_semester')
                    ->where('siswa.kelas', $user->id_kelas) // Siswa masih di kelas walikelas
                    ->where(function($q) use ($user) {
                        // Hanya ambil data absensi yang kelasnya sesuai dengan kelas siswa saat ini
                        // Jika kolom kelas di tb_absensi NULL, gunakan siswa.kelas (backward compatibility)
                        $q->where('tb_absensi.kelas', $user->id_kelas)
                          ->orWhere(function($subQ) use ($user) {
                              $subQ->whereNull('tb_absensi.kelas')
                                   ->where('siswa.kelas', $user->id_kelas);
                          });
                    });
                
                // Filter berdasarkan semester jika dipilih (untuk walikelas)
                if ($selectedSemester && $selectedSemester !== 'all') {
                    $query->where(function($q) use ($selectedSemester) {
                        $q->where('tb_absensi.semester', $selectedSemester)
                          ->orWhere(function($subQ) use ($selectedSemester) {
                              // Jika absensi.semester NULL, cek semester siswa
                              $subQ->whereNull('tb_absensi.semester')
                                   ->where('siswa.semester', $selectedSemester);
                          });
                    });
                }
            } else {
                $query = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                    ->join('tb_absensi','tb_absensi.nis','=','siswa.id_siswa')
                    ->select('siswa.*','kelas.*','tb_absensi.*', 'tb_absensi.semester as absensi_semester');
            }
        }

        // Sembunyikan siswa yang sudah menjadi alumni
        $this->applySiswaAktifFilter($query);
        
        $absen = $query->orderBy('siswa.nama', 'asc')->get();
        
        // Ambil data kelas untuk filter (hanya untuk admin)
        $kelasList = [];
        if ($user->role === 'admin') {
            $kelasList = $this->kelas->orderBy('kelas', 'asc')
                ->orderBy('namakelas', 'asc')
                ->get();
        }
        
        // Ambil daftar semester untuk filter (untuk walikelas)
        $semesterList = ['Ganjil', 'Genap'];

        return view('absen.index', compact('absen', 'kelasList', 'selectedKelas', 'semesterList', 'selectedSemester'));
    }

    public function editAbsen($id)
    {
        $absen = Absensi::find($id);
        if (!$absen) {
            return redirect('/absen')->with('error', 'Data absensi tidak ditemukan.');
        }
        
        $siswa = Siswa::find($absen->nis);
        return view('absen.edit', compact('absen', 'siswa'));
    }

    public function updateAbsen(Request $request, $id)
    {
        $absen = Absensi::find($id);
        if (!$absen) {
            return redirect('/absen')->with('error', 'Data absensi tidak ditemukan.');
        }

        $this->validate($request, [
            'sakit' => 'required',
            'izin' => 'required',
            'alpha' => 'required',
        ]);

        // PENTING: Jangan update kolom kelas dan semester
        // Kolom ini harus tetap dengan nilai yang sudah ada (kelas/semester saat data dibuat)
        // Ini memastikan data lama siswa yang pindah kelas tidak ter-update
        $absen->sakit = $request->input('sakit');
        $absen->izin = $request->input('izin');
        $absen->alpha = $request->input('alpha');
        $absen->save();

        return redirect('/absen')->with('success', 'Data absensi berhasil diupdate');
    }

    public function deleteAbsen($id)
    {
        $absen = Absensi::find($id);
        if (!$absen) {
            return redirect('/absen')->with('error', 'Data absensi tidak ditemukan.');
        }
        $absen->delete();
        return redirect('/absen')->with('success', 'Data absensi berhasil dihapus');
    }

    public function Ekskul(Request $request)
    {
        $user = Auth::user();
        $selectedKelas = $request->input('kelas');
        $selectedSemester = $request->input('semester');
        
        // Untuk admin: gunakan leftJoin agar bisa melihat semua data termasuk riwayat
        // Untuk walikelas: gunakan join biasa karena hanya perlu data dari kelas mereka
        if ($user->role === 'admin') {
            // Admin: mulai dari tb_ekskul untuk melihat semua data termasuk riwayat
            // Filter berdasarkan kolom kelas di tb_ekskul, bukan siswa.kelas
            // Ini memastikan data lama siswa yang pindah tetap tersimpan dengan kelas lama
            $query = DB::table('tb_ekskul')
                ->join('siswa', 'siswa.id_siswa', '=', 'tb_ekskul.nis')
                ->leftJoin('kelas', function($join) {
                    // Join dengan kelas berdasarkan kolom kelas di tb_ekskul
                    // Jika tb_ekskul.kelas NULL, fallback ke siswa.kelas untuk backward compatibility
                    $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_ekskul.kelas, siswa.kelas)'));
                })
                ->select('siswa.*', 'kelas.*', 'tb_ekskul.*', 'tb_ekskul.semester as ekskul_semester');
            
            // Admin bisa filter per kelas dan melihat semua data termasuk riwayat
            // Filter berdasarkan kolom kelas di tb_ekskul, bukan siswa.kelas
            if ($selectedKelas && $selectedKelas !== 'all') {
                $query->where(function($q) use ($selectedKelas) {
                    $q->where('tb_ekskul.kelas', $selectedKelas)
                      ->orWhere(function($subQ) use ($selectedKelas) {
                          // Fallback: jika kolom kelas NULL, gunakan siswa.kelas
                          $subQ->whereNull('tb_ekskul.kelas')
                               ->where('siswa.kelas', $selectedKelas);
                      });
                });
            }
            
            // Filter berdasarkan semester jika dipilih (untuk admin)
            if ($selectedSemester && $selectedSemester !== 'all') {
                $query->where(function($q) use ($selectedSemester) {
                    $q->where('tb_ekskul.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          // Jika ekskul.semester NULL, cek semester siswa
                          $subQ->whereNull('tb_ekskul.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            }
        } else {
            // Walikelas: hanya kelas mereka saat ini
            // Hanya tampilkan data dari siswa yang masih di kelas walikelas
            // Filter berdasarkan kolom kelas di tb_ekskul untuk menghindari data lama
            if ($user->id_kelas && $user->id_kelas > 0) {
                $query = DB::table('tb_ekskul')
                    ->join('siswa', 'siswa.id_siswa', '=', 'tb_ekskul.nis')
                    ->join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
                    ->select('siswa.*', 'kelas.*', 'tb_ekskul.*', 'tb_ekskul.semester as ekskul_semester')
                    ->where('siswa.kelas', $user->id_kelas) // Siswa masih di kelas walikelas
                    ->where(function($q) use ($user) {
                        // Hanya ambil data ekskul yang kelasnya sesuai dengan kelas siswa saat ini
                        // Jika kolom kelas di tb_ekskul NULL, gunakan siswa.kelas (backward compatibility)
                        $q->where('tb_ekskul.kelas', $user->id_kelas)
                          ->orWhere(function($subQ) use ($user) {
                              $subQ->whereNull('tb_ekskul.kelas')
                                   ->where('siswa.kelas', $user->id_kelas);
                          });
                    });
                
                // Filter berdasarkan semester jika dipilih (untuk walikelas)
                if ($selectedSemester && $selectedSemester !== 'all') {
                    $query->where(function($q) use ($selectedSemester) {
                        $q->where('tb_ekskul.semester', $selectedSemester)
                          ->orWhere(function($subQ) use ($selectedSemester) {
                              // Jika ekskul.semester NULL, cek semester siswa
                              $subQ->whereNull('tb_ekskul.semester')
                                   ->where('siswa.semester', $selectedSemester);
                          });
                    });
                }
            } else {
                $query = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                    ->join('tb_ekskul','tb_ekskul.nis','=','siswa.id_siswa')
                    ->select('siswa.*','kelas.*','tb_ekskul.*');
            }
        }

        // Sembunyikan siswa yang sudah menjadi alumni
        $this->applySiswaAktifFilter($query);
        
        $ekskul = $query->orderBy('siswa.nama', 'asc')->get();
        
        // Ambil data kelas untuk filter (hanya untuk admin)
        $kelasList = [];
        if ($user->role === 'admin') {
            $kelasList = $this->kelas->orderBy('kelas', 'asc')
                ->orderBy('namakelas', 'asc')
                ->get();
        }
        
        // Ambil daftar semester untuk filter (untuk walikelas)
        $semesterList = ['Ganjil', 'Genap'];

        return view('ekskul.index', compact('ekskul', 'kelasList', 'selectedKelas', 'semesterList', 'selectedSemester'));
    }

    public function editEkskul($id)
    {
        $ekskul = Ekskul::find($id);
        if (!$ekskul) {
            return redirect('/ekskul')->with('error', 'Data ekstrakurikuler tidak ditemukan.');
        }
        
        $siswa = Siswa::find($ekskul->nis);
        return view('ekskul.edit', compact('ekskul', 'siswa'));
    }

    public function updateEkskul(Request $request, $id)
    {
        $ekskul = Ekskul::find($id);
        if (!$ekskul) {
            return redirect('/ekskul')->with('error', 'Data ekstrakurikuler tidak ditemukan.');
        }

        $this->validate($request, [
            'namaekskul' => 'nullable',
            'ket' => 'nullable',
            'namaekskul2' => 'nullable',
            'ket2' => 'nullable',
            'namaekskul3' => 'nullable',
            'ket3' => 'nullable',
        ]);

        // PENTING: Jangan update kolom kelas dan semester
        // Kolom ini harus tetap dengan nilai yang sudah ada (kelas/semester saat data dibuat)
        // Ini memastikan data lama siswa yang pindah kelas tidak ter-update
        $ekskul->namaekskul = $request->input('namaekskul');
        $ekskul->ket = $request->input('ket');
        $ekskul->namaekskul2 = $request->input('namaekskul2');
        $ekskul->ket2 = $request->input('ket2');
        $ekskul->namaekskul3 = $request->input('namaekskul3');
        $ekskul->ket3 = $request->input('ket3');
        $ekskul->save();

        return redirect('/ekskul')->with('success', 'Data ekstrakurikuler berhasil diupdate');
    }

    public function deleteEkskul($id)
    {
        $ekskul = Ekskul::find($id);
        if (!$ekskul) {
            return redirect('/ekskul')->with('error', 'Data ekstrakurikuler tidak ditemukan.');
        }
        $ekskul->delete();
        return redirect('/ekskul')->with('success', 'Data ekstrakurikuler berhasil dihapus');
    }

    public function deleteAllAbsen()
    {
        // Hanya admin yang bisa menghapus semua data absensi
        $user = Auth::user();
        if ($user->role !== 'admin') {
            return redirect('/absen')->with('error', 'Anda tidak memiliki izin untuk menghapus semua data absensi.');
        }

        try {
            $deletedCount = Absensi::count();
            Absensi::truncate();
            
            return redirect('/absen')->with('success', "Semua data absensi ($deletedCount record) berhasil dihapus.");
        } catch (\Exception $e) {
            \Log::error('Error truncating absensi table: ' . $e->getMessage());
            return redirect('/absen')->with('error', 'Gagal menghapus semua data absensi: ' . $e->getMessage());
        }
    }

    public function deleteAllEkskul()
    {
        // Hanya admin yang bisa menghapus semua data ekstrakurikuler
        $user = Auth::user();
        if ($user->role !== 'admin') {
            return redirect('/ekskul')->with('error', 'Anda tidak memiliki izin untuk menghapus semua data ekstrakurikuler.');
        }

        try {
            $deletedCount = Ekskul::count();
            Ekskul::truncate();
            
            return redirect('/ekskul')->with('success', "Semua data ekstrakurikuler ($deletedCount record) berhasil dihapus.");
        } catch (\Exception $e) {
            \Log::error('Error truncating ekskul table: ' . $e->getMessage());
            return redirect('/ekskul')->with('error', 'Gagal menghapus semua data ekstrakurikuler: ' . $e->getMessage());
        }
    }

    public function deleteAbsenByFilter(Request $request)
    {
        // Hanya admin yang bisa menghapus absensi berdasarkan filter
        $user = Auth::user();
        if ($user->role !== 'admin') {
            return redirect('/absen')->with('error', 'Anda tidak memiliki izin untuk menghapus data absensi.');
        }

        $selectedKelas = $request->input('kelas');
        $selectedSemester = $request->input('semester');

        // Validasi: minimal harus ada satu filter yang dipilih
        if (($selectedKelas === null || $selectedKelas === 'all') && ($selectedSemester === null || $selectedSemester === 'all')) {
            return redirect('/absen')->with('error', 'Silakan pilih minimal satu filter (Kelas atau Semester) untuk menghapus data absensi.');
        }

        try {
            // Query untuk menghapus absensi berdasarkan filter
            $query = Absensi::query();

            // Filter berdasarkan kelas
            if ($selectedKelas && $selectedKelas !== 'all') {
                $query->where('kelas', $selectedKelas);
            }

            // Filter berdasarkan semester
            if ($selectedSemester && $selectedSemester !== 'all') {
                $query->where('semester', $selectedSemester);
            }

            // Hitung jumlah data yang akan dihapus
            $deletedCount = $query->count();

            if ($deletedCount == 0) {
                return redirect('/absen')->with('info', 'Tidak ada data absensi yang sesuai dengan filter yang dipilih.');
            }

            // Hapus data
            $query->delete();

            // Buat pesan sukses dengan detail filter
            $filterDetails = [];
            if ($selectedKelas && $selectedKelas !== 'all') {
                $kelas = Kelas::find($selectedKelas);
                $filterDetails[] = 'Kelas: ' . ($kelas ? $kelas->namakelas : $selectedKelas);
            }
            if ($selectedSemester && $selectedSemester !== 'all') {
                $filterDetails[] = 'Semester: ' . $selectedSemester;
            }

            $message = "Data absensi berhasil dihapus. ($deletedCount record)";
            if (!empty($filterDetails)) {
                $message .= " - Filter: " . implode(', ', $filterDetails);
            }

            return redirect('/absen')->with('success', $message);
        } catch (\Exception $e) {
            return redirect('/absen')->with('error', 'Gagal menghapus data absensi: ' . $e->getMessage());
        }
    }

    public function deleteEkskulByFilter(Request $request)
    {
        // Hanya admin yang bisa menghapus ekstrakurikuler berdasarkan filter
        $user = Auth::user();
        if ($user->role !== 'admin') {
            return redirect('/ekskul')->with('error', 'Anda tidak memiliki izin untuk menghapus data ekstrakurikuler.');
        }

        $selectedKelas = $request->input('kelas');
        $selectedSemester = $request->input('semester');

        // Validasi: minimal harus ada satu filter yang dipilih
        if (($selectedKelas === null || $selectedKelas === 'all') && ($selectedSemester === null || $selectedSemester === 'all')) {
            return redirect('/ekskul')->with('error', 'Silakan pilih minimal satu filter (Kelas atau Semester) untuk menghapus data ekstrakurikuler.');
        }

        try {
            // Query untuk menghapus ekstrakurikuler berdasarkan filter
            $query = Ekskul::query();

            // Filter berdasarkan kelas
            if ($selectedKelas && $selectedKelas !== 'all') {
                $query->where('kelas', $selectedKelas);
            }

            // Filter berdasarkan semester
            if ($selectedSemester && $selectedSemester !== 'all') {
                $query->where('semester', $selectedSemester);
            }

            // Hitung jumlah data yang akan dihapus
            $deletedCount = $query->count();

            if ($deletedCount == 0) {
                return redirect('/ekskul')->with('info', 'Tidak ada data ekstrakurikuler yang sesuai dengan filter yang dipilih.');
            }

            // Hapus data
            $query->delete();

            // Buat pesan sukses dengan detail filter
            $filterDetails = [];
            if ($selectedKelas && $selectedKelas !== 'all') {
                $kelas = Kelas::find($selectedKelas);
                $filterDetails[] = 'Kelas: ' . ($kelas ? $kelas->namakelas : $selectedKelas);
            }
            if ($selectedSemester && $selectedSemester !== 'all') {
                $filterDetails[] = 'Semester: ' . $selectedSemester;
            }

            $message = "Data ekstrakurikuler berhasil dihapus. ($deletedCount record)";
            if (!empty($filterDetails)) {
                $message .= " - Filter: " . implode(', ', $filterDetails);
            }

            return redirect('/ekskul')->with('success', $message);
        } catch (\Exception $e) {
            return redirect('/ekskul')->with('error', 'Gagal menghapus data ekstrakurikuler: ' . $e->getMessage());
        }
    }

    public function importEkskul(Request $request)
    {
        $file = $request->file('excel_file');

        $data = Excel::import(new YourImportEkskul, $file);


        return redirect('/ekskul');
    }



    public function raport(){
        $user = Auth::user();
        
        // Redirect siswa ke controller khusus siswa
        if ($user->role === 'siswa') {
            $siswaId = $user->reference_id ?? null;
            if (!$siswaId) {
                return redirect('/dashboard')->with('error', 'Data siswa tidak ditemukan.');
            }
            return redirect('/siswa/raport/'.$siswaId.'/select');
        }
        
        // Jika admin, tampilkan daftar kelas untuk dipilih
        if ($user->role === 'admin') {
            $kelas = $this->kelas->orderBy('kelas', 'asc')
                ->orderBy('namakelas', 'asc')
                ->get();
            return view('raport.select_kelas', compact('kelas'));
        }
        
        // Jika guru, langsung ke raport kelas mereka dengan filter semester default (Ganjil)
        if ($user->id_kelas) {
            return redirect('/raport/kelas/'.$user->id_kelas.'?semester=Ganjil');
        }
        
        return redirect('/dashboard')->with('error', 'Anda tidak memiliki kelas yang ditugaskan.');
    }

    public function raportKelas($id, Request $request){
        $user = Auth::user();
        
        // Validasi: jika bukan admin, pastikan id_kelas sesuai dengan user
        if ($user->role !== 'admin' && $user->id_kelas != $id) {
            return redirect('/raport')->with('error', 'Anda tidak memiliki akses ke kelas ini.');
        }
        
        $kelas = Kelas::find($id);
        if (!$kelas) {
            return redirect('/raport')->with('error', 'Kelas tidak ditemukan.');
        }
        
        // Ambil semester dari request (untuk walikelas)
        // Default ke "Ganjil" jika tidak ada yang dipilih
        $selectedSemester = $request->input('semester', 'Ganjil');
        
        // PERBAIKAN: Hapus JOIN dengan tb_walas untuk menghindari duplicate
        // Tampilkan semua siswa di kelas (tidak filter berdasarkan semester siswa saat ini)
        // Filter semester akan digunakan saat cetak raport untuk menentukan data yang ditampilkan
        $query = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
            ->select('siswa.*','kelas.namakelas','kelas.id_kelas')
            ->where('kelas.id_kelas', $id);

        // Sembunyikan siswa alumni dari daftar raport kelas
        $this->applySiswaAktifFilter($query);
        
        $walas = $query->orderBy('siswa.nama', 'asc')->get();
        
        // Ambil daftar semester untuk filter (untuk walikelas)
        $semesterList = ['Ganjil', 'Genap'];

        return view('raport.index',compact('walas', 'kelas', 'id', 'semesterList', 'selectedSemester'));
    }

    public function downloadAllRaport($id){
        $user = Auth::user();
        
        // Hanya admin yang bisa download semua raport
        if ($user->role !== 'admin') {
            return redirect('/raport')->with('error', 'Anda tidak memiliki akses untuk mendownload semua raport. Fitur ini hanya tersedia untuk admin.');
        }
        
        $kelas = Kelas::find($id);
        if (!$kelas) {
            return redirect('/raport')->with('error', 'Kelas tidak ditemukan.');
        }
        
        $siswaList = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
        ->select('siswa.*','kelas.namakelas','tb_walas.id_kelas')
        ->where('kelas.id_kelas', $id)
        ->whereRaw("
            COALESCE(
                (
                    SELECT r.status
                    FROM tb_riwayat_kelas_semester r
                    WHERE r.id_siswa = siswa.id_siswa
                    ORDER BY r.id DESC
                    LIMIT 1
                ),
                'aktif'
            ) != 'selesai'
        ")
        ->orderBy('siswa.nama', 'asc')
        ->get();

        if ($siswaList->isEmpty()) {
            return redirect('/raport/kelas/'.$id)->with('error', 'Tidak ada siswa di kelas ini.');
        }

        // Buat direktori temporary untuk menyimpan file
        $tempDirName = 'temp_raport_' . time();
        $storageAppDir = storage_path('app');
        
        // Pastikan direktori storage/app ada
        if (!file_exists($storageAppDir)) {
            $created = @mkdir($storageAppDir, 0755, true);
            if (!$created) {
                return redirect('/raport/kelas/'.$id)->with('error', 'Gagal membuat direktori storage/app. Pastikan folder storage memiliki permission write.');
            }
        }
        
        // Buat direktori temporary
        $tempDir = $storageAppDir . DIRECTORY_SEPARATOR . $tempDirName;
        if (!file_exists($tempDir)) {
            $created = @mkdir($tempDir, 0755, true);
            if (!$created) {
                return redirect('/raport/kelas/'.$id)->with('error', 'Gagal membuat direktori temporary: ' . $tempDir . '. Pastikan folder storage/app memiliki permission write.');
            }
        }
        
        // Verifikasi direktori dapat ditulis
        if (!is_writable($tempDir)) {
            return redirect('/raport/kelas/'.$id)->with('error', 'Direktori temporary tidak dapat ditulis: ' . $tempDir);
        }

        try {
            // Generate raport untuk setiap siswa
            foreach ($siswaList as $siswa) {
                // Persiapkan data siswa lengkap untuk raport (termasuk konsentrasi keahlian)
                // Ambil data siswa terbaru dari database untuk memastikan data lengkap
                $siswaData = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                    ->select('siswa.*','kelas.*','kelas.id_kelas as kelas_id_kelas')
                    ->where('siswa.id_siswa','=',$siswa->id_siswa)
                    ->first();
                
                if (!$siswaData) {
                    continue; // Skip jika data tidak ditemukan
                }
                
                // Ambil data keahlian dari siswa
                $keahlianDariSiswa = $siswaData->keahlian ?? '-';
                $programKeahlianDariSiswa = $siswaData->program_keahlian ?? null;
                $tahunPelajaranDariSiswa = $siswaData->tahun_pelajaran ?? '2025/2026';
                $semesterDariSiswa = $siswaData->semester ?? 'Ganjil';
                
                // Jika keahlian masih '-', coba ambil ulang dari database
                if ($keahlianDariSiswa == '-' || empty($keahlianDariSiswa)) {
                    $siswaRefresh = Siswa::find($siswa->id_siswa);
                    if ($siswaRefresh) {
                        $keahlianDariSiswa = $siswaRefresh->keahlian ?? '-';
                        $programKeahlianDariSiswa = $siswaRefresh->program_keahlian ?? null;
                        $tahunPelajaranDariSiswa = $siswaRefresh->tahun_pelajaran ?? '2025/2026';
                        $semesterDariSiswa = $siswaRefresh->semester ?? 'Ganjil';
                    }
                }
                
                // Convert ke array untuk memastikan data bisa diakses sebagai array di view
                $siswaDataArray = [
                    'id_siswa' => $siswaData->id_siswa ?? $siswa->id_siswa ?? null,
                    'nis' => $siswaData->nis ?? $siswa->nis ?? null,
                    'nama' => $siswaData->nama ?? $siswa->nama ?? null,
                    'kelas' => $siswaData->kelas ?? $siswa->kelas ?? null,
                    'fase' => $siswaData->fase ?? $siswa->fase ?? null,
                    'namakelas' => $siswaData->namakelas ?? $siswa->namakelas ?? null,
                    'id_kelas' => $siswaData->kelas_id_kelas ?? $siswaData->id_kelas ?? $siswaData->kelas ?? null,
                    'semester' => $semesterDariSiswa,
                    'program_keahlian' => $programKeahlianDariSiswa,
                    'keahlian' => $keahlianDariSiswa,
                    'tahun_pelajaran' => $tahunPelajaranDariSiswa,
                    'tanggal_raport' => $siswaData->tanggal_raport ?? null,
                ];
                
                // Convert single result to collection untuk compatibility dengan view
                $walas = collect([$siswaDataArray]);
                
                $mapelnilai = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                ->join('tb_nilai','tb_nilai.nis','=','siswa.id_siswa')
                ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
                ->select('siswa.*','kelas.namakelas','tb_walas.*','tb_mapel.*','tb_nilai.*')
                ->where('siswa.id_siswa','=',$siswa->id_siswa)
                ->where('tb_mapel.jenis_mapel','=','UMUM')
                ->orderBy('tb_mapel.urutan_mapel', 'asc')
                ->get();

                $mulok = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                ->join('tb_nilai','tb_nilai.nis','=','siswa.id_siswa')
                ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
                ->select('siswa.*','kelas.namakelas','tb_walas.*','tb_mapel.*','tb_nilai.*')
                ->where('siswa.id_siswa','=',$siswa->id_siswa)
                ->where('tb_mapel.jenis_mapel','=','MULOK')
                ->get();

                $pilihan = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                ->join('tb_nilai','tb_nilai.nis','=','siswa.id_siswa')
                ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
                ->select('siswa.*','kelas.namakelas','tb_walas.*','tb_mapel.*','tb_nilai.*')
                ->where('siswa.id_siswa','=',$siswa->id_siswa)
                ->where('tb_mapel.jenis_mapel','=','MAPIL')
                ->get();

                $mapeljur = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                ->join('tb_nilai','tb_nilai.nis','=','siswa.id_siswa')
                ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
                ->select('siswa.*','kelas.namakelas','tb_walas.*','tb_mapel.*','tb_nilai.*')
                ->where('siswa.id_siswa','=',$siswa->id_siswa)
                ->where('tb_mapel.jenis_mapel','=','JURUSAN')
                ->orderBy('tb_mapel.urutan_mapel', 'asc')
                ->get();

                $mapelpkk = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                ->join('tb_nilai','tb_nilai.nis','=','siswa.id_siswa')
                ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
                ->select('siswa.*','kelas.namakelas','tb_walas.*','tb_mapel.*','tb_nilai.*')
                ->where('siswa.id_siswa','=',$siswa->id_siswa)
                ->where('tb_mapel.jenis_mapel','=','PKK')
                ->get();
                
                $mapelpkl = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
                ->join('tb_nilai','tb_nilai.nis','=','siswa.id_siswa')
                ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
                ->select('siswa.*','kelas.namakelas','tb_walas.*','tb_mapel.*','tb_nilai.*')
                ->where('siswa.id_siswa','=',$siswa->id_siswa)
                ->where('tb_mapel.jenis_mapel','=','PKL')
                ->get();

                $ekskul = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->join('tb_ekskul','tb_ekskul.nis','=','siswa.id_siswa')
                ->select('siswa.*','kelas.*','tb_ekskul.*')
                ->where('siswa.id_siswa','=',$siswa->id_siswa)
                ->get();

                $absen = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
                ->join('tb_absensi','tb_absensi.nis','=','siswa.id_siswa')
                ->select('siswa.*','kelas.*','tb_absensi.*')
                ->where('siswa.id_siswa','=',$siswa->id_siswa)
                ->get();

                $guru = $this->guru->all();
                $kelasData = $this->kelas->orderBy('kelas', 'asc')
                    ->orderBy('namakelas', 'asc')
                    ->get();

                // Render view ke HTML
                $html = view('raport.print', compact('walas', 'mapelnilai','mapeljur','absen','ekskul','guru','kelasData','mulok','pilihan','mapelpkk','mapelpkl'))->render();
                
                // Bersihkan nama file dari karakter yang tidak valid untuk Windows
                $cleanNama = preg_replace('/[<>:"|?*\/\\\\]/', '_', $siswa->nama);
                $cleanNama = trim($cleanNama);
                $cleanNama = preg_replace('/\s+/', '_', $cleanNama); // Replace spaces with underscore
                $cleanNis = preg_replace('/[<>:"|?*\/\\\\]/', '_', $siswa->nis ?? '');
                $cleanNis = trim($cleanNis);
                
                // Pastikan nama file tidak kosong
                if (empty($cleanNama)) {
                    $cleanNama = 'Siswa_' . $siswa->id_siswa;
                }
                if (empty($cleanNis)) {
                    $cleanNis = 'NIS_' . $siswa->id_siswa;
                }
                
                // Simpan HTML ke file
                $filename = $cleanNama . '_' . $cleanNis . '.html';
                $filepath = $tempDir . DIRECTORY_SEPARATOR . $filename;
                
                // Pastikan direktori ada sebelum menulis
                if (!is_dir($tempDir)) {
                    throw new \Exception("Direktori temporary tidak ada: " . $tempDir);
                }
                
                $written = @file_put_contents($filepath, $html);
                if ($written === false) {
                    $error = error_get_last();
                    throw new \Exception("Gagal menulis file: " . $filepath . ". Error: " . ($error['message'] ?? 'Unknown error'));
                }
            }

            // Buat ZIP file
            $cleanKelasName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $kelas->namakelas);
            $zipFilename = 'Raport_' . $cleanKelasName . '_' . date('Y-m-d') . '.zip';
            $zipPath = storage_path('app' . DIRECTORY_SEPARATOR . $zipFilename);
            
            $zip = new ZipArchive();
            $zipResult = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($zipResult === TRUE) {
                // Tambahkan semua file HTML ke ZIP
                $files = glob($tempDir . DIRECTORY_SEPARATOR . '*.html');
                if (empty($files)) {
                    throw new \Exception("Tidak ada file HTML yang dihasilkan.");
                }
                foreach ($files as $file) {
                    if (file_exists($file)) {
                        $zip->addFile($file, basename($file));
                    }
                }
                $zip->close();
            } else {
                throw new \Exception("Gagal membuat file ZIP. Error code: " . $zipResult);
            }

            // Hapus direktori temporary
            $this->deleteDirectory($tempDir);

            // Download ZIP file
            return Response::download($zipPath, $zipFilename)->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            // Hapus direktori temporary jika ada error
            if (file_exists($tempDir)) {
                $this->deleteDirectory($tempDir);
            }
            \Log::error('Error generating raport ZIP: ' . $e->getMessage());
            return redirect('/raport/kelas/'.$id)->with('error', 'Gagal membuat file ZIP: ' . $e->getMessage());
        }
    }

    private function deleteDirectory($dir) {
        if (!file_exists($dir)) {
            return true;
        }
        if (!is_dir($dir)) {
            return unlink($dir);
        }
        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }
            if (!$this->deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) {
                return false;
            }
        }
        return rmdir($dir);
    }

    public function ledgerindex(){
        $user = Auth::user();
        
        // Jika admin, tampilkan daftar kelas untuk dipilih
        if ($user->role === 'admin') {
            $kelas = $this->kelas->orderBy('kelas', 'asc')
                ->orderBy('namakelas', 'asc')
                ->get();
            return view('ledger.select_kelas', compact('kelas'));
        }
        
        // Jika guru, langsung ke ledger kelas mereka dengan filter semester default (Ganjil)
        if ($user->id_kelas) {
            return redirect('/ledger/'.$user->id_kelas.'?semester=Ganjil');
        }
        
        return redirect('/dashboard')->with('error', 'Anda tidak memiliki kelas yang ditugaskan.');
    }
    

    /**
     * Tampilkan pilihan kelas dan semester untuk siswa melihat raport
     */
    public function selectRaportSiswa($id)
    {
        $user = Auth::user();
        
        // Redirect siswa ke controller khusus siswa
        if ($user->role === 'siswa') {
            return app(SiswaNilaiController::class)->selectRaportSiswa($id);
        }
        
        // Untuk admin/guru, tetap gunakan logika lama
        // Ambil data siswa
        $siswa = Siswa::find($id);
        if (!$siswa) {
            return redirect('/raport')->with('error', 'Data siswa tidak ditemukan.');
        }
        
        // Ambil riwayat kelas dan semester dari tabel tb_riwayat_kelas_semester jika ada
        $riwayatKelasSemester = collect();
        $riwayatDetail = collect();
        
        try {
            $riwayatDetail = \App\Models\RiwayatKelasSemester::where('id_siswa', $id)
                ->with('kelas')
                ->orderBy('tanggal_mulai', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();
            
            if ($riwayatDetail->isNotEmpty()) {
                // Konversi ke format yang sama dengan data dari tb_nilai
                foreach ($riwayatDetail as $item) {
                    $riwayatKelasSemester->push((object)[
                        'kelas' => $item->id_kelas,
                        'semester' => $item->semester,
                        'tahun_pelajaran' => $item->tahun_pelajaran,
                        'tanggal_mulai' => $item->tanggal_mulai,
                        'tanggal_selesai' => $item->tanggal_selesai,
                        'status' => $item->status,
                        'keterangan' => $item->keterangan
                    ]);
                }
            }
        } catch (\Exception $e) {
            // Jika tabel belum ada, gunakan data dari tb_nilai
        }
        
        // Jika belum ada riwayat dari tabel, ambil dari tb_nilai
        if ($riwayatKelasSemester->isEmpty()) {
            // Ambil semua kelas dan semester yang pernah diikuti siswa (dari data nilai)
            $riwayatKelasSemester = DB::table('tb_nilai')
                ->where('nis', $id)
                ->whereNotNull('kelas')
                ->whereNotNull('semester')
                ->where('kelas', '!=', '')
                ->where('semester', '!=', '')
                ->select('kelas', 'semester')
                ->distinct()
                ->orderBy('kelas', 'asc')
                ->orderBy('semester', 'asc')
                ->get();
            
            // Ambil semua kelas yang pernah diikuti siswa
            $semuaKelasSiswa = DB::table('tb_nilai')
                ->where('nis', $id)
                ->select('kelas')
                ->distinct()
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->pluck('kelas')
                ->toArray();
            
            // Tambahkan kelas dan semester saat ini jika belum ada di riwayat
            $kelasSaatIni = $siswa->kelas;
            $semesterSaatIni = $siswa->semester ?? 'Ganjil';
            
            if ($kelasSaatIni) {
                $sudahAda = $riwayatKelasSemester->contains(function ($item) use ($kelasSaatIni, $semesterSaatIni) {
                    return $item->kelas == $kelasSaatIni && $item->semester == $semesterSaatIni;
                });
                
                if (!$sudahAda) {
                    $riwayatKelasSemester->push((object)[
                        'kelas' => $kelasSaatIni,
                        'semester' => $semesterSaatIni
                    ]);
                }
            }
            
            // Jika ada kelas yang tidak ada di riwayat, tambahkan dengan semester default
            foreach ($semuaKelasSiswa as $kelasId) {
                if ($kelasId && $kelasId != $kelasSaatIni) {
                    $sudahAdaKelas = $riwayatKelasSemester->contains(function ($item) use ($kelasId) {
                        return $item->kelas == $kelasId;
                    });
                    
                    if (!$sudahAdaKelas) {
                        $riwayatKelasSemester->push((object)[
                            'kelas' => $kelasId,
                            'semester' => 'Ganjil'
                        ]);
                    }
                }
            }
            
            // Sort ulang setelah menambahkan data
            $riwayatKelasSemester = $riwayatKelasSemester->sortBy(function($item) {
                return [$item->kelas, $item->semester];
            })->values();
        }
        
        // Ambil nama kelas untuk setiap id_kelas
        $kelasIds = $riwayatKelasSemester->pluck('kelas')->unique()->filter()->toArray();
        $kelasList = collect();
        if (!empty($kelasIds)) {
            $kelasList = Kelas::whereIn('id_kelas', $kelasIds)->get()->keyBy('id_kelas');
        }
        
        $kelasSaatIni = $siswa->kelas;
        $semesterSaatIni = $siswa->semester ?? 'Ganjil';
        
        return view('raport.select_kelas_semester_siswa', compact('siswa', 'riwayatKelasSemester', 'riwayatDetail', 'kelasList', 'kelasSaatIni', 'semesterSaatIni'));
    }

    public function print($id, Request $request){
        $user = Auth::user();
        
        // Redirect siswa ke controller khusus siswa
        if ($user->role === 'siswa') {
            return app(SiswaNilaiController::class)->printRaport($id, $request);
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
            if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
                return redirect('/raport/kelas/'.$user->id_kelas)->with('error', 'Data siswa tidak ditemukan.');
            }
            return redirect('/raport')->with('error', 'Data siswa tidak ditemukan.');
        }
        
        // Validasi untuk walikelas: pastikan siswa masih di kelas mereka
        if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            // Gunakan id_kelas dari join (kelas_id_kelas) atau kelas dari siswa
            $idKelasSiswaSaatIni = (int)($siswaData->kelas_id_kelas ?? $siswaData->id_kelas ?? $siswaData->kelas ?? 0);
            
            if ($idKelasSiswaSaatIni != $user->id_kelas) {
                return redirect('/raport/kelas/'.$user->id_kelas)->with('error', 'Anda tidak memiliki akses untuk melihat raport siswa ini. Siswa ini tidak berada di kelas Anda saat ini.');
            }
            // Untuk walikelas, selalu gunakan kelas saat ini siswa (tidak bisa melihat kelas lama)
            // Tapi izinkan melihat semester lama jika parameter semester ada
            $kelasDipilih = null; // Paksa menggunakan kelas saat ini
            // Jika semester dipilih, gunakan semester yang dipilih (untuk melihat semester lama)
            // Jika tidak, gunakan semester saat ini siswa
            if (!$semesterDipilih) {
                $semesterDipilih = null; // Akan menggunakan semester saat ini
            }
        }
        
        // Tentukan kelas dan semester yang akan digunakan
        // Ambil langsung dari object siswa untuk memastikan data terbaru
        // Untuk walikelas dan admin, gunakan id_kelas dari join untuk konsistensi
        if (($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) || $user->role === 'admin') {
            // Walikelas dan Admin: gunakan id_kelas dari join atau kelas dari siswa
            $kelasSaatIni = (int)($siswaData->kelas_id_kelas ?? $siswaData->id_kelas ?? $siswaData->kelas ?? 0);
        } else {
            $kelasSaatIni = (int)($siswaData->kelas ?? $siswaData['kelas'] ?? 0);
        }
        $semesterSaatIni = $siswaData->semester ?? $siswaData['semester'] ?? 'Ganjil';
        
        // Jika kelas dipilih, gunakan kelas yang dipilih, jika tidak gunakan kelas saat ini
        // Untuk admin: jika ada kelas yang dipilih, gunakan kelas yang dipilih (untuk melihat kelas lama)
        // Untuk walikelas: selalu gunakan kelas saat ini, tapi bisa gunakan semester yang dipilih
        if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            $kelasSiswa = $kelasSaatIni;
            // Jika semester dipilih, gunakan semester yang dipilih (untuk melihat semester lama)
            // Jika tidak, gunakan semester saat ini
            $semesterSiswa = $semesterDipilih ?? $semesterSaatIni;
        } else {
            $kelasSiswa = $kelasDipilih ? (int)$kelasDipilih : $kelasSaatIni;
            $semesterSiswa = $semesterDipilih ?? $semesterSaatIni;
        }
        
        // Tentukan apakah ini raport kelas saat ini atau kelas lama
        // Untuk walikelas: selalu raport kelas saat ini, tapi bisa semester lama jika dipilih
        // Untuk admin: jika ada kelas yang dipilih dan berbeda dengan kelas saat ini, maka ini raport kelas lama
        if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            // Untuk walikelas, cek apakah semester yang dipilih berbeda dengan semester saat ini
            $isRaportKelasSaatIni = (!$semesterDipilih || $semesterSiswa == $semesterSaatIni);
        } else {
            $isRaportKelasSaatIni = (!$kelasDipilih || $kelasSiswa == $kelasSaatIni);
        }
        
        // Ambil data historis dari nilai pertama di kelas/semester yang dipilih (jika bukan kelas saat ini)
        $nilaiPertama = null;
        if (!$isRaportKelasSaatIni) {
            $nilaiPertama = Nilai::where('nis', $id)
                ->where('kelas', $kelasSiswa)
                ->where('semester', $semesterSiswa)
                ->first();
        }
        
        // Jika melihat raport kelas saat ini, SELALU gunakan data siswa saat ini (termasuk konsentrasi keahlian yang baru)
        // Jika melihat raport kelas lama, gunakan data historis dari nilai
        if ($isRaportKelasSaatIni) {
            // PERBAIKAN: Untuk admin atau guru, gunakan semester yang dipilih jika tersedia
            // supaya header raport dan informasi siswa mencerminkan semester yang diminta.
            if ($user->role === 'admin') {
                // Ambil data siswa langsung dari database dengan fresh query (tanpa cache)
                $siswaFresh = Siswa::where('id_siswa', $id)->first();
                if ($siswaFresh) {
                    $semesterDariNilai = $semesterDipilih ?? $siswaFresh->semester ?? $semesterSaatIni;
                    $programKeahlianDariNilai = $siswaFresh->program_keahlian ?? null;
                    $keahlianDariNilai = $siswaFresh->keahlian ?? '-';
                    $tahunPelajaranDariNilai = $siswaFresh->tahun_pelajaran ?? '2025/2026';
                } else {
                    // Fallback jika tidak ditemukan
                    $semesterDariNilai = $semesterDipilih ?? $semesterSaatIni;
                    $programKeahlianDariNilai = $siswaData->program_keahlian ?? null;
                    $keahlianDariNilai = $siswaData->keahlian ?? '-';
                    $tahunPelajaranDariNilai = $siswaData->tahun_pelajaran ?? '2025/2026';
                }
            } else {
                // Untuk role lain, gunakan data dari join
                $semesterDariNilai = $semesterDipilih ?? $semesterSaatIni;
                // Ambil langsung dari property object siswa untuk memastikan data terbaru
                $programKeahlianDariNilai = $siswaData->program_keahlian ?? null;
                $keahlianDariNilai = $siswaData->keahlian ?? '-';
                $tahunPelajaranDariNilai = $siswaData->tahun_pelajaran ?? '2025/2026';
                
                // Debug: Pastikan kita menggunakan data siswa saat ini
                // Jika keahlian masih '-', coba ambil ulang dari database
                if ($keahlianDariNilai == '-' || empty($keahlianDariNilai)) {
                    $siswaRefresh = Siswa::find($id);
                    if ($siswaRefresh) {
                        $keahlianDariNilai = $siswaRefresh->keahlian ?? '-';
                        $programKeahlianDariNilai = $siswaRefresh->program_keahlian ?? null;
                        $tahunPelajaranDariNilai = $siswaRefresh->tahun_pelajaran ?? '2025/2026';
                    }
                }
            }
        } else {
            // Gunakan data historis dari nilai untuk raport kelas lama
            if ($nilaiPertama) {
                $semesterDariNilai = $nilaiPertama->semester ?? $semesterSiswa;
                $programKeahlianDariNilai = $nilaiPertama->program_keahlian ?? null;
                $keahlianDariNilai = $nilaiPertama->keahlian ?? '-';
                $tahunPelajaranDariNilai = $nilaiPertama->tahun_pelajaran ?? '2025/2026';
            } else {
                // Jika tidak ada nilai, gunakan data siswa saat ini sebagai fallback
                $semesterDariNilai = $semesterSaatIni;
                $programKeahlianDariNilai = $siswaData->program_keahlian ?? null;
                $keahlianDariNilai = $siswaData->keahlian ?? '-';
                $tahunPelajaranDariNilai = $siswaData->tahun_pelajaran ?? '2025/2026';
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
        
        // PERBAIKAN: Untuk admin, pastikan data keahlian selalu terisi
        // Jika masih kosong atau '-', ambil ulang dari database sekali lagi
        if ($user->role === 'admin' && (empty($keahlianDariNilai) || $keahlianDariNilai == '-' || $keahlianDariNilai == null)) {
            $siswaFinalCheck = Siswa::where('id_siswa', $id)->first();
            if ($siswaFinalCheck && !empty($siswaFinalCheck->keahlian) && $siswaFinalCheck->keahlian != '-') {
                $keahlianDariNilai = $siswaFinalCheck->keahlian;
                $programKeahlianDariNilai = $siswaFinalCheck->program_keahlian ?? $programKeahlianDariNilai;
                $tahunPelajaranDariNilai = $siswaFinalCheck->tahun_pelajaran ?? $tahunPelajaranDariNilai;
            }
        }
        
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
            'tanggal_raport' => $siswaData->tanggal_raport ?? $siswaData['tanggal_raport'] ?? null,
        ];
        
        // Convert single result to collection untuk compatibility dengan view
        $walas = collect([$siswaDataArray]);
        
        // PERBAIKAN: Ambil walas yang sesuai dengan kelas yang dipilih
        $idKelasSiswa = $siswaData->kelas_id_kelas ?? $siswaData->id_kelas ?? $siswaData->kelas ?? null;
        $walikelas = Walas::where('id_kelas', $idKelasSiswa)->first();
        
        // Jika tidak ada walas untuk kelas ini, ambil walas pertama (fallback)
        if (!$walikelas) {
            $walikelas = Walas::where('id_kelas', '>', 0)->first();
        }
 
        // Filter nilai berdasarkan kelas dan semester yang dipilih
        // PERBAIKAN: Query langsung dari tb_nilai untuk menghindari masalah join dengan siswa.kelas
        // Cek dulu apakah ada nilai dengan kelas/semester yang sesuai
        $cekAdaNilaiDenganKelasSemester = DB::table('tb_nilai')
            ->where('nis', $id)
            ->where('kelas', $kelasSiswa)
            ->where('semester', $semesterSiswa)
            ->exists();
        
        $queryMapelnilai = DB::table('tb_nilai')
        ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
        ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
        ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
        ->where('tb_nilai.nis','=',"$id")
        ->where('tb_mapel.jenis_mapel','=','UMUM');
        
        // Untuk siswa: ambil semua nilai tanpa filter kelas yang terlalu ketat
        // Untuk walikelas: hanya ambil nilai dari kelas siswa saat ini
        if ($user->role === 'siswa') {
            // Untuk siswa, ambil semua nilai mereka tanpa filter kelas yang terlalu ketat
            // Karena siswa hanya bisa melihat data mereka sendiri, tidak perlu filter ketat
            // Ambil semua nilai siswa, prioritaskan yang sesuai dengan kelas/semester saat ini
            // Tidak perlu filter karena siswa hanya bisa melihat data mereka sendiri
        } elseif ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            // Walikelas: ambil nilai dari kelas siswa saat ini
            // Filter berdasarkan kelas dan semester yang dipilih (bisa semester lama jika dipilih)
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
                // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        } else {
            // Admin melihat kelas lama: filter berdasarkan kelas dan semester yang dipilih
            // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih
            if ($user->role === 'admin') {
                // Admin melihat kelas lama: gunakan filter berdasarkan kelas dan semester yang dipilih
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
                    // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                    ->orWhere(function($subQ) use ($kelasSiswa) {
                        $subQ->whereNull('tb_nilai.kelas')
                             ->where('siswa.kelas', $kelasSiswa);
                    });
                });
            } else {
                // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih dengan fallback
                // Untuk siswa, ambil semua nilai mereka untuk riwayat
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
                    // Prioritas 3: Data dengan kelas NULL (backward compatibility)
                    ->orWhereNull('tb_nilai.kelas');
                });
            }
        }
        
        $mapelnilai = $queryMapelnilai->orderBy('tb_mapel.urutan_mapel', 'asc')
        ->get()
        ->map(function($item) {
            return (array) $item;
        })
        ->toArray(); //umum

        $queryMulok = DB::table('tb_nilai')
        ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
        ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
        ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
        ->where('tb_nilai.nis','=',"$id")
        ->where('tb_mapel.jenis_mapel','=','MULOK');
        
        // Untuk siswa: ambil semua nilai tanpa filter kelas yang terlalu ketat
        if ($user->role === 'siswa') {
            // Untuk siswa, ambil semua nilai mereka tanpa filter kelas yang terlalu ketat
            // Tidak perlu filter karena siswa hanya bisa melihat data mereka sendiri
        } elseif ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            // Walikelas: ambil nilai dari kelas siswa saat ini dengan semester yang dipilih
            $queryMulok->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        } else {
            // Admin melihat kelas lama: filter berdasarkan kelas dan semester yang dipilih
            // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih
            if ($user->role === 'admin') {
                // Admin melihat kelas lama: gunakan filter berdasarkan kelas dan semester yang dipilih
                $queryMulok->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                    // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                    ->orWhere(function($subQ) use ($kelasSiswa) {
                        $subQ->whereNull('tb_nilai.kelas')
                             ->where('siswa.kelas', $kelasSiswa);
                    });
                });
            } else {
                // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih dengan fallback
                $queryMulok->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                    // Prioritas 3: Data dengan kelas NULL (backward compatibility)
                    ->orWhereNull('tb_nilai.kelas');
                });
            }
        }
        
        $mulok = $queryMulok->get()
        ->map(function($item) {
            return (array) $item;
        })
        ->toArray();

        $queryPilihan = DB::table('tb_nilai')
        ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
        ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
        ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
        ->where('tb_nilai.nis','=',"$id")
        ->where('tb_mapel.jenis_mapel','=','MAPIL');
        
        // Untuk siswa: ambil semua nilai tanpa filter kelas yang terlalu ketat
        if ($user->role === 'siswa') {
            // Untuk siswa, ambil semua nilai mereka tanpa filter kelas yang terlalu ketat
            // Tidak perlu filter karena siswa hanya bisa melihat data mereka sendiri
        } elseif ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            // Walikelas: ambil nilai dari kelas siswa saat ini dengan semester yang dipilih
            $queryPilihan->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        } else {
            // Admin melihat kelas lama: filter berdasarkan kelas dan semester yang dipilih
            // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih
            if ($user->role === 'admin') {
                // Admin melihat kelas lama: gunakan filter berdasarkan kelas dan semester yang dipilih
                $queryPilihan->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                    // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                    ->orWhere(function($subQ) use ($kelasSiswa) {
                        $subQ->whereNull('tb_nilai.kelas')
                             ->where('siswa.kelas', $kelasSiswa);
                    });
                });
            } else {
                // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih dengan fallback
                $queryPilihan->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
        }
        
        $pilihan = $queryPilihan->get()
        ->map(function($item) {
            return (array) $item;
        })
        ->toArray();

        $queryMapeljur = DB::table('tb_nilai')
        ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
        ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
        ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
        ->where('tb_nilai.nis','=',"$id")
        ->where('tb_mapel.jenis_mapel','=','JURUSAN');
        
        // Untuk siswa: ambil semua nilai tanpa filter kelas yang terlalu ketat
        if ($user->role === 'siswa') {
            // Untuk siswa, ambil semua nilai mereka tanpa filter kelas yang terlalu ketat
            // Tidak perlu filter karena siswa hanya bisa melihat data mereka sendiri
        } elseif ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            // Walikelas: ambil nilai dari kelas siswa saat ini dengan semester yang dipilih
            $queryMapeljur->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        } else {
            // Admin melihat kelas lama: filter berdasarkan kelas dan semester yang dipilih
            // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih
            if ($user->role === 'admin') {
                // Admin melihat kelas lama: gunakan filter berdasarkan kelas dan semester yang dipilih
                $queryMapeljur->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                    // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                    ->orWhere(function($subQ) use ($kelasSiswa) {
                        $subQ->whereNull('tb_nilai.kelas')
                             ->where('siswa.kelas', $kelasSiswa);
                    });
                });
            } else {
                // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih dengan fallback
                $queryMapeljur->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
        }
        
        $mapeljur = $queryMapeljur->orderBy('tb_mapel.urutan_mapel', 'asc')
        ->get()
        ->map(function($item) {
            return (array) $item;
        })
        ->toArray();

        $queryMapelpkk = DB::table('tb_nilai')
        ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
        ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
        ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
        ->where('tb_nilai.nis','=',"$id")
        ->where('tb_mapel.jenis_mapel','=','PKK');
        
        // Untuk siswa: ambil semua nilai tanpa filter kelas yang terlalu ketat
        if ($user->role === 'siswa') {
            // Untuk siswa, ambil semua nilai mereka tanpa filter kelas yang terlalu ketat
            // Tidak perlu filter karena siswa hanya bisa melihat data mereka sendiri
        } elseif ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            // Walikelas: ambil nilai dari kelas siswa saat ini dengan semester yang dipilih
            $queryMapelpkk->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        } else {
            // Admin melihat kelas lama: filter berdasarkan kelas dan semester yang dipilih
            // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih
            if ($user->role === 'admin') {
                // Admin melihat kelas lama: gunakan filter berdasarkan kelas dan semester yang dipilih
                $queryMapelpkk->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                    // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                    ->orWhere(function($subQ) use ($kelasSiswa) {
                        $subQ->whereNull('tb_nilai.kelas')
                             ->where('siswa.kelas', $kelasSiswa);
                    });
                });
            } else {
                // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih dengan fallback
                $queryMapelpkk->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
        }
        
        $mapelpkk = $queryMapelpkk->get()
        ->map(function($item) {
            return (array) $item;
        })
        ->toArray();
        
        $queryMapelpkl = DB::table('tb_nilai')
        ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
        ->leftJoin('siswa','siswa.id_siswa','=','tb_nilai.nis')
        ->leftJoin('kelas','kelas.id_kelas','=','tb_nilai.kelas')
        ->select('siswa.*','kelas.namakelas','kelas.id_kelas','tb_mapel.*','tb_nilai.*')
        ->where('tb_nilai.nis','=',"$id")
        ->where('tb_mapel.jenis_mapel','=','PKL');
        
        // Untuk siswa: ambil semua nilai tanpa filter kelas yang terlalu ketat
        if ($user->role === 'siswa') {
            // Untuk siswa, ambil semua nilai mereka tanpa filter kelas yang terlalu ketat
            // Tidak perlu filter karena siswa hanya bisa melihat data mereka sendiri
        } elseif ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            // Walikelas: ambil nilai dari kelas siswa saat ini dengan semester yang dipilih
            $queryMapelpkl->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                ->orWhere(function($subQ) use ($kelasSiswa) {
                    $subQ->whereNull('tb_nilai.kelas')
                         ->where('siswa.kelas', $kelasSiswa);
                });
            });
        } else {
            // Admin melihat kelas lama: filter berdasarkan kelas dan semester yang dipilih
            // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih
            if ($user->role === 'admin') {
                // Admin melihat kelas lama: gunakan filter berdasarkan kelas dan semester yang dipilih
                $queryMapelpkl->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
                    // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                    ->orWhere(function($subQ) use ($kelasSiswa) {
                        $subQ->whereNull('tb_nilai.kelas')
                             ->where('siswa.kelas', $kelasSiswa);
                    });
                });
            } else {
                // Siswa melihat riwayat: filter berdasarkan kelas dan semester yang dipilih dengan fallback
                $queryMapelpkl->where(function($q) use ($kelasSiswa, $semesterSiswa) {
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
        }
        
        $mapelpkl = $queryMapelpkl->get()
        ->map(function($item) {
            return (array) $item;
        })
        ->toArray();

        // Untuk walikelas dan siswa: hanya ambil data ekskul/absen dari siswa yang masih di kelas mereka (jika melihat kelas saat ini)
        // Query ekskul dan absen
        // Untuk walikelas/Siswa melihat kelas saat ini: hanya data dari siswa yang masih di kelas mereka saat ini
        // Untuk admin melihat kelas saat ini: gunakan kelas saat ini siswa
        // Untuk admin melihat kelas lama: akan masuk ke bagian else
        // Untuk Siswa melihat riwayat: bisa melihat semua data termasuk riwayat
        if (($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) || ($user->role === 'siswa' && $isRaportKelasSaatIni) || ($user->role === 'admin' && $isRaportKelasSaatIni)) {
            // Untuk siswa, ambil semua data tanpa filter kelas yang terlalu ketat
            if ($user->role === 'siswa') {
                // Siswa: ambil semua data ekskul dan absen mereka tanpa filter kelas yang terlalu ketat
                // Karena siswa hanya bisa melihat data mereka sendiri, tidak perlu filter ketat
                $ekskul = DB::table('tb_ekskul')
                    ->join('siswa', 'siswa.id_siswa', '=', 'tb_ekskul.nis')
                    ->leftJoin('kelas', function($join) {
                        $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_ekskul.kelas, siswa.kelas)'));
                    })
                    ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas', 'tb_ekskul.*')
                    ->where('tb_ekskul.nis', '=', $id)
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
                    ->get()
                    ->map(function($item) {
                        return (array) $item;
                    })
                    ->toArray();
            } else if ($user->role === 'admin' && $isRaportKelasSaatIni) {
                // Admin melihat kelas saat ini: gunakan filter yang sama dengan walikelas
                $ekskul = DB::table('tb_ekskul')
                    ->join('siswa', 'siswa.id_siswa', '=', 'tb_ekskul.nis')
                    ->leftJoin('kelas', function($join) {
                        $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_ekskul.kelas, siswa.kelas)'));
                    })
                    ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas', 'tb_ekskul.*')
                    ->where('tb_ekskul.nis', '=', $id)
                    ->where(function($query) use ($kelasSaatIni, $semesterSaatIni) {
                        // Prioritas 1: Data dengan kelas dan semester saat ini
                        $query->where(function($q) use ($kelasSaatIni, $semesterSaatIni) {
                            $q->where('tb_ekskul.kelas', $kelasSaatIni)
                              ->where('tb_ekskul.semester', $semesterSaatIni);
                        })
                        // Prioritas 2: Data dengan kelas saat ini tapi semester NULL
                        ->orWhere(function($q) use ($kelasSaatIni) {
                            $q->where('tb_ekskul.kelas', $kelasSaatIni)
                              ->whereNull('tb_ekskul.semester');
                        })
                        // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas saat ini (backward compatibility)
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
                        // Prioritas 1: Data dengan kelas dan semester saat ini
                        $query->where(function($q) use ($kelasSaatIni, $semesterSaatIni) {
                            $q->where('tb_absensi.kelas', $kelasSaatIni)
                              ->where('tb_absensi.semester', $semesterSaatIni);
                        })
                        // Prioritas 2: Data dengan kelas saat ini tapi semester NULL
                        ->orWhere(function($q) use ($kelasSaatIni) {
                            $q->where('tb_absensi.kelas', $kelasSaatIni)
                              ->whereNull('tb_absensi.semester');
                        })
                        // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas saat ini (backward compatibility)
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
            } else if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: ambil data dari kelas siswa saat ini dengan semester yang dipilih
                $ekskul = DB::table('tb_ekskul')
                    ->join('siswa', 'siswa.id_siswa', '=', 'tb_ekskul.nis')
                    ->leftJoin('kelas', function($join) {
                        $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_ekskul.kelas, siswa.kelas)'));
                    })
                    ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas', 'tb_ekskul.*')
                    ->where('tb_ekskul.nis', '=', $id)
                    ->where(function($query) use ($kelasSiswa, $semesterSiswa) {
                        // Prioritas 1: Data dengan kelas dan semester yang dipilih
                        $query->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                            $q->where('tb_ekskul.kelas', $kelasSiswa)
                              ->where('tb_ekskul.semester', $semesterSiswa);
                        })
                        // Prioritas 2: Data dengan kelas yang dipilih tapi semester NULL
                        ->orWhere(function($q) use ($kelasSiswa) {
                            $q->where('tb_ekskul.kelas', $kelasSiswa)
                              ->whereNull('tb_ekskul.semester');
                        })
                        // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                        ->orWhere(function($q) use ($kelasSiswa) {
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
                        // Prioritas 1: Data dengan kelas dan semester yang dipilih
                        $query->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                            $q->where('tb_absensi.kelas', $kelasSiswa)
                              ->where('tb_absensi.semester', $semesterSiswa);
                        })
                        // Prioritas 2: Data dengan kelas yang dipilih tapi semester NULL
                        ->orWhere(function($q) use ($kelasSiswa) {
                            $q->where('tb_absensi.kelas', $kelasSiswa)
                              ->whereNull('tb_absensi.semester');
                        })
                        // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                        ->orWhere(function($q) use ($kelasSiswa) {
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
        } else {
            // Admin melihat kelas lama: filter berdasarkan kelas dan semester yang dipilih
            // Siswa melihat riwayat: ambil semua data tanpa filter kelas yang terlalu ketat
            if ($user->role === 'admin') {
                // Admin melihat kelas lama: gunakan filter berdasarkan kelas dan semester yang dipilih
                $ekskul = DB::table('tb_ekskul')
                    ->join('siswa', 'siswa.id_siswa', '=', 'tb_ekskul.nis')
                    ->leftJoin('kelas', function($join) {
                        $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_ekskul.kelas, siswa.kelas)'));
                    })
                    ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas', 'tb_ekskul.*')
                    ->where('tb_ekskul.nis', '=', $id)
                    ->where(function($query) use ($kelasSiswa, $semesterSiswa) {
                        // Prioritas 1: Data dengan kelas dan semester yang dipilih
                        $query->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                            $q->where('tb_ekskul.kelas', $kelasSiswa)
                              ->where('tb_ekskul.semester', $semesterSiswa);
                        })
                        // Prioritas 2: Data dengan kelas yang dipilih tapi semester NULL
                        ->orWhere(function($q) use ($kelasSiswa) {
                            $q->where('tb_ekskul.kelas', $kelasSiswa)
                              ->whereNull('tb_ekskul.semester');
                        })
                        // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                        ->orWhere(function($q) use ($kelasSiswa) {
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
                        // Prioritas 1: Data dengan kelas dan semester yang dipilih
                        $query->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                            $q->where('tb_absensi.kelas', $kelasSiswa)
                              ->where('tb_absensi.semester', $semesterSiswa);
                        })
                        // Prioritas 2: Data dengan kelas yang dipilih tapi semester NULL
                        ->orWhere(function($q) use ($kelasSiswa) {
                            $q->where('tb_absensi.kelas', $kelasSiswa)
                              ->whereNull('tb_absensi.semester');
                        })
                        // Prioritas 3: Data dengan kelas NULL tapi siswa.kelas = kelas yang dipilih (backward compatibility)
                        ->orWhere(function($q) use ($kelasSiswa) {
                            $q->whereNull('tb_absensi.kelas')
                              ->where('siswa.kelas', $kelasSiswa);
                        });
                    })
                    ->get()
                    ->map(function($item) {
                        return (array) $item;
                    })
                    ->toArray();
            } else if ($user->role === 'siswa') {
                // Siswa: ambil semua data ekskul dan absen mereka tanpa filter kelas yang terlalu ketat
                $ekskul = DB::table('tb_ekskul')
                    ->join('siswa', 'siswa.id_siswa', '=', 'tb_ekskul.nis')
                    ->leftJoin('kelas', function($join) {
                        $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_ekskul.kelas, siswa.kelas)'));
                    })
                    ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas', 'tb_ekskul.*')
                    ->where('tb_ekskul.nis', '=', $id)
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
                    ->get()
                    ->map(function($item) {
                        return (array) $item;
                    })
                    ->toArray();
            } else {
                // Untuk role lain (walikelas dll), gunakan filter yang ada
                $ekskul = DB::table('tb_ekskul')
                    ->join('siswa', 'siswa.id_siswa', '=', 'tb_ekskul.nis')
                    ->leftJoin('kelas', function($join) {
                        $join->on('kelas.id_kelas', '=', DB::raw('COALESCE(tb_ekskul.kelas, siswa.kelas)'));
                    })
                    ->select('siswa.*', 'kelas.namakelas', 'kelas.id_kelas', 'tb_ekskul.*')
                    ->where('tb_ekskul.nis', '=', $id)
                    ->where(function($query) use ($kelasSiswa, $semesterSiswa) {
                        // Filter berdasarkan kelas dan semester yang dipilih
                        // Jika kolom kelas ada, filter berdasarkan itu
                        $query->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                            $q->where('tb_ekskul.kelas', $kelasSiswa)
                              ->where('tb_ekskul.semester', $semesterSiswa);
                        })->orWhere(function($q) use ($kelasSiswa) {
                            // Fallback: jika kolom kelas NULL, gunakan siswa.kelas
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
                        // Filter berdasarkan kelas dan semester yang dipilih
                        // Jika kolom kelas ada, filter berdasarkan itu
                        $query->where(function($q) use ($kelasSiswa, $semesterSiswa) {
                            $q->where('tb_absensi.kelas', $kelasSiswa)
                              ->where('tb_absensi.semester', $semesterSiswa);
                        })->orWhere(function($q) use ($kelasSiswa) {
                            // Fallback: jika kolom kelas NULL, gunakan siswa.kelas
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
        }

        $guru = $this->guru->all();
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();

        // Pass walikelas ke view untuk memudahkan tampilan
        return view('raport.print',compact('walas', 'mapelnilai','mapeljur','absen','ekskul','guru','kelas','mulok','pilihan','mapelpkk','mapelpkl','walikelas'));
    }

    public function ledger(Request $request,$id){
        $user = Auth::user();
        
        // Validasi: jika bukan admin, pastikan id_kelas sesuai dengan user
        if ($user->role !== 'admin' && $user->id_kelas != $id) {
            return redirect('/dashboard')->with('error', 'Anda tidak memiliki akses ke kelas ini.');
        }
        
        // Ambil semester dari request
        // Untuk walikelas: default ke "Ganjil" jika tidak ada yang dipilih
        // Untuk admin: ambil dari parameter (bisa null untuk tampilkan semua)
        if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
            $selectedSemester = $request->input('semester', 'Ganjil');
        } else {
            $selectedSemester = $request->input('semester');
        }
        
        // Hanya tampilkan siswa yang saat ini berada di kelas ini
        $queryWalas = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
            ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
            ->select('siswa.*','kelas.namakelas','tb_walas.id_kelas')
            ->where('kelas.id_kelas', $id);
        $this->applySiswaAktifFilter($queryWalas);
        $walas = $queryWalas->orderBy('siswa.nama', 'asc')->get();

        // Filter nilai hanya untuk kelas saat ini (tb_nilai.kelas = $id atau NULL untuk backward compatibility)
        // Untuk walikelas, tambahkan filter semester jika dipilih
        $queryMapelnilai = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
        ->join('tb_nilai','tb_nilai.nis','=','siswa.id_siswa')
        ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
        ->select('siswa.*','kelas.namakelas','tb_walas.*','tb_mapel.*','tb_nilai.*')
        ->where('kelas.id_kelas', $id)
        ->where(function($q) use ($id) {
            $q->where('tb_nilai.kelas', $id)
              ->orWhereNull('tb_nilai.kelas');
        });
        $this->applySiswaAktifFilter($queryMapelnilai);
        
        // Filter berdasarkan semester (untuk walikelas selalu filter, untuk admin jika parameter ada)
        if ($selectedSemester && $selectedSemester !== 'all') {
            if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: selalu filter
                $queryMapelnilai->where(function($q) use ($selectedSemester) {
                    $q->where('tb_nilai.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          // Jika nilai.semester NULL, cek semester siswa
                          $subQ->whereNull('tb_nilai.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            } elseif ($user->role === 'admin') {
                // Admin: filter jika parameter semester ada
                $queryMapelnilai->where(function($q) use ($selectedSemester) {
                    $q->where('tb_nilai.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          $subQ->whereNull('tb_nilai.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            }
        }
        
        $mapelnilai = $queryMapelnilai->orderBy('tb_mapel.urutan_mapel', 'asc')->get();

        $queryMapelck = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
        ->join('tb_nilai','tb_nilai.nis','=','siswa.id_siswa')
        ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
        ->select('siswa.*','kelas.namakelas','tb_walas.*','tb_mapel.*','tb_nilai.*')
        ->where('kelas.id_kelas', $id)
        ->where(function($q) use ($id) {
            $q->where('tb_nilai.kelas', $id)
              ->orWhereNull('tb_nilai.kelas');
        });
        $this->applySiswaAktifFilter($queryMapelck);
        
        // Filter berdasarkan semester (untuk walikelas selalu filter, untuk admin jika parameter ada)
        if ($selectedSemester && $selectedSemester !== 'all') {
            if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: selalu filter
                $queryMapelck->where(function($q) use ($selectedSemester) {
                    $q->where('tb_nilai.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          $subQ->whereNull('tb_nilai.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            } elseif ($user->role === 'admin') {
                // Admin: filter jika parameter semester ada
                $queryMapelck->where(function($q) use ($selectedSemester) {
                    $q->where('tb_nilai.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          $subQ->whereNull('tb_nilai.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            }
        }
        
        $mapelck = $queryMapelck->get();

        $queryMapeldistinct = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_walas','tb_walas.id_kelas','=','kelas.id_kelas')
        ->join('tb_nilai','tb_nilai.nis','=','siswa.id_siswa')
        ->join('tb_mapel','tb_mapel.id_mapel','=','tb_nilai.id_mapel')
        ->select('kelas.id_kelas','tb_mapel.id_mapel','tb_mapel.namamapel')
        ->where('kelas.id_kelas', $id)
        ->where(function($q) use ($id) {
            $q->where('tb_nilai.kelas', $id)
              ->orWhereNull('tb_nilai.kelas');
        });
        $this->applySiswaAktifFilter($queryMapeldistinct);
        
        // Filter berdasarkan semester (untuk walikelas selalu filter, untuk admin jika parameter ada)
        if ($selectedSemester && $selectedSemester !== 'all') {
            if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: selalu filter
                $queryMapeldistinct->where(function($q) use ($selectedSemester) {
                    $q->where('tb_nilai.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          $subQ->whereNull('tb_nilai.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            } elseif ($user->role === 'admin') {
                // Admin: filter jika parameter semester ada
                $queryMapeldistinct->where(function($q) use ($selectedSemester) {
                    $q->where('tb_nilai.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          $subQ->whereNull('tb_nilai.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            }
        }
        
        $mapeldistinct = $queryMapeldistinct->distinct()->get();

        // Filter ekskul hanya untuk kelas saat ini
        $queryEkskul = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_ekskul','tb_ekskul.nis','=','siswa.id_siswa')
        ->select('siswa.*','kelas.*','tb_ekskul.*')
        ->where('kelas.id_kelas', $id)
        ->where(function($q) use ($id) {
            $q->where('tb_ekskul.kelas', $id)
              ->orWhereNull('tb_ekskul.kelas');
        });
        $this->applySiswaAktifFilter($queryEkskul);
        
        // Filter berdasarkan semester (untuk walikelas selalu filter, untuk admin jika parameter ada)
        if ($selectedSemester && $selectedSemester !== 'all') {
            if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: selalu filter
                $queryEkskul->where(function($q) use ($selectedSemester) {
                    $q->where('tb_ekskul.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          $subQ->whereNull('tb_ekskul.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            } elseif ($user->role === 'admin') {
                // Admin: filter jika parameter semester ada
                $queryEkskul->where(function($q) use ($selectedSemester) {
                    $q->where('tb_ekskul.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          $subQ->whereNull('tb_ekskul.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            }
        }
        
        $ekskul = $queryEkskul->get();

        // Filter absen hanya untuk kelas saat ini
        $queryAbsen = Siswa::join('kelas','kelas.id_kelas','=','siswa.kelas')
        ->join('tb_absensi','tb_absensi.nis','=','siswa.id_siswa')
        ->select('siswa.*','kelas.*','tb_absensi.*')
        ->where('kelas.id_kelas', $id)
        ->where(function($q) use ($id) {
            $q->where('tb_absensi.kelas', $id)
              ->orWhereNull('tb_absensi.kelas');
        });
        $this->applySiswaAktifFilter($queryAbsen);
        
        // Filter berdasarkan semester (untuk walikelas selalu filter, untuk admin jika parameter ada)
        if ($selectedSemester && $selectedSemester !== 'all') {
            if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: selalu filter
                $queryAbsen->where(function($q) use ($selectedSemester) {
                    $q->where('tb_absensi.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          $subQ->whereNull('tb_absensi.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            } elseif ($user->role === 'admin') {
                // Admin: filter jika parameter semester ada
                $queryAbsen->where(function($q) use ($selectedSemester) {
                    $q->where('tb_absensi.semester', $selectedSemester)
                      ->orWhere(function($subQ) use ($selectedSemester) {
                          $subQ->whereNull('tb_absensi.semester')
                               ->where('siswa.semester', $selectedSemester);
                      });
                });
            }
        }
        
        $absen = $queryAbsen->get();

        // Hitung sum nilai hanya untuk kelas saat ini
        // Ambil semua siswa di kelas ini
        $siswaIds = Siswa::where('kelas', $id)
            ->whereRaw("
                COALESCE(
                    (
                        SELECT r.status
                        FROM tb_riwayat_kelas_semester r
                        WHERE r.id_siswa = siswa.id_siswa
                        ORDER BY r.id DESC
                        LIMIT 1
                    ),
                    'aktif'
                ) != 'selesai'
            ")
            ->pluck('id_siswa')
            ->all();
        
        // Inisialisasi array untuk menyimpan hasil sum untuk setiap ID
        $sumForEachId = [];
        
        // Iterasi melalui setiap siswa di kelas ini
        foreach ($siswaIds as $siswaId) {
            // Hanya hitung sum nilai yang sesuai dengan kelas saat ini
            $querySum = Nilai::where('nis', $siswaId)
                ->where(function($q) use ($id) {
                    $q->where('kelas', $id)
                      ->orWhereNull('kelas');
                });
            
            // Filter berdasarkan semester (untuk walikelas selalu filter, untuk admin jika parameter ada)
            if ($selectedSemester && $selectedSemester !== 'all') {
                if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
                    // Walikelas: selalu filter
                    $querySum->where(function($q) use ($selectedSemester) {
                        $q->where('semester', $selectedSemester)
                          ->orWhereNull('semester');
                    });
                } elseif ($user->role === 'admin') {
                    // Admin: filter jika parameter semester ada
                    $querySum->where(function($q) use ($selectedSemester) {
                        $q->where('semester', $selectedSemester)
                          ->orWhereNull('semester');
                    });
                }
            }
            
            $totalSum = $querySum->sum('nilai_akhir');
            
            // Menyimpan hasil sum ke dalam array
            $sumForEachId[$siswaId] = $totalSum;
        }

        $guru = $this->guru->all();
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();

        // Hitung average hanya untuk nilai kelas saat ini
        // Untuk walikelas, tambahkan filter semester jika dipilih
        $averageQuery = "
            SELECT nis, COUNT(DISTINCT id_mapel) AS id_mapel
            FROM tb_nilai 
            WHERE (kelas = ? OR kelas IS NULL)
              AND nis IN (
                    SELECT s.id_siswa
                    FROM siswa s
                    WHERE s.kelas = ?
                      AND COALESCE(
                            (
                                SELECT r.status
                                FROM tb_riwayat_kelas_semester r
                                WHERE r.id_siswa = s.id_siswa
                                ORDER BY r.id DESC
                                LIMIT 1
                            ),
                            'aktif'
                        ) != 'selesai'
              )";
        
        $averageParams = [$id, $id];
        
        if ($selectedSemester && $selectedSemester !== 'all') {
            if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: selalu filter
                $averageQuery .= " AND (semester = ? OR semester IS NULL)";
                $averageParams[] = $selectedSemester;
            } elseif ($user->role === 'admin') {
                // Admin: filter jika parameter semester ada
                $averageQuery .= " AND (semester = ? OR semester IS NULL)";
                $averageParams[] = $selectedSemester;
            }
        }
        
        $averageQuery .= " GROUP BY nis";
        
        $average = DB::select($averageQuery, $averageParams);
        
        // Hitung ranking hanya berdasarkan nilai kelas saat ini
        // Untuk walikelas, tambahkan filter semester jika dipilih
        $rankingQuery = "
            SELECT a.total_sum, a.nis, DENSE_RANK() OVER (ORDER BY total_sum DESC) AS ranking
            FROM (
                SELECT nis, SUM(nilai_akhir) AS total_sum 
                FROM tb_nilai 
                WHERE (kelas = ? OR kelas IS NULL)";
        
        $rankingParams = [$id];
        
        if ($selectedSemester && $selectedSemester !== 'all') {
            if ($user->role === 'guru' && $user->id_kelas && $user->id_kelas > 0) {
                // Walikelas: selalu filter
                $rankingQuery .= " AND (semester = ? OR semester IS NULL)";
                $rankingParams[] = $selectedSemester;
            } elseif ($user->role === 'admin') {
                // Admin: filter jika parameter semester ada
                $rankingQuery .= " AND (semester = ? OR semester IS NULL)";
                $rankingParams[] = $selectedSemester;
            }
        }
        
        $rankingQuery .= "
                GROUP BY nis
            ) AS a 
            JOIN siswa b ON b.id_siswa = a.nis 
            JOIN kelas c ON c.id_kelas = b.kelas 
            WHERE c.id_kelas = ? 
              AND COALESCE(
                    (
                        SELECT r.status
                        FROM tb_riwayat_kelas_semester r
                        WHERE r.id_siswa = b.id_siswa
                        ORDER BY r.id DESC
                        LIMIT 1
                    ),
                    'aktif'
                  ) != 'selesai'
            ORDER BY a.total_sum DESC";
        
        $rankingParams[] = $id;
        
        $results = DB::select($rankingQuery, $rankingParams);
        
        // Ambil nama kelas untuk filename
        $kelasData = Kelas::find($id);
        $namaKelas = $kelasData ? $kelasData->namakelas : 'Kelas';
        
        // Cek apakah ini request untuk print/download
        if (request()->is('ledger/print/*')) {
            // Generate filename untuk Excel
            $kelasName = $namaKelas;
            if (isset($walas) && $walas->count() > 0) {
                $firstRow = $walas->first();
                $kelasName = $firstRow->namakelas ?? $firstRow['namakelas'] ?? $kelasName;
            }
            
            // Bersihkan nama kelas untuk filename (hapus karakter yang tidak valid)
            $cleanKelasName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $kelasName);
            // Tentukan nama semester untuk filename
            $semesterName = $selectedSemester ?? 'Ganjil';
            $filename = 'Ledger_' . $semesterName . '_' . $cleanKelasName . '.xls';
            
            // Render view ke string
            $content = view('ledger.print', compact('walas', 'mapelnilai','absen','ekskul','guru','kelas','mapeldistinct','mapelck','sumForEachId','average','results', 'id', 'namaKelas', 'selectedSemester'))->render();
            
            // Return response dengan header untuk download Excel
            return Response::make($content, 200, [
                'Content-Type' => 'application/vnd.ms-excel',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
        }
        
        // Ambil daftar semester untuk filter (untuk walikelas)
        $semesterList = ['Ganjil', 'Genap'];
        
        // Jika bukan print, tampilkan view untuk melihat ledger
        return view('ledger.view',compact('walas', 'mapelnilai','absen','ekskul','guru','kelas','mapeldistinct','mapelck','sumForEachId','average','results', 'id', 'namaKelas', 'semesterList', 'selectedSemester'));

    }

    public function delete($id)
    {
        try {
            // Convert to integer to ensure proper type
            $id = (int) $id;
            
            // Find by primary key id_nilai (model uses id_nilai as primary key)
            $nilaiRecord = Nilai::find($id);
            
            if (!$nilaiRecord) {
                // Try alternative method
                $nilaiRecord = Nilai::where('id_nilai', $id)->first();
            }
            
            if (!$nilaiRecord) {
                return redirect('/datanilai')->with('error', 'Data nilai dengan ID ' . $id . ' tidak ditemukan.');
            }
            
            // Cek akses: guru hanya bisa delete nilai yang sesuai dengan akses mereka
            $user = Auth::user();
            if ($user->role === 'guru') {
                if ($user->id_kelas && $user->id_kelas > 0) {
                    // Walikelas: hanya bisa delete nilai siswa di kelasnya
                    $siswa = Siswa::find($nilaiRecord->nis);
                    if ($siswa && $siswa->kelas != $user->id_kelas) {
                        return redirect('/datanilai')->with('error', 'Anda hanya dapat menghapus nilai siswa di kelas Anda.');
                    }
                } else {
                    // Guru non-walikelas: hanya bisa delete nilai untuk mapel yang diajar
                    $hasAccess = false;
                    try {
                        $hasAccess = \App\Models\GuruMapelKelas::where('id_walas', $user->reference_id)
                            ->where('id_mapel', $nilaiRecord->id_mapel)
                            ->exists();
                    } catch (\Exception $e) {
                        // Jika tabel belum ada, gunakan fallback
                    }
                    
                    // Fallback: cek id_mapel di tb_walas
                    if (!$hasAccess && $user->id_mapel) {
                        $hasAccess = ($nilaiRecord->id_mapel == $user->id_mapel);
                    }
                    
                    if (!$hasAccess) {
                        return redirect('/datanilai')->with('error', 'Anda tidak memiliki akses untuk menghapus nilai mata pelajaran ini.');
                    }
                }
            }
            
            $nilaiRecord->delete();
            return redirect('/datanilai')->with('success', 'Data nilai berhasil dihapus.');
        } catch (\Exception $e) {
            \Log::error('Error deleting nilai: ' . $e->getMessage(), ['id' => $id, 'trace' => $e->getTraceAsString()]);
            return redirect('/datanilai')->with('error', 'Gagal menghapus data nilai: ' . $e->getMessage());
        }
    }

    public function deleteAllNilai()
    {
        // Hanya admin yang bisa menghapus semua data nilai
        $user = Auth::user();
        if ($user->role !== 'admin') {
            return redirect('/datanilai')->with('error', 'Anda tidak memiliki izin untuk menghapus semua data nilai.');
        }

        try {
            $deletedCount = Nilai::count();
            Nilai::truncate();
            
            return redirect('/datanilai')->with('success', "Semua data nilai ($deletedCount record) berhasil dihapus.");
        } catch (\Exception $e) {
            return redirect('/datanilai')->with('error', 'Gagal menghapus data nilai: ' . $e->getMessage());
        }
    }

    public function deleteByFilter(Request $request)
    {
        // Hanya admin yang bisa menghapus nilai berdasarkan filter
        $user = Auth::user();
        if ($user->role !== 'admin') {
            return redirect('/datanilai')->with('error', 'Anda tidak memiliki izin untuk menghapus data nilai.');
        }

        $selectedMapel = $request->input('cari');
        $selectedKelas = $request->input('kelas');
        $selectedSemester = $request->input('semester');

        // Validasi: minimal harus ada satu filter yang dipilih
        if (empty($selectedMapel) && ($selectedKelas === null || $selectedKelas === 'all') && ($selectedSemester === null || $selectedSemester === 'all')) {
            return redirect('/datanilai')->with('error', 'Silakan pilih minimal satu filter (Mata Pelajaran, Kelas, atau Semester) untuk menghapus data nilai.');
        }

        try {
            // Query untuk menghapus nilai berdasarkan filter
            $query = Nilai::query();

            // Filter berdasarkan mata pelajaran
            if (!empty($selectedMapel)) {
                $query->where('id_mapel', $selectedMapel);
            }

            // Filter berdasarkan kelas
            if ($selectedKelas && $selectedKelas !== 'all') {
                $query->where('kelas', $selectedKelas);
            }

            // Filter berdasarkan semester
            if ($selectedSemester && $selectedSemester !== 'all') {
                $query->where('semester', $selectedSemester);
            }

            // Hitung jumlah data yang akan dihapus
            $deletedCount = $query->count();

            if ($deletedCount == 0) {
                return redirect('/datanilai')->with('info', 'Tidak ada data nilai yang sesuai dengan filter yang dipilih.');
            }

            // Hapus data
            $query->delete();

            // Buat pesan sukses dengan detail filter
            $filterDetails = [];
            if (!empty($selectedMapel)) {
                $mapel = Mapel::find($selectedMapel);
                $filterDetails[] = 'Mata Pelajaran: ' . ($mapel ? $mapel->namamapel : $selectedMapel);
            }
            if ($selectedKelas && $selectedKelas !== 'all') {
                $kelas = Kelas::find($selectedKelas);
                $filterDetails[] = 'Kelas: ' . ($kelas ? $kelas->namakelas : $selectedKelas);
            }
            if ($selectedSemester && $selectedSemester !== 'all') {
                $filterDetails[] = 'Semester: ' . $selectedSemester;
            }

            $message = "Data nilai berhasil dihapus. ($deletedCount record)";
            if (!empty($filterDetails)) {
                $message .= " - Filter: " . implode(', ', $filterDetails);
            }

            return redirect('/datanilai')->with('success', $message);
        } catch (\Exception $e) {
            return redirect('/datanilai')->with('error', 'Gagal menghapus data nilai: ' . $e->getMessage());
        }
    }

    public function laporan(Request $request)
    {
        $user = Auth::user();
        
        // Filter parameters (hanya kelas)
        $idKelas = $request->input('kelas', 'all');

        // Query dasar untuk data siswa
        $querySiswa = Siswa::join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas');
        
        // Filter berdasarkan kelas jika dipilih
        if ($idKelas != 'all') {
            $querySiswa->where('kelas.id_kelas', $idKelas);
        }
        
        // Filter berdasarkan role user (guru hanya melihat kelasnya sendiri)
        if ($user->role !== 'admin' && $user->id_kelas) {
            $querySiswa->where('kelas.id_kelas', $user->id_kelas);
        }

        $totalSiswa = $querySiswa->count();
        
        // Hitung rata-rata nilai
        $rataRataNilai = DB::table('tb_nilai')
            ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
            ->join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
            ->when($idKelas != 'all', function($q) use ($idKelas) {
                return $q->where('kelas.id_kelas', $idKelas);
            })
            ->when($user->role !== 'admin' && $user->id_kelas, function($q) use ($user) {
                return $q->where('kelas.id_kelas', $user->id_kelas);
            })
            ->avg('nilai_akhir') ?? 0;

        // Hitung rata-rata kehadiran secara real-time
        // Konversi nilai '-' menjadi 0 dan hitung persentase kehadiran
        // Formula: Jika tidak ada ketidakhadiran = 100%, jika ada = 100% - (total ketidakhadiran / (total ketidakhadiran + 100) * 100)
        $absensiData = DB::table('tb_absensi')
            ->join('siswa', 'siswa.id_siswa', '=', 'tb_absensi.nis')
            ->join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
            ->when($idKelas != 'all', function($q) use ($idKelas) {
                return $q->where('kelas.id_kelas', $idKelas);
            })
            ->when($user->role !== 'admin' && $user->id_kelas, function($q) use ($user) {
                return $q->where('kelas.id_kelas', $user->id_kelas);
            })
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
        
        // Hitung real-time tanpa default value, jika tidak ada data maka 0
        $rataRataKehadiran = $absensiData !== null && $absensiData !== false ? round($absensiData, 1) : 0;

        // Data untuk chart Performa Akademik per Mata Pelajaran
        // Menggunakan subquery untuk menghindari duplikasi data
        $chartData = DB::table('tb_nilai')
            ->join('tb_mapel', 'tb_mapel.id_mapel', '=', 'tb_nilai.id_mapel')
            ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
            ->join('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
            ->when($idKelas != 'all', function($q) use ($idKelas) {
                return $q->where('kelas.id_kelas', $idKelas);
            })
            ->when($user->role !== 'admin' && $user->id_kelas, function($q) use ($user) {
                return $q->where('kelas.id_kelas', $user->id_kelas);
            })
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
            ->when($idKelas != 'all', function($q) use ($idKelas) {
                return $q->where('kelas.id_kelas', $idKelas);
            })
            ->when($user->role !== 'admin' && $user->id_kelas, function($q) use ($user) {
                return $q->where('kelas.id_kelas', $user->id_kelas);
            })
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
            ->when($idKelas != 'all', function($q) use ($idKelas) {
                return $q->where('kelas.id_kelas', $idKelas);
            })
            ->when($user->role !== 'admin' && $user->id_kelas, function($q) use ($user) {
                return $q->where('kelas.id_kelas', $user->id_kelas);
            })
            ->select(
                'kelas.id_kelas',
                'kelas.namakelas',
                'tb_walas.namawalas',
                DB::raw('COUNT(DISTINCT siswa.id_siswa) as jumlah_siswa')
            )
            ->groupBy('kelas.id_kelas', 'kelas.namakelas', 'tb_walas.namawalas')
            ->get()
            ->flatMap(function ($kelas) {
                return collect(['Ganjil', 'Genap'])->map(function ($semester) use ($kelas) {
                    // Hitung rata-rata nilai per kelas + semester
                    $avgNilai = DB::table('tb_nilai')
                        ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                        ->where(function($q) use ($kelas) {
                            $q->where('tb_nilai.kelas', $kelas->id_kelas)
                              ->orWhere(function($subQ) use ($kelas) {
                                  $subQ->whereNull('tb_nilai.kelas')
                                       ->where('siswa.kelas', $kelas->id_kelas);
                              });
                        })
                        ->where(function($q) use ($semester) {
                            $q->where('tb_nilai.semester', $semester)
                              ->orWhere(function($subQ) use ($semester) {
                                  $subQ->whereNull('tb_nilai.semester')
                                       ->where('siswa.semester', $semester);
                              });
                        })
                        ->avg('nilai_akhir');
                    $avgNilai = $avgNilai !== null ? round($avgNilai, 1) : 0;

                    // Hitung kehadiran per kelas + semester secara real-time
                    $avgKehadiran = DB::table('tb_absensi')
                        ->join('siswa', 'siswa.id_siswa', '=', 'tb_absensi.nis')
                        ->where(function($q) use ($kelas) {
                            $q->where('tb_absensi.kelas', $kelas->id_kelas)
                              ->orWhere(function($subQ) use ($kelas) {
                                  $subQ->whereNull('tb_absensi.kelas')
                                       ->where('siswa.kelas', $kelas->id_kelas);
                              });
                        })
                        ->where(function($q) use ($semester) {
                            $q->where('tb_absensi.semester', $semester)
                              ->orWhere(function($subQ) use ($semester) {
                                  $subQ->whereNull('tb_absensi.semester')
                                       ->where('siswa.semester', $semester);
                              });
                        })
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

                    // Hitung siswa lulus per kelas + semester
                    // Kelulusan berdasarkan nilai rata-rata tiap siswa (harus >= 75)
                    $siswaLulusData = DB::table('tb_nilai')
                        ->join('siswa', 'siswa.id_siswa', '=', 'tb_nilai.nis')
                        ->where(function($q) use ($kelas) {
                            $q->where('tb_nilai.kelas', $kelas->id_kelas)
                              ->orWhere(function($subQ) use ($kelas) {
                                  $subQ->whereNull('tb_nilai.kelas')
                                       ->where('siswa.kelas', $kelas->id_kelas);
                              });
                        })
                        ->where(function($q) use ($semester) {
                            $q->where('tb_nilai.semester', $semester)
                              ->orWhere(function($subQ) use ($semester) {
                                  $subQ->whereNull('tb_nilai.semester')
                                       ->where('siswa.semester', $semester);
                              });
                        })
                        ->select('tb_nilai.nis')
                        ->groupBy('tb_nilai.nis')
                        ->havingRaw('AVG(nilai_akhir) >= 75')
                        ->get();
                    $siswaLulus = count($siswaLulusData);

                    return (object) [
                        'id_kelas' => $kelas->id_kelas,
                        'namakelas' => $kelas->namakelas,
                        'namawalas' => $kelas->namawalas,
                        'jumlah_siswa' => $kelas->jumlah_siswa,
                        'semester' => $semester,
                        'rata_rata_nilai' => $avgNilai,
                        'kehadiran' => $avgKehadiran,
                        'siswa_lulus' => $siswaLulus,
                    ];
                });
            })
            ->values();

        // Get all classes for filter dropdown
        $allKelas = Kelas::orderBy('namakelas')->get();
        if ($user->role !== 'admin' && $user->id_kelas) {
            $allKelas = Kelas::where('id_kelas', $user->id_kelas)->get();
        }

        return view('laporan.index', compact(
            'totalSiswa',
            'rataRataNilai',
            'rataRataKehadiran',
            'chartLabels',
            'chartPengetahuan',
            'chartKeterampilan',
            'chartSikap',
            'distribusiA',
            'distribusiB',
            'distribusiC',
            'distribusiD',
            'detailKelas',
            'allKelas',
            'idKelas'
        ));
    }

}
