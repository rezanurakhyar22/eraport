<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $roles): Response
    {
        $allowed = array_filter(array_map('trim', explode(',', $roles)));

        $user = Auth::user();
        
        // Jika tidak ada user, tolak akses
        if (!$user) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        // Ambil role dari user atau dari session sebagai fallback
        $userRole = $user->role ?? $request->session()->get('user_role', '');
        
        // Jika ada daftar role yang diizinkan, cek apakah role user ada di dalamnya
        if (!empty($allowed)) {
            if (!in_array($userRole, $allowed, true)) {
                abort(403, 'Anda tidak memiliki akses ke halaman ini.');
            }
        }

        return $next($request);
    }
}

