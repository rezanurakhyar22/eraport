<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Walas;
use App\Models\Kelas;
use App\Models\GuruMapelKelas;
use App\Models\Mapel;
use App\Models\AdminUser;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Session;

class WalasController extends Controller
{
    protected $walas;
    protected $kelas;

    
    public function __construct(Walas $walas,Kelas $kelas){
        $this->walas = $walas;
        $this->kelas = $kelas;
    }

    public function index()
    {
        //
        $walas = $this->walas->all();
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
        // $walas = Walas::join('kelas','kelas.id_kelas','=','tb_walas.id_kelas')
        // ->select('tb_walas.*','kelas.namakelas')
        // ->get();
        return view('walas.index',compact('walas','kelas'));
    }

    

    
    public function store(Request $request)
    {
        // Trim dan normalisasi username (uppercase untuk konsistensi dengan data existing)
        $username = strtoupper(trim($request->input('username')));
        
        // Validasi field lainnya
        $isAdmin = $request->has('is_admin') && $request->input('is_admin') == '1';
        
        $validated = $this->validate($request, [
            'namawalas' => 'required|string|max:225',
            'password' => 'required|string',
            'nuptk' => 'nullable|string|max:30',
            'id_kelas' => 'nullable|integer',
            'email' => $isAdmin ? 'required|email|max:255' : 'nullable|email|max:255',
        ]);

        // Validasi username manual setelah trim dan normalize
        if (empty($username)) {
            return redirect('/walas/create')
                ->withInput()
                ->withErrors(['username' => 'Username wajib diisi.']);
        }

        // Cek apakah username sudah ada di walas (case-insensitive dan trim)
        $existingWalas = Walas::whereRaw('UPPER(TRIM(username)) = ?', [$username])->first();
        if ($existingWalas) {
            return redirect('/walas/create')
                ->withInput()
                ->withErrors(['username' => 'Username sudah digunakan. Silakan gunakan username lain.']);
        }

        // Cek apakah username sudah ada di admin_users (case-insensitive)
        $existingAdmin = AdminUser::whereRaw('UPPER(TRIM(username)) = ?', [$username])->first();
        if ($existingAdmin) {
            return redirect('/walas/create')
                ->withInput()
                ->withErrors(['username' => 'Username sudah digunakan sebagai admin. Silakan gunakan username lain.']);
        }

        // Cek email jika is_admin
        if ($isAdmin) {
            $email = trim($request->input('email'));
            if (empty($email)) {
                return redirect('/walas/create')
                    ->withInput()
                    ->withErrors(['email' => 'Email wajib diisi jika guru ditambahkan sebagai admin.']);
            }
            
            // Cek email sudah digunakan di admin_users
            $existingEmail = AdminUser::where('email', $email)->first();
            if ($existingEmail) {
                return redirect('/walas/create')
                    ->withInput()
                    ->withErrors(['email' => 'Email sudah digunakan. Silakan gunakan email lain.']);
            }
        }

        // Buat data walas baru dengan username yang sudah di-trim dan di-uppercase
        $walas = new Walas();
        $walas->username = $username;
        $walas->namawalas = trim($request->input('namawalas'));
        $walas->password = bcrypt($request->input('password'));
        $walas->nuptk = $request->input('nuptk') ? trim($request->input('nuptk')) : null;
        $walas->id_kelas = (int) ($request->input('id_kelas') ?? 0);
        $walas->save();

        // Jika dicentang sebagai admin, buat record di admin_users
        if ($isAdmin) {
            try {
                AdminUser::create([
                    'name' => trim($request->input('namawalas')),
                    'username' => $username,
                    'email' => trim($request->input('email')),
                    'password' => bcrypt($request->input('password')),
                ]);
            } catch (\Exception $e) {
                // Jika gagal membuat admin, hapus walas yang sudah dibuat
                $walas->delete();
                return redirect('/walas/create')
                    ->withInput()
                    ->withErrors(['is_admin' => 'Gagal menambahkan sebagai admin: ' . $e->getMessage()]);
            }
        }

        $message = 'Data guru berhasil ditambahkan';
        if ($isAdmin) {
            $message .= ' dan ditambahkan sebagai admin';
        }

        return redirect('/walas')->with('success', $message);
    }

    
    public function create()
    {
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
        return view('walas.create', compact('kelas'));
    }

    public function edit($id)
    {
        $walas = Walas::find($id);
        
        if (!$walas) {
            return redirect('/walas')->with('error', 'Data guru tidak ditemukan');
        }
        
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
        return view('walas.edit', compact('walas','kelas'));
    }


