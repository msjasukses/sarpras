<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Membatasi aksi persetujuan (peminjaman, pengadaan, penghapusan, mutasi) untuk admin & Kepala Sekolah. */
class AdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->bisaMenyetujui()) {
            return back()->with('error', 'Hanya admin atau Kepala Sekolah yang dapat melakukan persetujuan.');
        }
        return $next($request);
    }
}
