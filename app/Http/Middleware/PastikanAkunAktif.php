<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Keluarkan pengguna yang akunnya dinonaktifkan admin, walau sesinya masih berjalan. */
class PastikanAkunAktif
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi admin sarpras.']);
        }
        return $next($request);
    }
}
