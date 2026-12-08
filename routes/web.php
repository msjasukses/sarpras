<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangHabisPakaiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventarisController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PemeliharaanController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengadaanController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\DokumentasiController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\StokOpnameController;
use Illuminate\Support\Facades\Route;

// Halaman publik saat label QR aset dipindai
Route::get('/aset/{kode}', [InventarisController::class, 'scan'])->name('aset.scan');
// Halaman publik verifikasi keaslian berita acara (dari QR pada dokumen)
Route::get('/ba/verifikasi/{kode}', [\App\Http\Controllers\BeritaAcaraController::class, 'verifikasi'])->name('ba.verifikasi');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1'); // maks. 5 percobaan/menit
});

Route::middleware(['auth', 'akun-aktif'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    // Profil sendiri (semua role)
    Route::get('profil', [\App\Http\Controllers\ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('profil', [\App\Http\Controllers\ProfilController::class, 'update'])->name('profil.update');
    Route::put('profil/password', [\App\Http\Controllers\ProfilController::class, 'password'])->name('profil.password');

    // Manajemen user (khusus admin)
    Route::middleware('hanya-admin')->group(function () {
        Route::post('users/{user}/aktif', [\App\Http\Controllers\UserController::class, 'toggleAktif'])->name('users.aktif');
        Route::put('users/{user}/password', [\App\Http\Controllers\UserController::class, 'resetPassword'])->name('users.password');
        Route::resource('users', \App\Http\Controllers\UserController::class);
    });

    // Master data
    Route::resource('kategori', KategoriController::class)->except('show')->parameters(['kategori' => 'kategori']);
    Route::controller(\App\Http\Controllers\Ruang3dController::class)->group(function () {
        Route::get('ruangan/{ruangan}/3d', 'ruangan')->name('ruangan.3d');
        Route::put('ruangan/{ruangan}/3d', 'simpan')->name('ruangan.3d.simpan');
        Route::get('gedung/3d', 'gedung')->name('gedung.3d');
    });
    Route::resource('ruangan', RuanganController::class)->except('show')->parameters(['ruangan' => 'ruangan']);
    Route::get('gedung/npsn/{npsn}', [\App\Http\Controllers\GedungController::class, 'npsn'])->middleware('throttle:30,1')->name('gedung.npsn');
    Route::put('gedung/{gedung}/warna', [\App\Http\Controllers\GedungController::class, 'warna'])->name('gedung.warna');
    Route::get('gedung/{gedung}/denah', [\App\Http\Controllers\GedungController::class, 'denahLantai'])->name('gedung.denah');
    Route::put('gedung/{gedung}/denah', [\App\Http\Controllers\GedungController::class, 'simpanDenahLantai'])->name('gedung.denah.simpan');
    Route::put('gedung/{gedung}/dinding', [\App\Http\Controllers\GedungController::class, 'simpanDinding'])->name('gedung.dinding');
    Route::post('gedung/massal',[\App\Http\Controllers\GedungController::class, 'massal'])->name('gedung.massal');
    Route::resource('gedung', \App\Http\Controllers\GedungController::class)->except('show')->parameters(['gedung' => 'gedung']);

    // 1. Inventaris barang + QR + mutasi aset
    Route::get('inventaris/label', [InventarisController::class, 'label'])->name('inventaris.label');
    Route::get('inventaris/qr', [InventarisController::class, 'qr'])->name('inventaris.qr');
    Route::get('inventaris/riwayat', [InventarisController::class, 'riwayat'])->name('inventaris.riwayat');
    Route::get('inventaris/cari', [InventarisController::class, 'cariKode'])->name('inventaris.cari');
    Route::get('inventaris/{inventaris}/panel', [InventarisController::class, 'panel'])->name('inventaris.panel');
    Route::get('inventaris/{inventaris}/foto', [InventarisController::class, 'foto'])->name('inventaris.foto')->withTrashed();
    Route::get('inventaris/{inventaris}/mutasi', [InventarisController::class, 'mutasiForm'])->name('inventaris.mutasi');
    Route::post('inventaris/{inventaris}/mutasi', [InventarisController::class, 'mutasiStore'])->name('inventaris.mutasi.store');
    Route::resource('inventaris', InventarisController::class)->parameters(['inventaris' => 'inventaris'])->withTrashed(['show']);

    // Sirkulasi peminjaman barang & ruang
    Route::get('peminjaman/jadwal', [PeminjamanController::class, 'jadwal'])->name('peminjaman.jadwal');
    Route::get('peminjaman/persetujuan', [PeminjamanController::class, 'persetujuan'])->name('peminjaman.persetujuan');
    Route::get('peminjaman/riwayat', [PeminjamanController::class, 'riwayat'])->name('peminjaman.riwayat');
    Route::get('peminjaman/riwayat-detail', [PeminjamanController::class, 'riwayatDetail'])->name('peminjaman.riwayat-detail');
    Route::get('peminjaman/booking', [PeminjamanController::class, 'booking'])->name('peminjaman.booking');
    Route::prefix('peminjaman/{peminjaman}')->name('peminjaman.')->controller(PeminjamanController::class)->group(function () {
        Route::post('setujui', 'setujui')->middleware('admin')->name('setujui');
        Route::post('tolak', 'tolak')->middleware('admin')->name('tolak');
        Route::post('serahkan', 'serahkan')->name('serahkan');
        Route::post('batalkan', 'batalkan')->name('batalkan');
        Route::get('kembali', 'kembalikanForm')->name('kembali');
        Route::post('kembali', 'kembalikan')->name('kembali.store');
        Route::get('bukti', 'bukti')->name('bukti');
    });
    Route::resource('peminjaman', PeminjamanController::class)->parameters(['peminjaman' => 'peminjaman']);

    // Pengadaan: pengajuan kebutuhan, persetujuan, penerimaan, supplier, dokumentasi
    Route::get('pengadaan/persetujuan', [PengadaanController::class, 'persetujuan'])->name('pengadaan.persetujuan');
    Route::prefix('pengadaan/{pengadaan}')->name('pengadaan.')->group(function () {
        Route::post('setujui', [PengadaanController::class, 'setujui'])->middleware('admin')->name('setujui');
        Route::post('tolak', [PengadaanController::class, 'tolak'])->middleware('admin')->name('tolak');
        Route::get('cetak', [PengadaanController::class, 'cetak'])->name('cetak');
        Route::get('terima', [PenerimaanController::class, 'create'])->name('terima');
        Route::post('terima', [PenerimaanController::class, 'store'])->name('terima.store');
    });
    Route::resource('pengadaan', PengadaanController::class)->parameters(['pengadaan' => 'pengadaan']);

    Route::get('penerimaan', [PenerimaanController::class, 'index'])->name('penerimaan.index');
    Route::get('penerimaan/{penerimaan}', [PenerimaanController::class, 'show'])->name('penerimaan.show');
    Route::get('penerimaan/{penerimaan}/bast', [PenerimaanController::class, 'bast'])->name('penerimaan.bast');

    Route::resource('supplier', SupplierController::class)->parameters(['supplier' => 'supplier']);

    Route::get('dokumentasi', [DokumentasiController::class, 'index'])->name('dokumentasi.index');
    Route::post('dokumentasi', [DokumentasiController::class, 'store'])->name('dokumentasi.store');
    Route::get('dokumentasi/{dokumentasi}/file', [DokumentasiController::class, 'file'])->name('dokumentasi.file');
    Route::delete('dokumentasi/{dokumentasi}', [DokumentasiController::class, 'destroy'])->name('dokumentasi.destroy');

    // 2. Barang habis pakai & stok opname
    Route::get('bhp/mutasi', [BarangHabisPakaiController::class, 'mutasiForm'])->name('bhp.mutasi');
    Route::post('bhp/mutasi', [BarangHabisPakaiController::class, 'mutasiStore'])->name('bhp.mutasi.store');
    Route::resource('bhp', BarangHabisPakaiController::class)->parameters(['bhp' => 'bhp']);
    Route::post('opname/{opname}/final', [StokOpnameController::class, 'finalize'])->name('opname.final');
    Route::resource('opname', StokOpnameController::class)->parameters(['opname' => 'opname']);

    // 3. Pemeliharaan gedung, alat pembelajaran, ruang lab
    Route::get('pemeliharaan/jadwal', [PemeliharaanController::class, 'jadwal'])->name('pemeliharaan.jadwal');
    Route::get('pemeliharaan/perbaikan', [PemeliharaanController::class, 'perbaikan'])->name('pemeliharaan.perbaikan');
    Route::get('pemeliharaan/riwayat', [PemeliharaanController::class, 'riwayat'])->name('pemeliharaan.riwayat');
    Route::post('pemeliharaan/{pemeliharaan}/tugaskan', [PemeliharaanController::class, 'tugaskan'])->name('pemeliharaan.tugaskan');
    Route::post('pemeliharaan/{pemeliharaan}/selesaikan', [PemeliharaanController::class, 'selesaikan'])->name('pemeliharaan.selesaikan');
    Route::resource('teknisi', \App\Http\Controllers\TeknisiController::class)->parameters(['teknisi' => 'teknisi']);

    // Penghapusan & mutasi aset
    Route::controller(\App\Http\Controllers\PenghapusanController::class)->group(function () {
        Route::get('penghapusan/persetujuan', 'persetujuan')->name('penghapusan.persetujuan');
        Route::get('penghapusan/rekap', 'rekap')->name('penghapusan.rekap');
        Route::post('penghapusan/{penghapusan}/setujui', 'setujui')->middleware('admin')->name('penghapusan.setujui');
        Route::post('penghapusan/{penghapusan}/tolak', 'tolak')->middleware('admin')->name('penghapusan.tolak');
    });
    Route::resource('penghapusan', \App\Http\Controllers\PenghapusanController::class)->only(['index', 'create', 'store', 'show', 'destroy'])->parameters(['penghapusan' => 'penghapusan']);
    Route::controller(\App\Http\Controllers\MutasiAsetController::class)->prefix('mutasi/{mutasi}')->name('mutasi.')->group(function () {
        Route::post('setujui', 'setujui')->middleware('admin')->name('setujui');
        Route::post('tolak', 'tolak')->middleware('admin')->name('tolak');
        Route::post('laksanakan', 'laksanakan')->name('laksanakan');
    });
    Route::resource('mutasi', \App\Http\Controllers\MutasiAsetController::class)->only(['index', 'create', 'store', 'show', 'destroy'])->parameters(['mutasi' => 'mutasi']);
    Route::get('berita-acara', [\App\Http\Controllers\BeritaAcaraController::class, 'index'])->name('berita-acara.index');
    Route::get('berita-acara/{beritaAcara}', [\App\Http\Controllers\BeritaAcaraController::class, 'show'])->name('berita-acara.show');
    Route::get('berita-acara/{beritaAcara}/cetak', [\App\Http\Controllers\BeritaAcaraController::class, 'cetak'])->name('berita-acara.cetak');
    Route::resource('pemeliharaan', PemeliharaanController::class)->parameters(['pemeliharaan' => 'pemeliharaan']);

    // 4. Laporan
    Route::prefix('laporan')->name('laporan.')->controller(LaporanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('inventaris', 'inventaris')->name('inventaris');
        Route::get('stok', 'stok')->name('stok');
        Route::get('opname/{opname}', 'opname')->name('opname');
        Route::get('pemeliharaan', 'pemeliharaan')->name('pemeliharaan');
        Route::get('kir', 'kir')->name('kir');
        Route::get('mutasi-aset', 'mutasiAset')->name('mutasi');
        Route::get('peminjaman', 'peminjaman')->name('peminjaman');
        Route::get('pengadaan', 'pengadaan')->name('pengadaan');
        Route::get('akreditasi', 'akreditasi')->name('akreditasi');
    });
});
