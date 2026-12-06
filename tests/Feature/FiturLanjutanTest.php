<?php

namespace Tests\Feature;

use App\Models\BarangHabisPakai;
use App\Models\Inventaris;
use App\Models\Pemeliharaan;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiturLanjutanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@sarpras.test')->first();
    }

    private function petugas(): User
    {
        return User::where('email', 'petugas@sarpras.test')->first();
    }

    public function test_halaman_baru_dapat_dibuka(): void
    {
        $this->actingAs($this->admin());
        $inv = Inventaris::first();
        $pjm = Peminjaman::first();
        $pgd = Pengadaan::first();

        foreach ([
            "/inventaris/{$inv->id}", "/inventaris/{$inv->id}/mutasi", "/inventaris/label?ids[]={$inv->id}", '/inventaris/label?kondisi=baik',
            '/peminjaman', '/peminjaman/jadwal', '/peminjaman/create?tipe=barang', '/peminjaman/create?tipe=ruang',
            "/peminjaman/{$pjm->id}", "/peminjaman/{$pjm->id}/bukti", '/peminjaman?status=terlambat',
            '/pengadaan', '/pengadaan/create', "/pengadaan/{$pgd->id}", "/pengadaan/{$pgd->id}/cetak", "/pengadaan/{$pgd->id}/edit",
            '/pemeliharaan/jadwal', '/',
            '/laporan', '/laporan/kir', '/laporan/kir?cetak=1', '/laporan/mutasi-aset', '/laporan/peminjaman?cetak=1',
            '/laporan/pengadaan', '/laporan/akreditasi', '/laporan/akreditasi?cetak=1&tahun=' . now()->year,
        ] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/laporan/kir', '/laporan/mutasi-aset', '/laporan/peminjaman', '/laporan/pengadaan'] as $url) {
            $this->get($url . '?export=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
    }

    public function test_qr_dan_halaman_scan_publik(): void
    {
        $inv = Inventaris::first();
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $inv->qr);
        $this->get("/aset/{$inv->kode}")->assertOk()->assertSee($inv->nama)->assertDontSee('Harga');
        $this->get('/aset/TIDAK-ADA')->assertNotFound();
    }

    public function test_mutasi_sebagian_unit_memecah_aset_dan_mencatat_riwayat(): void
    {
        $this->actingAs($this->admin());
        $kursi = Inventaris::where("kode", "INV-0002")->first();
        $awal = $kursi->jumlah;
        $tujuan = Ruangan::where('kode', 'R-02')->first();

        $this->post("/inventaris/{$kursi->id}/mutasi", [
            'tanggal' => now()->toDateString(), 'ruangan_id' => $tujuan->id, 'kondisi' => 'baik', 'jumlah' => 6, 'keterangan' => 'Tambahan kelas X-2',
        ])->assertRedirect();

        $this->assertSame($awal - 6, $kursi->fresh()->jumlah);
        $baru = Inventaris::where('keterangan', 'like', '%INV-0002%')->latest('id')->first();
        $this->assertSame(6, $baru->jumlah);
        $this->assertSame($tujuan->id, $baru->ruangan_id);
        $this->assertDatabaseHas('riwayat_inventaris', ['inventaris_id' => $kursi->id, 'jenis' => 'pecah']);
        $this->assertDatabaseHas('riwayat_inventaris', ['inventaris_id' => $baru->id, 'jenis' => 'pindah', 'ruangan_tujuan_id' => $tujuan->id]);

        // Perubahan kondisi lewat form ubah juga tercatat
        $this->put("/inventaris/{$kursi->id}", $kursi->fresh()->only('kode', 'nama', 'kategori_id', 'ruangan_id', 'jumlah', 'satuan') + ['kondisi' => 'rusak_ringan']);
        $this->assertDatabaseHas('riwayat_inventaris', ['inventaris_id' => $kursi->id, 'jenis' => 'kondisi', 'kondisi_tujuan' => 'rusak_ringan']);
    }

    public function test_alur_peminjaman_barang_lengkap(): void
    {
        $mikroskop = Inventaris::where('kode', 'INV-0005')->first(); // 10 unit
        $mulai = now()->addDays(3)->setTime(8, 0);
        $selesai = now()->addDays(3)->setTime(10, 0);
        $form = fn ($jumlah) => [
            'tipe' => 'barang', 'peminjam' => 'Budi', 'kategori_peminjam' => 'guru', 'keperluan' => 'Praktikum',
            'mulai' => $mulai->format('Y-m-d H:i'), 'selesai' => $selesai->format('Y-m-d H:i'),
            'barang' => [['inventaris_id' => $mikroskop->id, 'jumlah' => $jumlah]],
        ];

        $this->actingAs($this->petugas())->post('/peminjaman', $form(8))->assertRedirect();
        $p = Peminjaman::latest('id')->first();
        $this->assertSame('diajukan', $p->status);

        // Petugas tidak boleh menyetujui
        $this->post("/peminjaman/{$p->id}/setujui")->assertSessionHas('error');
        $this->assertSame('diajukan', $p->fresh()->status);

        $this->actingAs($this->admin())->post("/peminjaman/{$p->id}/setujui")->assertSessionHas('success');
        $this->assertSame('disetujui', $p->fresh()->status);

        // Sisa hanya 2 unit pada jam yang sama -> pengajuan 5 unit ditolak sistem
        $this->post('/peminjaman', $form(5))->assertSessionHas('error');
        $this->post('/peminjaman', $form(2))->assertRedirect();

        $this->post("/peminjaman/{$p->id}/serahkan");
        $this->assertSame('dipinjam', $p->fresh()->status);
        $this->get("/peminjaman/{$p->id}/kembali")->assertOk();

        $detail = $p->detail()->first();
        $this->post("/peminjaman/{$p->id}/kembali", [
            'tanggal' => now()->toDateString(), 'kondisi' => [$detail->id => 'rusak_ringan'], 'keterangan' => [$detail->id => 'Lensa retak'],
        ])->assertRedirect("/peminjaman/{$p->id}");

        $this->assertSame('dikembalikan', $p->fresh()->status);
        $this->assertDatabaseHas('pemeliharaan', ['inventaris_id' => $mikroskop->id, 'tipe' => 'perbaikan', 'status' => 'dilaporkan']);
    }

    public function test_peminjaman_ruang_bentrok_ditolak(): void
    {
        $this->actingAs($this->admin());
        $lab = Ruangan::where('kode', 'LAB-IPA')->first();
        $data = fn ($m, $s) => [
            'tipe' => 'ruang', 'ruangan_id' => $lab->id, 'peminjam' => 'Guru A', 'kategori_peminjam' => 'guru',
            'keperluan' => 'Praktikum', 'mulai' => now()->addDay()->setTime($m, 0)->format('Y-m-d H:i'), 'selesai' => now()->addDay()->setTime($s, 0)->format('Y-m-d H:i'),
        ];
        $this->post('/peminjaman', $data(8, 10));
        $p = Peminjaman::latest('id')->first();
        $this->post("/peminjaman/{$p->id}/setujui");

        $this->post('/peminjaman', $data(9, 11))->assertSessionHas('error');   // beririsan
        $this->post('/peminjaman', $data(10, 12))->assertSessionHas('success'); // tepat setelahnya boleh
    }

    public function test_pengadaan_disetujui_lalu_diterima_bertahap(): void
    {
        $this->actingAs($this->admin());
        $kertas = BarangHabisPakai::where('kode', 'BHP-001')->first(); // stok 25
        $this->post('/pengadaan', [
            'tanggal' => now()->toDateString(), 'pengaju' => 'Waka Sarpras', 'judul' => 'Laptop guru', 'sumber_dana' => 'BOS',
            'items' => [
                ['jenis' => 'inventaris', 'nama_barang' => 'Laptop', 'kategori_id' => 2, 'jumlah' => 4, 'satuan' => 'unit', 'harga_estimasi' => 7000000],
                ['jenis' => 'bhp', 'nama_barang' => $kertas->nama, 'barang_id' => $kertas->id, 'jumlah' => 10, 'satuan' => 'rim', 'harga_estimasi' => 55000],
                ['jenis' => 'bhp', 'nama_barang' => 'Lakban Bening', 'jumlah' => 6, 'satuan' => 'roll', 'harga_estimasi' => 12000],
            ],
        ])->assertRedirect();
        $p = Pengadaan::latest('id')->first();
        $this->assertCount(3, $p->detail);

        // Belum disetujui -> tidak bisa diterima
        $this->get("/pengadaan/{$p->id}/terima")->assertRedirect();
        $this->post("/pengadaan/{$p->id}/setujui")->assertSessionHas('success');

        $d = $p->detail()->orderBy('id')->get();
        $lab = Ruangan::where('kode', 'LAB-KOM')->first();
        $this->post("/pengadaan/{$p->id}/terima", [
            'tanggal' => now()->toDateString(), 'penerima' => 'Admin', 'ruangan_id' => $lab->id,
            'jumlah' => [$d[0]->id => 2, $d[1]->id => 10, $d[2]->id => 6],
            'harga' => [$d[0]->id => 6800000, $d[1]->id => 54000, $d[2]->id => 12000],
        ])->assertRedirectContains("/penerimaan/");

        $this->assertSame('sebagian', $p->fresh()->status);
        $laptop = Inventaris::where('nama', 'Laptop')->first();
        $this->assertSame(2, $laptop->jumlah);
        $this->assertSame($lab->id, $laptop->ruangan_id);
        $this->assertDatabaseHas('riwayat_inventaris', ['inventaris_id' => $laptop->id, 'jenis' => 'pengadaan']);
        $this->assertSame(35, $kertas->fresh()->stok);
        $this->assertSame(6, BarangHabisPakai::where('nama', 'Lakban Bening')->value('stok'));

        // Melebihi sisa ditolak
        $this->post("/pengadaan/{$p->id}/terima", ['tanggal' => now()->toDateString(), 'penerima' => 'Admin', 'jumlah' => [$d[0]->id => 5]])
            ->assertSessionHas('error');

        $this->post("/pengadaan/{$p->id}/terima", ['tanggal' => now()->toDateString(), 'penerima' => 'Admin', 'jumlah' => [$d[0]->id => 2]]);
        $this->assertSame('selesai', $p->fresh()->status);
        $this->get('/laporan/pengadaan')->assertOk()->assertSee($p->nomor);
    }

    public function test_servis_rutin_selesai_membuat_jadwal_berikutnya(): void
    {
        $this->actingAs($this->admin());
        $p = Pemeliharaan::where('objek', 'Laboratorium Komputer')->first(); // rutin, tiap 90 hari
        $this->put("/pemeliharaan/{$p->id}", $p->only('jenis', 'objek', 'ruangan_id', 'tipe', 'uraian', 'interval_hari') + [
            'tanggal' => $p->tanggal->toDateString(), 'tanggal_selesai' => now()->toDateString(), 'status' => 'selesai', 'biaya' => 600000,
        ])->assertRedirect();

        $p->refresh();
        $this->assertNotNull($p->lanjutan_id);
        $this->assertSame(now()->addDays(90)->toDateString(), $p->lanjutan->tanggal->toDateString());
        $this->assertSame('dijadwalkan', $p->lanjutan->status);

        // Simpan ulang tidak membuat jadwal ganda
        $jumlah = Pemeliharaan::count();
        $this->put("/pemeliharaan/{$p->id}", $p->only('jenis', 'objek', 'ruangan_id', 'tipe', 'uraian', 'interval_hari', 'status') + ['tanggal' => $p->tanggal->toDateString()]);
        $this->assertSame($jumlah, Pemeliharaan::count());
    }
}
