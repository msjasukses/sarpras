<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Hanya role admin (mis. manajemen user). Berbeda dari middleware "admin" yang juga mengizinkan Kepala Sekolah menyetujui. */
class HanyaAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Halaman ini hanya untuk admin.');
        return $next($request);
    }
}
