<?php

namespace App\Http\Controllers;

use App\Models\BarangHabisPakai;
use App\Models\Inventaris;
use App\Models\Pemeliharaan;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\StokOpname;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $inventaris = [
            'jenis' => Inventaris::count(),
            'unit' => (int) Inventaris::sum('jumlah'),
            'nilai' => (float) Inventaris::selectRaw('COALESCE(SUM(harga * jumlah),0) as total')->value('total'),
            'kondisi' => Inventaris::selectRaw('kondisi, SUM(jumlah) as total')->groupBy('kondisi')->pluck('total', 'kondisi'),
        ];

        $bhp = [
            'jenis' => BarangHabisPakai::count(),
            'menipis' => BarangHabisPakai::whereColumn('stok', '<=', 'stok_minimum')->orderBy('stok')->get(),
            'opname_terakhir' => StokOpname::latest('tanggal')->first(),
        ];

        $pemeliharaan = [
            'status' => Pemeliharaan::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'biaya_tahun_ini' => (float) Pemeliharaan::whereYear('tanggal', now()->year)->sum('biaya'),
            'terbaru' => Pemeliharaan::latest('tanggal')->take(5)->get(),
        ];

        $tindakan = [
            'peminjaman_menunggu' => Peminjaman::where('status', 'diajukan')->count(),
            'penghapusan_menunggu' => \App\Models\Penghapusan::where('status', 'diajukan')->count(),
            'mutasi_menunggu' => \App\Models\MutasiAset::whereIn('status', ['diajukan', 'disetujui'])->count(),
            'peminjaman_terlambat' => Peminjaman::terlambat()->count(),
            'peminjaman_aktif' => Peminjaman::where('status', 'dipinjam')->count(),
            'pengadaan_menunggu' => Pengadaan::where('status', 'diajukan')->count(),
            'pengadaan_diterima' => Pengadaan::whereIn('status', ['disetujui', 'sebagian'])->count(),
            'servis_terlambat' => Pemeliharaan::where('status', 'dijadwalkan')->whereDate('tanggal', '<', today())->count(),
        ];
        $jadwalServis = Pemeliharaan::where('status', 'dijadwalkan')->whereDate('tanggal', '<=', today()->addDays(14))
            ->orderBy('tanggal')->take(6)->get();
        $penggunaanHariIni = Peminjaman::with(['ruangan', 'detail.inventaris'])->whereIn('status', Peminjaman::STATUS_AKTIF)
            ->where('mulai', '<=', today()->endOfDay())->where('selesai', '>=', today()->startOfDay())->orderBy('mulai')->take(6)->get();

        return view('dashboard', compact('inventaris', 'bhp', 'pemeliharaan', 'tindakan', 'jadwalServis', 'penggunaanHariIni'));
    }
}
