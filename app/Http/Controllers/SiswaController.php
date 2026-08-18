<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Walas;
use App\Models\RiwayatKelasSemester;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class SiswaController extends Controller
{
    protected $siswa;
    protected $kelas;

    
    public function __construct(Siswa $siswa,Kelas $kelas){
        $this->siswa = $siswa;
        $this->kelas = $kelas;

    }

    public function index()
    {
        $user = Auth::user();
        
        $siswa = $this->siswaAktifQuery()
        ->orderBy('siswa.nama', 'asc')
        ->get();

        // PERBAIKAN: Hapus JOIN dengan tb_walas untuk menghindari duplicate
        $query = $this->siswaAktifQuery();
        
        // Filter tegas untuk walikelas: hanya siswa aktif di kelasnya
        if ($user->role === 'guru' && $user->id_kelas) {
            $query->where('siswa.kelas', $user->id_kelas);
        } elseif ($user->role !== 'admin') {
            // Role lain tidak mengambil dataset walas
            $query->whereRaw('1 = 0');
        }
        
        $walas = $query->orderBy('siswa.nama', 'asc')->get();

        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
       
        return view('siswa.index',compact('siswa','walas','kelas'));
    }


    public function cari(Request $request){
        $user = Auth::user();

        // Izinkan admin dan guru yang merupakan walikelas (memiliki id_kelas) menggunakan filter
        if ($user->role !== 'admin' && !($user->role === 'guru' && $user->id_kelas)) {
            return redirect('/siswa')->with('error', 'Akses filter kelas hanya untuk admin atau walikelas.');
        }

        $search = $request->input('cari');
        $siswa = $this->siswaAktifQuery()
        ->where('kelas.id_kelas','=',"$search")
        ->orderBy('siswa.nama', 'asc')
        ->get();

        // PERBAIKAN: Hapus JOIN dengan tb_walas untuk menghindari duplicate
        $walas = $this->siswaAktifQuery()
        ->orderBy('siswa.nama', 'asc')
        ->get();

        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
        
        // Tandai show_all agar view merender blok admin (filter + aksi penuh)
        $show_all = true;
        return view('siswa.index',compact('siswa','walas','kelas','show_all'));
 
    }

    /**
     * Tampilkan semua data siswa (hanya untuk admin dan walikelas)
     */
    public function semua()
    {
        $user = Auth::user();

        // Hanya admin atau guru yang menjadi walikelas (memiliki id_kelas) yang boleh mengakses
        if ($user->role !== 'admin' && !($user->role === 'guru' && $user->id_kelas)) {
            return redirect('/siswa')->with('error', 'Akses ditolak.');
        }

        $siswa = $this->siswaAktifQuery()
            ->orderBy('siswa.nama', 'asc')
            ->get();

        // Untuk konsistensi view, ambil walas dan kelas seperti pada index()
        $walas = $this->siswaAktifQuery()
            ->orderBy('siswa.nama', 'asc')
            ->get();

        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();

        $show_all = true;
        return view('siswa.index', compact('siswa','walas','kelas','show_all'));
    }

    

    
    public function store(Request $request)
    {
        $messages = [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'in' => 'Pilihan :attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'exists' => 'Pilihan :attribute tidak ada di sistem.',
            'integer' => ':attribute harus berupa angka.',
        ];

        $attributes = [
            'nis' => 'NIS/NISN',
            'nama' => 'Nama Siswa',
            'kelas' => 'Kelas',
            'fase' => 'Fase',
            'semester' => 'Semester',
            'program_keahlian' => 'Program Keahlian',
            'tahun_pelajaran' => 'Tahun Pelajaran',
            'tanggal_raport' => 'Tanggal Raport',
            'keahlian' => 'Konsentrasi Keahlian',
        ];

        $this->validate($request, [
            'nis' => 'required|string|max:225',
            'nama' => 'required|string|max:225',
            'kelas' => 'required|integer|exists:kelas,id_kelas',
            'fase' => 'required|string|in:E,F,G',
            'semester' => 'required|string|in:Ganjil,Genap',
            'program_keahlian' => 'required|string|in:PPLG,TJKT,Desain Komunikasi Visual,Akuntansi Keuangan dan Lembaga,SENI PERTUNJUKAN',
            'tahun_pelajaran' => 'required|string|max:20',
            'tanggal_raport' => 'required|date',
            'keahlian' => 'nullable|string|max:255',
        ], $messages, $attributes);
      
        $siswaBaru = $this->siswa->create([
            'nis' => $request->input('nis'),
            'nama' => $request->input('nama'),
            'kelas' => $request->input('kelas'),
            'fase' => $request->input('fase'),
            'semester' => $request->input('semester'),
            'program_keahlian' => $request->input('program_keahlian'),
            'tahun_pelajaran' => $request->input('tahun_pelajaran'),
            'tanggal_raport' => $request->input('tanggal_raport'),
            'keahlian' => $request->input('keahlian', '-'),
        ]);
        
        // Buat riwayat awal untuk siswa baru dengan status aktif
        RiwayatKelasSemester::create([
            'id_siswa' => $siswaBaru->id_siswa,
            'id_kelas' => $siswaBaru->kelas,
            'semester' => $siswaBaru->semester,
            'tahun_pelajaran' => $siswaBaru->tahun_pelajaran,
            'tanggal_raport' => $siswaBaru->tanggal_raport,
            'status' => 'aktif',
            'keterangan' => 'Data awal siswa'
        ]);

        return redirect('/siswa')->with('success', 'Data Siswa berhasil disimpan');
    }

    
    public function create()
    {
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
        return view('siswa.create', compact('kelas'));
    }

    public function edit($id)
    {
        $siswa = $this->siswa->find($id);
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
        return view('siswa.edit', compact('siswa','kelas'));
    }

    public function markLulus(Request $request, $id)
    {
        $user = Auth::user();

        if (!in_array($user->role, ['admin', 'guru'], true)) {
            return redirect('/dashboard')->with('error', 'Akses ditolak.');
        }

        $siswa = Siswa::find($id);
        if (!$siswa) {
            return redirect('/siswa')->with('error', 'Data siswa tidak ditemukan.');
        }

        // Guru hanya boleh meluluskan siswa di kelas walinya sendiri
        if ($user->role === 'guru') {
            if (!$user->id_kelas || (int) $user->id_kelas !== (int) $siswa->kelas) {
                return redirect('/siswa')->with('error', 'Anda hanya dapat meluluskan siswa di kelas wali Anda sendiri.');
            }
        }

        if (!$this->isKelas12($siswa->kelas)) {
            return redirect('/siswa')->with('error', 'Fitur lulus hanya untuk siswa kelas 12.');
        }

        $tanggalRaport = $request->input('tanggal_raport') ?: $siswa->tanggal_raport ?: now()->toDateString();

        DB::transaction(function () use ($siswa, $tanggalRaport) {
            if (!$siswa->tanggal_raport) {
                $siswa->tanggal_raport = $tanggalRaport;
                $siswa->save();
            }

            $this->promoteSiswaToAlumni($siswa, $tanggalRaport, 'Lulus');
        });

        return redirect('/siswa')->with('success', 'Siswa berhasil ditandai lulus dan masuk ke data alumni.');
    }

    protected function isKelas12($kelasId): bool
    {
        $kelas = Kelas::find($kelasId);

        if (!$kelas) {
            return false;
        }

        $namaKelas = strtoupper(trim((string) $kelas->namakelas));

        return str_contains($namaKelas, 'XII') || str_contains($namaKelas, '12');
    }

    protected function siswaWithLatestRiwayatQuery()
    {
        $latestRiwayatSub = DB::table('tb_riwayat_kelas_semester')
            ->select('id_siswa', DB::raw('MAX(id) as latest_riwayat_id'))
            ->groupBy('id_siswa');

        return Siswa::leftJoinSub($latestRiwayatSub, 'latest_riwayat', function ($join) {
                $join->on('latest_riwayat.id_siswa', '=', 'siswa.id_siswa');
            })
            ->leftJoin('tb_riwayat_kelas_semester as riwayat', 'riwayat.id', '=', 'latest_riwayat.latest_riwayat_id')
            ->leftJoin('kelas', 'kelas.id_kelas', '=', 'siswa.kelas')
            ->select(
                'siswa.*',
                'kelas.id_kelas',
                'kelas.namakelas',
                'riwayat.status as status_riwayat',
                'riwayat.tanggal_raport as tanggal_lulus_terakhir',
                'riwayat.tahun_pelajaran as tahun_pelajaran_riwayat'
            );
    }

    protected function siswaAktifQuery()
    {
        return $this->siswaWithLatestRiwayatQuery()
            ->where(function ($query) {
                $query->whereNull('riwayat.status')
                    ->orWhere('riwayat.status', '!=', 'selesai');
            });
    }

    protected function promoteSiswaToAlumni(Siswa $siswa, ?string $tanggalRaport = null, string $keterangan = 'Lulus'): void
    {
        $tanggalRaport = $tanggalRaport ?: $siswa->tanggal_raport ?: now()->toDateString();

        RiwayatKelasSemester::where('id_siswa', $siswa->id_siswa)
            ->where('status', 'aktif')
            ->update([
                'status' => 'selesai',
                'tanggal_raport' => $tanggalRaport,
                'keterangan' => $keterangan,
            ]);

        $riwayatTerakhir = RiwayatKelasSemester::where('id_siswa', $siswa->id_siswa)
            ->orderBy('id', 'desc')
            ->first();

        if (!$riwayatTerakhir) {
            RiwayatKelasSemester::create([
                'id_siswa' => $siswa->id_siswa,
                'id_kelas' => $siswa->kelas,
                'semester' => $siswa->semester,
                'tahun_pelajaran' => $siswa->tahun_pelajaran,
                'tanggal_raport' => $tanggalRaport,
                'status' => 'selesai',
                'keterangan' => $keterangan,
            ]);

            return;
        }

        if ($riwayatTerakhir->status !== 'selesai') {
            $riwayatTerakhir->status = 'selesai';
            $riwayatTerakhir->tanggal_raport = $tanggalRaport;
            $riwayatTerakhir->keterangan = $keterangan;
            $riwayatTerakhir->save();
        }
    }


    public function update(Request $request, $id)
    {
        $siswa = Siswa::find($id);

        $messages = [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'in' => 'Pilihan :attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'exists' => 'Pilihan :attribute tidak ada di sistem.',
            'integer' => ':attribute harus berupa angka.',
        ];

        $attributes = [
            'nis' => 'NIS/NISN',
            'nama' => 'Nama Siswa',
            'kelas' => 'Kelas',
            'fase' => 'Fase',
            'semester' => 'Semester',
            'program_keahlian' => 'Program Keahlian',
            'tahun_pelajaran' => 'Tahun Pelajaran',
            'tanggal_raport' => 'Tanggal Raport',
            'keahlian' => 'Konsentrasi Keahlian',
        ];

        $this->validate($request, [
            'nis' => 'required',
            'nama' => 'required',
            'kelas' => 'required',
            'fase' => 'required',
            'semester' => 'required|string|in:Ganjil,Genap',
            'program_keahlian' => 'required|string|in:PPLG,TJKT,Desain Komunikasi Visual,Akuntansi Keuangan dan Lembaga,SENI PERTUNJUKAN',
            'tahun_pelajaran' => 'required|string|max:20',
            'tanggal_raport' => 'required|date',
            'keahlian' => 'nullable|string|max:255',
        ], $messages, $attributes);

        // Simpan nilai lama untuk perbandingan (SEBELUM update)
        $kelasLama = (int)$siswa->kelas;
        $semesterLama = $siswa->semester;
        $tahunPelajaranLama = $siswa->tahun_pelajaran;
        $tanggalRaportLama = $siswa->tanggal_raport; // Simpan tanggal raport LAMA sebelum diubah
       
        // Update data siswa
        $siswa->nis = $request->input('nis');
        $siswa->nama = $request->input('nama');
        $siswa->kelas = (int)$request->input('kelas');
        $siswa->fase = $request->input('fase');
        $siswa->semester = $request->input('semester');
        $siswa->program_keahlian = $request->input('program_keahlian');
        $siswa->tahun_pelajaran = $request->input('tahun_pelajaran');
        $siswa->tanggal_raport = $request->input('tanggal_raport');
        $siswa->keahlian = $request->input('keahlian', '-');
        $kelasBaruId = (int) $request->input('kelas');
        $isLulus = $request->boolean('lulus_siswa') && $this->isKelas12($kelasBaruId);
        
        // Tentukan apakah ada perubahan kelas/semester
        $kelasBaru = (int)$siswa->kelas;
        $semesterBaru = $siswa->semester;
        $adaPerubahanKelas = ($kelasLama != $kelasBaru);
        $adaPerubahanSemester = ($semesterLama != $semesterBaru);
        $adaPerubahan = $adaPerubahanKelas || $adaPerubahanSemester || ($tahunPelajaranLama != $siswa->tahun_pelajaran);
        
        // Jika ada perubahan kelas/semester, pastikan data lama tetap dengan kelas/semester lama
        // dan buat data baru yang bersih untuk kelas/semester baru
        if ($adaPerubahanKelas || $adaPerubahanSemester) {
            // PENTING: JANGAN update data yang sudah memiliki kelas/semester yang jelas
            // Hanya update data yang kelas/semester-nya NULL dengan kelas/semester LAMA
            // Ini untuk memastikan data lama tetap tersimpan dengan kelas/semester lama
            // Jangan sampai data lama ter-update dengan kelas baru saat siswa pindah
            
            // PENTING: JANGAN update data yang sudah memiliki kelas/semester yang jelas
            // Hanya update data yang kelas/semester-nya NULL dengan kelas/semester LAMA
            // Ini untuk memastikan data lama tetap tersimpan dengan kelas/semester lama
            // Jangan sampai data lama ter-update dengan kelas baru saat siswa pindah
            
            // Update data ekskul yang kelas/semester-nya NULL dengan kelas/semester LAMA
            // Hanya untuk data yang BUKAN untuk kelas/semester baru
            // JANGAN update data yang sudah memiliki kelas/semester yang jelas (tidak NULL)
            DB::table('tb_ekskul')
                ->where('nis', $siswa->id_siswa)
                ->whereNull('kelas')  // Hanya yang kelas-nya NULL
                ->whereNull('semester')  // Hanya yang semester-nya NULL
                ->where(function($q) use ($kelasBaru, $semesterBaru) {
                    // Pastikan bukan untuk kelas/semester baru (untuk keamanan)
                    $q->where(function($subQ) use ($kelasBaru) {
                        $subQ->where('kelas', '!=', $kelasBaru)
                             ->orWhereNull('kelas');
                    })
                    ->where(function($subQ) use ($semesterBaru) {
                        $subQ->where('semester', '!=', $semesterBaru)
                             ->orWhereNull('semester');
                    });
                })
                ->update([
                    'kelas' => $kelasLama,
                    'semester' => $semesterLama,
                    'updated_at' => now(),
                ]);
            
            // Update data absensi yang kelas/semester-nya NULL dengan kelas/semester LAMA
            // Hanya untuk data yang BUKAN untuk kelas/semester baru
            // JANGAN update data yang sudah memiliki kelas/semester yang jelas (tidak NULL)
            DB::table('tb_absensi')
                ->where('nis', $siswa->id_siswa)
                ->whereNull('kelas')  // Hanya yang kelas-nya NULL
                ->whereNull('semester')  // Hanya yang semester-nya NULL
                ->where(function($q) use ($kelasBaru, $semesterBaru) {
                    // Pastikan bukan untuk kelas/semester baru (untuk keamanan)
                    $q->where(function($subQ) use ($kelasBaru) {
                        $subQ->where('kelas', '!=', $kelasBaru)
                             ->orWhereNull('kelas');
                    })
                    ->where(function($subQ) use ($semesterBaru) {
                        $subQ->where('semester', '!=', $semesterBaru)
                             ->orWhereNull('semester');
                    });
                })
                ->update([
                    'kelas' => $kelasLama,
                    'semester' => $semesterLama,
                    'updated_at' => now(),
                ]);
            
            // Hapus data ekskul dan absensi untuk kelas/semester baru (jika ada)
            // Ini untuk memastikan data benar-benar bersih dan tidak ada duplikasi
            DB::table('tb_ekskul')
                ->where('nis', $siswa->id_siswa)
                ->where('kelas', $kelasBaru)
                ->where('semester', $semesterBaru)
                ->delete();
            
            DB::table('tb_absensi')
                ->where('nis', $siswa->id_siswa)
                ->where('kelas', $kelasBaru)
                ->where('semester', $semesterBaru)
                ->delete();
            
            // Buat ekskul baru dengan data bersih (default values) untuk kelas/semester baru
            // PASTIKAN tidak menyalin data dari kelas lama - gunakan nilai default saja
            DB::table('tb_ekskul')->insert([
                'nis' => $siswa->id_siswa,
                'kelas' => $kelasBaru,
                'semester' => $semesterBaru,
                'namaekskul' => '-',
                'ket' => '-',
                'namaekskul2' => '-',
                'ket2' => '-',
                'namaekskul3' => '-',
                'ket3' => '-',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Buat absensi baru dengan data bersih (default values) untuk kelas/semester baru
            // PASTIKAN tidak menyalin data dari kelas lama - gunakan nilai default saja
            DB::table('tb_absensi')->insert([
                'nis' => $siswa->id_siswa,
                'kelas' => $kelasBaru,
                'semester' => $semesterBaru,
                'sakit' => '-',
                'izin' => '-',
                'alpha' => '-',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        
        // Catat perubahan kelas/semester ke riwayat jika ada perubahan
        // PENTING: Lakukan SEBELUM save() untuk memastikan data lama masih tersedia
        if ($adaPerubahan) {
            // Gunakan tanggal raport LAMA yang sudah disimpan sebelumnya
            // Jika tidak ada, ambil dari riwayat aktif yang akan ditutup
            if (!$tanggalRaportLama) {
                $riwayatAktif = RiwayatKelasSemester::where('id_siswa', $siswa->id_siswa)
                    ->where('status', 'aktif')
                    ->first();
                if ($riwayatAktif && $riwayatAktif->tanggal_raport) {
                    $tanggalRaportLama = $riwayatAktif->tanggal_raport;
                }
            }
            
            // Ambil tanggal raport BARU (dari request)
            $tanggalRaportBaru = $request->input('tanggal_raport') ?? null;
            
            // Tutup riwayat sebelumnya jika ada yang masih aktif
            // PENTING: Hanya update riwayat dengan status 'aktif', JANGAN update riwayat yang sudah 'selesai'
            // Simpan tanggal raport LAMA ke riwayat yang ditutup (kelas lama)
            RiwayatKelasSemester::where('id_siswa', $siswa->id_siswa)
                ->where('status', 'aktif') // HANYA update riwayat aktif, tidak mempengaruhi riwayat selesai
                ->update([
                    'status' => 'selesai',
                    'tanggal_raport' => $tanggalRaportLama // Simpan tanggal raport LAMA (sebelum pindah kelas)
                ]);
            
            // Buat riwayat baru dengan tanggal raport yang BARU (kelas baru)
            RiwayatKelasSemester::create([
                'id_siswa' => $siswa->id_siswa,
                'id_kelas' => $siswa->kelas,
                'semester' => $siswa->semester,
                'tahun_pelajaran' => $siswa->tahun_pelajaran,
                'tanggal_raport' => $tanggalRaportBaru, // Tanggal raport BARU untuk kelas baru
                'status' => 'aktif',
                'keterangan' => $adaPerubahanKelas ? 'Pindah kelas' : ($adaPerubahanSemester ? 'Perubahan semester' : 'Perubahan tahun pelajaran')
            ]);
        }
        
        // Simpan perubahan data siswa
        $siswa->save();

        if ($isLulus) {
            $this->promoteSiswaToAlumni($siswa, $siswa->tanggal_raport, 'Lulus');
        }
        
        return redirect("/siswa")->with('success', 'Data Siswa berhasil diupdate'); 
    }
    
    public function riwayatKelasSemester()
    {
        $user = Auth::user();
        
        // Validasi: hanya siswa yang bisa melihat riwayat mereka sendiri
        if ($user->role !== 'siswa') {
            return redirect('/dashboard')->with('error', 'Akses ditolak.');
        }
        
        $siswaId = $user->reference_id ?? null;
        if (!$siswaId) {
            return redirect('/dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }
        
        // Ambil data siswa - coba cari berdasarkan id_siswa dulu, jika tidak ketemu cari berdasarkan nis
        $siswa = Siswa::find($siswaId);
        if (!$siswa) {
            // Jika tidak ketemu, coba cari berdasarkan nis (jika reference_id adalah nis)
            $siswa = Siswa::where('nis', $siswaId)->first();
        }
        if (!$siswa) {
            return redirect('/dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }
        
        // Gunakan id_siswa yang benar untuk query riwayat
        $idSiswaBenar = $siswa->id_siswa;
        
        // Ambil riwayat kelas dan semester - TAMPILKAN SEMUA (aktif dan selesai)
        // Pastikan tidak ada filter status yang membatasi hasil
        $riwayat = RiwayatKelasSemester::where('id_siswa', $idSiswaBenar)
            ->whereIn('status', ['aktif', 'selesai']) // Eksplisit: ambil semua status
            ->with('kelas')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Jika belum ada riwayat, buat riwayat dari data saat ini
        if ($riwayat->isEmpty() && $siswa->kelas) {
            // Cek apakah ada riwayat dari tb_nilai
            $riwayatDariNilai = DB::table('tb_nilai')
                ->where('nis', $idSiswaBenar)
                ->whereNotNull('kelas')
                ->whereNotNull('semester')
                ->select('kelas', 'semester', DB::raw('MIN(created_at) as created_at'))
                ->groupBy('kelas', 'semester')
                ->orderBy('created_at', 'asc')
                ->get();
            
            if ($riwayatDariNilai->isNotEmpty()) {
                foreach ($riwayatDariNilai as $index => $item) {
                    $isAktif = ($index === $riwayatDariNilai->count() - 1) && 
                               ($item->kelas == $siswa->kelas && $item->semester == $siswa->semester);
                    
                    RiwayatKelasSemester::create([
                        'id_siswa' => $idSiswaBenar,
                        'id_kelas' => $item->kelas,
                        'semester' => $item->semester,
                        'tahun_pelajaran' => $siswa->tahun_pelajaran ?? null,
                        'status' => $isAktif ? 'aktif' : 'selesai',
                        'keterangan' => 'Riwayat dari data nilai'
                    ]);
                }
            } else {
                // Buat riwayat dari data siswa saat ini
                RiwayatKelasSemester::create([
                    'id_siswa' => $idSiswaBenar,
                    'id_kelas' => $siswa->kelas,
                    'semester' => $siswa->semester ?? 'Ganjil',
                    'tahun_pelajaran' => $siswa->tahun_pelajaran ?? null,
                    'status' => 'aktif',
                    'keterangan' => 'Data awal'
                ]);
            }
            
            // Ambil ulang riwayat - TAMPILKAN SEMUA (aktif dan selesai)
            // Pastikan tidak ada filter status yang membatasi hasil
            $riwayat = RiwayatKelasSemester::where('id_siswa', $idSiswaBenar)
                ->whereIn('status', ['aktif', 'selesai']) // Eksplisit: ambil semua status
                ->with('kelas')
                ->orderBy('created_at', 'desc')
                ->get();
        }
        
        return view('siswa.riwayat_kelas_semester', compact('siswa', 'riwayat'));
    }
    
    /**
     * Tampilkan riwayat kelas semester siswa untuk admin
     */
    public function adminRiwayatKelasSemester($id)
    {
        $user = Auth::user();
        
        // Validasi: hanya admin yang bisa akses
        if ($user->role !== 'admin') {
            return redirect('/dashboard')->with('error', 'Akses ditolak.');
        }
        
        // Ambil data siswa
        $siswa = Siswa::find($id);
        if (!$siswa) {
            return redirect('/siswa')->with('error', 'Data siswa tidak ditemukan.');
        }
        
        // Ambil riwayat kelas dan semester - TAMPILKAN SEMUA (aktif dan selesai)
        // Pastikan tidak ada filter status yang membatasi hasil
        $riwayat = RiwayatKelasSemester::where('id_siswa', $id)
            ->whereIn('status', ['aktif', 'selesai']) // Eksplisit: ambil semua status
            ->with('kelas')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return view('siswa.admin_riwayat_kelas_semester', compact('siswa', 'riwayat'));
    }

    /**
     * Tampilkan daftar alumni untuk admin
     */
    public function alumni(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'admin') {
            return redirect('/dashboard')->with('error', 'Akses ditolak.');
        }

        [$alumni, $jumlahAlumni, $totalAlumni, $search, $selectedYear, $selectedProgram, $alumniYears, $alumniPrograms] = $this->getAlumniDataset($request);

        return view('alumni.index', compact('alumni', 'jumlahAlumni', 'totalAlumni', 'search', 'selectedYear', 'selectedProgram', 'alumniYears', 'alumniPrograms'));
    }

    protected function getAlumniDataset(Request $request): array
    {
        $search = trim((string) $request->input('q', ''));
        $selectedYear = trim((string) $request->input('tahun_kelulusan', ''));
        $selectedProgram = trim((string) $request->input('program_keahlian', ''));

        $latestRiwayatSub = DB::table('tb_riwayat_kelas_semester')
            ->select('id_siswa', DB::raw('MAX(id) as latest_riwayat_id'))
            ->groupBy('id_siswa');

        $baseQuery = Siswa::joinSub($latestRiwayatSub, 'latest_riwayat', function ($join) {
                $join->on('latest_riwayat.id_siswa', '=', 'siswa.id_siswa');
            })
            ->join('tb_riwayat_kelas_semester as riwayat', 'riwayat.id', '=', 'latest_riwayat.latest_riwayat_id')
            ->leftJoin('kelas', 'kelas.id_kelas', '=', 'riwayat.id_kelas')
            ->where('riwayat.status', 'selesai')
            ->select(
                'siswa.*',
                'kelas.namakelas as nama_kelas_terakhir',
                'riwayat.id_kelas as id_kelas_terakhir',
                'riwayat.semester as semester_terakhir',
                'riwayat.tahun_pelajaran as tahun_pelajaran_terakhir',
                'riwayat.tanggal_raport as tanggal_raport_terakhir',
                'riwayat.keterangan as keterangan_terakhir',
                'riwayat.status as status_riwayat',
                DB::raw("COALESCE(YEAR(riwayat.tanggal_raport), CAST(RIGHT(riwayat.tahun_pelajaran, 4) AS UNSIGNED)) as tahun_kelulusan")
            )
            ->orderBy('siswa.nama', 'asc');

        $alumniYears = (clone $baseQuery)
            ->get()
            ->pluck('tahun_kelulusan')
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $alumniPrograms = (clone $baseQuery)
            ->get()
            ->pluck('program_keahlian')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $totalAlumni = (clone $baseQuery)->count();

        $query = clone $baseQuery;

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('siswa.nama', 'like', '%' . $search . '%')
                  ->orWhere('siswa.nis', 'like', '%' . $search . '%')
                  ->orWhere('kelas.namakelas', 'like', '%' . $search . '%');
            });
        }

        if ($selectedYear !== '') {
            $query->whereRaw('COALESCE(YEAR(riwayat.tanggal_raport), CAST(RIGHT(riwayat.tahun_pelajaran, 4) AS UNSIGNED)) = ?', [$selectedYear]);
        }

        if ($selectedProgram !== '') {
            $query->where('siswa.program_keahlian', $selectedProgram);
        }

        $alumni = $query->get();
        $jumlahAlumni = $alumni->count();

        return [$alumni, $jumlahAlumni, $totalAlumni, $search, $selectedYear, $selectedProgram, $alumniYears, $alumniPrograms];
    }

    /**
     * Tampilkan form edit riwayat kelas semester
     */
    public function editRiwayatKelasSemester($id)
    {
        $user = Auth::user();
        
        // Validasi: hanya admin yang bisa akses
        if ($user->role !== 'admin') {
            return redirect('/dashboard')->with('error', 'Akses ditolak.');
        }
        
        $riwayat = RiwayatKelasSemester::with(['siswa', 'kelas'])->find($id);
        if (!$riwayat) {
            return redirect()->back()->with('error', 'Riwayat kelas semester tidak ditemukan.');
        }
        
        // Ambil semua kelas untuk dropdown
        $kelasList = Kelas::orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
        
        return view('siswa.edit_riwayat_kelas_semester', compact('riwayat', 'kelasList'));
    }
    
    /**
     * Update riwayat kelas semester
     */
    public function updateRiwayatKelasSemester(Request $request, $id)
    {
        $user = Auth::user();
        
        // Validasi: hanya admin yang bisa akses
        if ($user->role !== 'admin') {
            return redirect('/dashboard')->with('error', 'Akses ditolak.');
        }
        
        $riwayat = RiwayatKelasSemester::find($id);
        if (!$riwayat) {
            return redirect()->back()->with('error', 'Riwayat kelas semester tidak ditemukan.');
        }
        
        $this->validate($request, [
            'id_kelas' => 'required|exists:kelas,id_kelas',
            'semester' => 'required|in:Ganjil,Genap',
            'tahun_pelajaran' => 'nullable|string|max:20',
            'tanggal_raport' => 'nullable|date',
            'status' => 'required|in:aktif,selesai',
            'keterangan' => 'nullable|string|max:255',
        ]);
        
        $riwayat->id_kelas = $request->input('id_kelas');
        $riwayat->semester = $request->input('semester');
        $riwayat->tahun_pelajaran = $request->input('tahun_pelajaran');
        $riwayat->tanggal_raport = $request->input('tanggal_raport');
        $riwayat->status = $request->input('status');
        $riwayat->keterangan = $request->input('keterangan');
        $riwayat->save();
        
        return redirect()->route('admin.riwayat.kelas.semester', $riwayat->id_siswa)
            ->with('success', 'Riwayat kelas semester berhasil diupdate.');
    }
    
    /**
     * Hapus riwayat kelas semester
     */
    public function destroyRiwayatKelasSemester($id)
    {
        $user = Auth::user();
        
        // Validasi: hanya admin yang bisa akses
        if ($user->role !== 'admin') {
            return redirect('/dashboard')->with('error', 'Akses ditolak.');
        }
        
        $riwayat = RiwayatKelasSemester::find($id);
        if (!$riwayat) {
            return redirect()->back()->with('error', 'Riwayat kelas semester tidak ditemukan.');
        }
        
        $idSiswa = $riwayat->id_siswa;
        $riwayat->delete();
        
        return redirect()->route('admin.riwayat.kelas.semester', $idSiswa)
            ->with('success', 'Riwayat kelas semester berhasil dihapus.');
    }

   
    public function delete($id)
    {
        $siswa = Siswa::find($id);
        $siswa->delete();
        return redirect("/siswa");
    }
}