    public function update(Request $request, $id)
    {
        // Cari walas berdasarkan ID
        $walas = Walas::find($id);

        if (!$walas) {
            return redirect('/walas')->with('error', 'Data guru tidak ditemukan');
        }

        // Trim dan normalisasi username (uppercase untuk konsistensi)
        $username = strtoupper(trim($request->input('username')));
        $isAdmin = $request->has('is_admin') && $request->input('is_admin') == '1';
        
        // Validasi field lainnya
        $validated = $this->validate($request, [
            'namawalas' => 'required|string|max:225',
            'nuptk' => 'nullable|string|max:30',
            'id_kelas' => 'nullable|integer',
            'password' => 'nullable|string',
            'email' => $isAdmin ? 'required|email|max:255' : 'nullable|email|max:255',
        ]);

        // Validasi username manual dengan cek unique (ignore current record)
        if (empty($username)) {
            return redirect("/walas/{$id}/edit")
                ->withInput()
                ->withErrors(['username' => 'Username wajib diisi.']);
        }

        // Cek apakah username sudah digunakan oleh walas lain
        $existingWalas = Walas::whereRaw('UPPER(TRIM(username)) = ?', [$username])
            ->where('id_walas', '!=', $id)
            ->first();
            
        if ($existingWalas) {
            return redirect("/walas/{$id}/edit")
                ->withInput()
                ->withErrors(['username' => 'Username sudah digunakan oleh walikelas lain.']);
        }

        // Cek apakah username sudah digunakan di admin_users (kecuali untuk admin yang sama)
        $oldUsername = strtoupper(trim($walas->username));
        $existingAdmin = AdminUser::whereRaw('UPPER(TRIM(username)) = ?', [$username])->first();
        if ($existingAdmin && strtoupper(trim($existingAdmin->username)) !== $oldUsername) {
            return redirect("/walas/{$id}/edit")
                ->withInput()
                ->withErrors(['username' => 'Username sudah digunakan sebagai admin. Silakan gunakan username lain.']);
        }

        // Cek email jika is_admin
        if ($isAdmin) {
            $email = trim($request->input('email'));
            if (empty($email)) {
                return redirect("/walas/{$id}/edit")
                    ->withInput()
                    ->withErrors(['email' => 'Email wajib diisi jika guru ditambahkan sebagai admin.']);
            }
            
            // Cek email sudah digunakan di admin_users (kecuali untuk admin yang sama)
            $existingEmail = AdminUser::where('email', $email)->first();
            if ($existingEmail && strtoupper(trim($existingEmail->username)) !== $oldUsername) {
                return redirect("/walas/{$id}/edit")
                    ->withInput()
                    ->withErrors(['email' => 'Email sudah digunakan. Silakan gunakan email lain.']);
            }
        }

        // Update semua field
        $walas->username = $username;
        $walas->namawalas = trim($request->input('namawalas'));
        $walas->nuptk = $request->input('nuptk') ? trim($request->input('nuptk')) : null;
        
        // Update id_kelas (walikelas)
        $idKelas = $request->input('id_kelas');
        $walas->id_kelas = $idKelas ? (int) $idKelas : 0;

        // Update password jika diisi
        $passwordChanged = false;
        if ($request->filled('password')) {
            $walas->password = bcrypt($request->input('password'));
            $passwordChanged = true;
        }

        $walas->save();

        // Handle admin_users
        $oldAdmin = AdminUser::whereRaw('UPPER(TRIM(username)) = ?', [$oldUsername])->first();
        
        if ($isAdmin) {
            // Jika dicentang sebagai admin
            if ($oldAdmin) {
                // Update admin yang sudah ada
                $oldAdmin->name = trim($request->input('namawalas'));
                $oldAdmin->username = $username;
                $oldAdmin->email = trim($request->input('email'));
                if ($passwordChanged) {
                    $oldAdmin->password = bcrypt($request->input('password'));
                } else {
                    // Jika password tidak diubah, sync dengan password dari walas
                    $oldAdmin->password = $walas->password;
                }
                $oldAdmin->save();
            } else {
                // Buat admin baru
                try {
                    $adminData = [
                        'name' => trim($request->input('namawalas')),
                        'username' => $username,
                        'email' => trim($request->input('email')),
                    ];
                    
                    // Jika password diubah, gunakan password baru, jika tidak gunakan password dari walas
                    if ($passwordChanged) {
                        $adminData['password'] = bcrypt($request->input('password'));
                    } else {
                        // Gunakan password yang sudah ada di walas (sudah di-hash)
                        $adminData['password'] = $walas->password;
                    }
                    
                    AdminUser::create($adminData);
                } catch (\Exception $e) {
                    return redirect("/walas/{$id}/edit")
                        ->withInput()
                        ->withErrors(['is_admin' => 'Gagal menambahkan sebagai admin: ' . $e->getMessage()]);
                }
            }
        } else {
            // Jika tidak dicentang, hapus dari admin_users jika ada
            if ($oldAdmin) {
                $oldAdmin->delete();
            }
        }

        $message = 'Data guru berhasil diupdate';
        if ($isAdmin && !$oldAdmin) {
            $message .= ' dan ditambahkan sebagai admin';
        } elseif (!$isAdmin && $oldAdmin) {
            $message .= ' dan dihapus dari admin';
        } elseif ($isAdmin && $oldAdmin) {
            $message .= ' dan data admin diperbarui';
        }

        return redirect("/walas")->with('success', $message); 
    }

   
    public function delete($id)
    {
        $walas = Walas::find($id);
        
        if (!$walas) {
            return redirect("/walas")->with('error', 'Data guru tidak ditemukan');
        }

        // Hapus dari admin_users jika ada
        $adminUser = AdminUser::whereRaw('UPPER(TRIM(username)) = ?', [strtoupper(trim($walas->username))])->first();
        if ($adminUser) {
            $adminUser->delete();
        }

        $walas->delete();
        return redirect("/walas")->with('success', 'Data guru berhasil dihapus');
    }

