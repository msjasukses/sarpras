<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useBootstrapFive();
        \Carbon\Carbon::setLocale('id');

        // Panel samping modul pengadaan: penerimaan terbaru & supplier aktif
        \Illuminate\Support\Facades\View::composer('pengadaan._sidebar', function ($view) {
            $view->with([
                'penerimaanTerbaru' => \App\Models\Penerimaan::with(['pengadaan', 'supplier', 'detail.pengadaanDetail', 'dokumentasi'])
                    ->latest('tanggal')->latest('id')->take(3)->get(),
                'menungguDiterima' => \App\Models\Pengadaan::with(['detail', 'supplier'])->whereIn('status', ['disetujui', 'sebagian'])
                    ->orderBy('dibutuhkan_tanggal')->take(2)->get(),
                'supplierAktif' => \App\Models\Supplier::denganStatistik()->where('aktif', true)
                    ->orderByDesc('penerimaan_count')->orderBy('nama')->take(4)->get(),
            ]);
        });

        // Lencana jumlah pengajuan yang menunggu persetujuan di menu
        \Illuminate\Support\Facades\View::composer('layouts.app', function ($view) {
            $view->with([
                'jumlahMenungguPengadaan' => auth()->check() ? \App\Models\Pengadaan::where('status', 'diajukan')->count() : 0,
                'jumlahMenungguPeminjaman' => auth()->check() ? \App\Models\Peminjaman::where('status', 'diajukan')->count() : 0,
                'jumlahMenungguPenghapusan' => auth()->check() ? \App\Models\Penghapusan::where('status', 'diajukan')->count() : 0,
                'jumlahKerusakanBaru' => auth()->check() ? \App\Models\Pemeliharaan::where('tipe', 'perbaikan')->where('status', 'dilaporkan')->count() : 0,
            ]);
        });

        // Modul peminjaman: kartu statistik & tab
        \Illuminate\Support\Facades\View::composer(['peminjaman._statistik', 'peminjaman._tabs'], function ($view) {
            $P = \App\Models\Peminjaman::class;
            $view->with('statPinjam', [
                'dipinjam' => $P::where('status', 'dipinjam')->count(),
                'terlambat' => $P::terlambat()->count(),
                'aktif' => $P::whereIn('status', $P::STATUS_AKTIF)->count(),
                'menunggu' => $P::where('status', 'diajukan')->count(),
                'tahun_ini' => $P::whereYear('mulai', now()->year)->count(),
                'booking_minggu' => $P::where('tipe', 'ruang')->whereIn('status', ['disetujui', 'dipinjam'])
                    ->whereBetween('mulai', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            ]);
        });

        // Modul pemeliharaan: statistik, tab, dan panel samping
        \Illuminate\Support\Facades\View::composer(['pemeliharaan._statistik', 'pemeliharaan._tabs'], function ($view) {
            $P = \App\Models\Pemeliharaan::class;
            $view->with('statPml', [
                'kerusakan' => $P::kerusakanAktif()->count(),
                'baru' => $P::where('tipe', 'perbaikan')->where('status', 'dilaporkan')->count(),
                'proses' => $P::where('status', 'proses')->count(),
                'rutin_bulan' => $P::where('tipe', 'rutin')->whereBetween('tanggal', [now()->startOfMonth(), now()->endOfMonth()])->count(),
                'rutin_terlambat' => $P::where('tipe', 'rutin')->where('status', 'dijadwalkan')->whereDate('tanggal', '<', today())->count(),
                'teknisi' => \App\Models\Teknisi::where('aktif', true)->count(),
                'teknisi_bertugas' => \App\Models\Teknisi::where('aktif', true)->whereHas('pemeliharaan', fn ($q) => $q->where('status', 'proses'))->count(),
            ]);
        });
        \Illuminate\Support\Facades\View::composer('pemeliharaan._sidebar', function ($view) {
            $view->with([
                'teknisiBertugas' => \App\Models\Teknisi::where('aktif', true)->denganBeban()
                    ->orderByDesc('tugas_proses')->orderByDesc('tugas_aktif')->orderBy('nama')->take(4)->get(),
                'rutinBerikut' => \App\Models\Pemeliharaan::with('teknisi')->where('tipe', 'rutin')->whereIn('status', ['dijadwalkan', 'proses'])
                    ->orderBy('tanggal')->take(3)->get(),
            ]);
        });

        // Modul penghapusan & mutasi: statistik, tab, dan panel samping
        \Illuminate\Support\Facades\View::composer(['penghapusan._statistik', 'penghapusan._tabs', 'penghapusan._sidebar'], function ($view) {
            $H = \App\Models\Penghapusan::class;
            $M = \App\Models\MutasiAset::class;
            $view->with('statHps', [
                'menunggu' => $H::where('status', 'diajukan')->count(),
                'mutasi_proses' => $M::whereIn('status', ['diajukan', 'disetujui'])->count(),
                'ba_tahun' => \App\Models\BeritaAcara::whereYear('tanggal', now()->year)->count(),
                'dihapus_unit' => (int) $H::where('status', 'disetujui')->whereYear('disetujui_pada', now()->year)->sum('jumlah'),
                'dihapus_nilai' => (float) $H::where('status', 'disetujui')->whereYear('disetujui_pada', now()->year)->sum('nilai_buku'),
                'mutasi_selesai' => $M::where('status', 'selesai')->whereYear('tanggal_pelaksanaan', now()->year)->count(),
                'penghapusan_total' => $H::count(),
                'mutasi_total' => $M::count(),
            ]);
        });
        \Illuminate\Support\Facades\View::composer('penghapusan._sidebar', function ($view) {
            $view->with('baTerbaru', \App\Models\BeritaAcara::with('penandatangan')->latest('id')->first());
        });

        // Modul peminjaman: jadwal booking ruangan hari ini
        \Illuminate\Support\Facades\View::composer('peminjaman._sidebar', function ($view) {
            $view->with('bookingHariIni', \App\Models\Peminjaman::with('ruangan')->where('tipe', 'ruang')
                ->whereIn('status', ['diajukan', 'disetujui', 'dipinjam'])
                ->where('mulai', '<', today()->endOfDay())->where('selesai', '>', today())
                ->orderBy('mulai')->take(6)->get());
        });
    }
}
