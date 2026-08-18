<?php

namespace App\Http\Controllers;

use App\Auth\RoleUserProvider;
use App\Models\AdminUser;
use App\Models\Siswa;
use App\Models\Walas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $username = $data['username'];
        $password = $data['password'];
        
        // Coba semua role secara otomatis: admin, guru, siswa
        $roles = ['admin', 'guru', 'siswa'];
        $authenticated = false;
        $role = null;
        $record = null;

        foreach ($roles as $tryRole) {
            [$foundRecord, $isValid] = $this->resolveCredentials($tryRole, $username, $password);
            
            if ($foundRecord && $isValid) {
                $role = $tryRole;
                $record = $foundRecord;
                $authenticated = true;
                break;
            }
        }

        if (!$authenticated || !$record) {
            return back()->withInput($request->only('username'))
                ->with('error', 'Username atau password tidak valid.');
        }

        $roleUser = app(RoleUserProvider::class)->mapToRoleUser($role, $record);

        // Simpan role di session juga untuk memastikan
        $request->session()->put('user_role', $role);
        
        Auth::login($roleUser);
        $request->session()->regenerate();
        
        // Set flag untuk memutar suara ayam berkokok
        $request->session()->flash('login_success', true);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * @return array{0: mixed, 1: bool}
     * @throws ValidationException
     */
    private function resolveCredentials(string $role, string $username, string $password): array
    {
        return match ($role) {
            'admin' => $this->validateAdmin($username, $password),
            'guru' => $this->validateGuru($username, $password),
            'siswa' => $this->validateSiswa($username, $password),
            default => [null, false],
        };
    }

    private function validateAdmin(string $username, string $password): array
    {
        $admin = AdminUser::where('username', $username)
            ->orWhere('email', $username)
            ->first();

        if (!$admin) {
            return [null, false];
        }

        // Check if password is already hashed (bcrypt format starts with $2y$, $2a$, or $2b$)
        $isHashed = preg_match('/^\$2[ayb]\$.{56}$/', $admin->password);
        
        if ($isHashed) {
            // Password is hashed, use Hash::check
            $isValid = Hash::check($password, $admin->password);
        } else {
            // Password is plain text, compare directly
            $isValid = $password === $admin->password;
            
            // If password matches and it's plain text, hash it for future use
            if ($isValid) {
                $admin->password = Hash::make($password);
                $admin->save();
            }
        }

        return [$admin, $isValid];
    }

    private function validateGuru(string $username, string $password): array
    {
        $guru = Walas::where('username', $username)->first();

        if (!$guru) {
            return [null, false];
        }

        // Cek apakah password sudah di-hash (format bcrypt: $2y$, $2a$, atau $2b$)
        $isHashed = $guru->password && preg_match('/^\$2[ayb]\$.{56}$/', $guru->password);
        
        if ($isHashed) {
            // Password sudah di-hash, gunakan Hash::check
            $isValid = Hash::check($password, $guru->password);
        } else {
            // Password belum di-hash atau kosong
            if (empty($guru->password)) {
                // Password kosong, tidak bisa login
                return [$guru, false];
            }
            
            // Password plain text (untuk backward compatibility)
            // Jika cocok, hash password sekarang dan simpan
            $isValid = $password === $guru->password;
            
            if ($isValid) {
                // Hash password dan simpan untuk penggunaan berikutnya
                $guru->password = Hash::make($password);
                $guru->save();
            }
        }

        return [$guru, $isValid];
    }

    private function validateSiswa(string $username, string $password): array
    {
        $siswa = Siswa::where('nis', $username)
            ->orWhere('username', $username)
            ->first();

        if (!$siswa) {
            return [null, false];
        }

        // Check if password matches NIS (default password) or stored password
        $isValid = false;
        if ($siswa->password) {
            // If password is hashed, check it
            $isValid = Hash::check($password, $siswa->password);
        } else {
            // Fallback: check if password matches NIS (for backward compatibility)
            $isValid = $password === $siswa->nis;
        }

        return [$siswa, $isValid];
    }
}