    public function indexlogin(){
        return view('login');
    }

    public function login(Request $request)
   {
        
        $data = [
            'username'=> $request->input('username'),
            'password'=> $request->input('password'),

        ];

        if (Auth::attempt($data))
        {
            return redirect()->route('dashboard');
        }else{
            Session::flash('error','Username atau Password salah');
            return redirect('/');
        }

   }

   public function logout()
   {
        Auth::logout();
        return redirect('/');
   }

    // Method untuk mengelola mata pelajaran per kelas
    public function mapelKelas($id)
    {
        $walas = Walas::find($id);
        
        if (!$walas) {
            return redirect('/walas')->with('error', 'Data guru tidak ditemukan');
        }
        
        // Cek apakah tabel tb_guru_mapel_kelas sudah ada
        try {
            DB::select("SELECT 1 FROM tb_guru_mapel_kelas LIMIT 1");
        } catch (\Exception $e) {
            return redirect('/walas')->with('error', 
                'Tabel tb_guru_mapel_kelas belum dibuat. Silakan jalankan SQL migration terlebih dahulu. ' .
                'Buka file create_tb_guru_mapel_kelas.sql dan jalankan query di database raport_mhs.'
            );
        }
        
        $mapel = Mapel::orderBy('namamapel', 'asc')->get();
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
        
        // Ambil data mata pelajaran per kelas yang sudah diatur
        try {
            $guruMapelKelas = GuruMapelKelas::where('id_walas', $id)
                ->with(['mapel', 'kelas'])
                ->get()
                ->groupBy('id_kelas');
        } catch (\Exception $e) {
            $guruMapelKelas = collect([]);
        }
        
        return view('walas.mapel_kelas', compact('walas', 'mapel', 'kelas', 'guruMapelKelas'));
    }

    // Method untuk menyimpan mata pelajaran per kelas
    public function storeMapelKelas(Request $request, $id)
    {
        $walas = Walas::find($id);
        
        if (!$walas) {
            return redirect('/walas')->with('error', 'Data guru tidak ditemukan');
        }

        // Cek apakah tabel tb_guru_mapel_kelas sudah ada
        try {
            DB::select("SELECT 1 FROM tb_guru_mapel_kelas LIMIT 1");
        } catch (\Exception $e) {
            return redirect('/walas')->with('error', 
                'Tabel tb_guru_mapel_kelas belum dibuat. Silakan jalankan SQL migration terlebih dahulu. ' .
                'Buka file create_tb_guru_mapel_kelas.sql dan jalankan query di database raport_mhs.'
            );
        }

        $request->validate([
            'id_kelas' => 'required|array',
            'id_kelas.*' => 'required|integer|exists:kelas,id_kelas',
            'id_mapel' => 'required|array',
            'id_mapel.*' => 'required|integer|exists:tb_mapel,id_mapel',
        ]);

        $idKelasArray = $request->input('id_kelas', []);
        $idMapelArray = $request->input('id_mapel', []);

        // Proses untuk setiap kelas yang dipilih
        foreach ($idKelasArray as $idKelas) {
            // Hapus semua relasi untuk kelas ini terlebih dahulu
            GuruMapelKelas::where('id_walas', $id)
                ->where('id_kelas', $idKelas)
                ->delete();

            // Simpan relasi baru untuk setiap mata pelajaran pada kelas ini
            foreach ($idMapelArray as $idMapel) {
                GuruMapelKelas::create([
                    'id_walas' => $id,
                    'id_mapel' => $idMapel,
                    'id_kelas' => $idKelas,
                ]);
            }
        }

        $jumlahKelas = count($idKelasArray);
        $jumlahMapel = count($idMapelArray);
        $message = "Mata pelajaran berhasil ditambahkan untuk {$jumlahKelas} kelas dengan {$jumlahMapel} mata pelajaran";

        return redirect("/walas/{$id}/mapel-kelas")
            ->with('success', $message);
    }

    // Method untuk menampilkan form edit mata pelajaran per kelas
    public function editMapelKelas($id, $idKelas)
    {
        $walas = Walas::find($id);
        
        if (!$walas) {
            return redirect('/walas')->with('error', 'Data guru tidak ditemukan');
        }
        
        // Cek apakah tabel tb_guru_mapel_kelas sudah ada
        try {
            DB::select("SELECT 1 FROM tb_guru_mapel_kelas LIMIT 1");
        } catch (\Exception $e) {
            return redirect('/walas')->with('error', 
                'Tabel tb_guru_mapel_kelas belum dibuat. Silakan jalankan SQL migration terlebih dahulu. ' .
                'Buka file create_tb_guru_mapel_kelas.sql dan jalankan query di database raport_mhs.'
            );
        }
        
        $mapel = Mapel::orderBy('namamapel', 'asc')->get();
        $kelas = $this->kelas->orderBy('kelas', 'asc')
            ->orderBy('namakelas', 'asc')
            ->get();
        
        // Ambil kelas yang sedang diedit
        $kelasData = $this->kelas->find($idKelas);
        if (!$kelasData) {
            return redirect("/walas/{$id}/mapel-kelas")->with('error', 'Kelas tidak ditemukan');
        }
        
        // Ambil mata pelajaran yang sudah diatur untuk kelas ini
        try {
            $guruMapelKelas = GuruMapelKelas::where('id_walas', $id)
                ->where('id_kelas', $idKelas)
                ->with(['mapel', 'kelas'])
                ->get();
            
            $selectedMapel = $guruMapelKelas->pluck('id_mapel')->toArray();
        } catch (\Exception $e) {
            $guruMapelKelas = collect([]);
            $selectedMapel = [];
        }
        
        return view('walas.edit_mapel_kelas', compact('walas', 'mapel', 'kelas', 'kelasData', 'selectedMapel', 'idKelas'));
    }

    // Method untuk update mata pelajaran per kelas
    public function updateMapelKelas(Request $request, $id, $idKelas)
    {
        $walas = Walas::find($id);
        
        if (!$walas) {
            return redirect('/walas')->with('error', 'Data guru tidak ditemukan');
        }

        // Cek apakah tabel tb_guru_mapel_kelas sudah ada
        try {
            DB::select("SELECT 1 FROM tb_guru_mapel_kelas LIMIT 1");
        } catch (\Exception $e) {
            return redirect('/walas')->with('error', 
                'Tabel tb_guru_mapel_kelas belum dibuat. Silakan jalankan SQL migration terlebih dahulu. ' .
                'Buka file create_tb_guru_mapel_kelas.sql dan jalankan query di database raport_mhs.'
            );
        }

        $request->validate([
            'id_mapel' => 'required|array',
            'id_mapel.*' => 'required|integer|exists:tb_mapel,id_mapel',
        ]);

        $idMapelArray = $request->input('id_mapel', []);

        // Hapus semua relasi untuk kelas ini terlebih dahulu
        GuruMapelKelas::where('id_walas', $id)
            ->where('id_kelas', $idKelas)
            ->delete();

        // Simpan relasi baru
        foreach ($idMapelArray as $idMapel) {
            GuruMapelKelas::create([
                'id_walas' => $id,
                'id_mapel' => $idMapel,
                'id_kelas' => $idKelas,
            ]);
        }

        return redirect("/walas/{$id}/mapel-kelas")
            ->with('success', 'Mata pelajaran per kelas berhasil diupdate');
    }

    // Method untuk menghapus mata pelajaran per kelas
    public function deleteMapelKelas($id, $mapelKelasId)
    {
        $walas = Walas::find($id);
        
        if (!$walas) {
            return redirect('/walas')->with('error', 'Data guru tidak ditemukan');
        }

        $guruMapelKelas = GuruMapelKelas::find($mapelKelasId);
        
        if ($guruMapelKelas && $guruMapelKelas->id_walas == $id) {
            $idKelas = $guruMapelKelas->id_kelas;
            // Hapus semua mata pelajaran untuk kelas ini
            GuruMapelKelas::where('id_walas', $id)
                ->where('id_kelas', $idKelas)
                ->delete();
            return redirect("/walas/{$id}/mapel-kelas")
                ->with('success', 'Mata pelajaran untuk kelas tersebut berhasil dihapus');
        }

        return redirect("/walas/{$id}/mapel-kelas")
            ->with('error', 'Data tidak ditemukan');
    }

    
}
