<?php

namespace Tests\Feature;

use App\Models\BarangHabisPakai;
use App\Models\Inventaris;
use App\Models\Pemeliharaan;
use App\Models\StokOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SarprasTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@sarpras.test')->first();
    }

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
    }

    public function test_login_berhasil(): void
    {
        $this->post('/login', ['email' => 'admin@sarpras.test', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_semua_halaman_dapat_dibuka(): void
    {
        $this->actingAs($this->admin());
        $inv = Inventaris::first();
        $bhp = BarangHabisPakai::first();
        $pml = Pemeliharaan::first();

        $urls = [
            '/', '/kategori', '/kategori/create', '/ruangan', '/ruangan/create',
            '/inventaris', '/inventaris/create', "/inventaris/{$inv->id}", "/inventaris/{$inv->id}/edit",
            '/bhp', '/bhp/create', "/bhp/{$bhp->id}", "/bhp/{$bhp->id}/edit", '/bhp/mutasi?jenis=masuk', '/bhp/mutasi?jenis=keluar',
            '/opname', '/opname/create',
            '/pemeliharaan', '/pemeliharaan/create?jenis=ruang_lab', "/pemeliharaan/create?inventaris_id={$inv->id}",
            "/pemeliharaan/{$pml->id}", "/pemeliharaan/{$pml->id}/edit",
            '/laporan', '/laporan/inventaris', '/laporan/inventaris?cetak=1&kondisi=baik',
            '/laporan/stok', '/laporan/stok?cetak=1', '/laporan/pemeliharaan?dari=2020-01-01&sampai=2030-12-31',
            '/laporan/pemeliharaan?cetak=1&jenis=gedung',
        ];
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/laporan/inventaris?export=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_crud_inventaris(): void
    {
        $this->actingAs($this->admin());
        $this->post('/inventaris', [
            'kode' => 'INV-9999', 'nama' => 'Papan Tulis', 'kategori_id' => 1, 'ruangan_id' => 1,
            'jumlah' => 2, 'satuan' => 'unit', 'kondisi' => 'baik', 'harga' => '',
        ])->assertRedirectContains('/inventaris?pilih=');
        $this->assertDatabaseHas('inventaris', ['kode' => 'INV-9999', 'harga' => 0]);
    }

    public function test_mutasi_stok_masuk_keluar_dan_tolak_stok_kurang(): void
    {
        $this->actingAs($this->admin());
        $b = BarangHabisPakai::where('kode', 'BHP-001')->first(); // stok 25

        $this->post('/bhp/mutasi', ['barang_id' => $b->id, 'jenis' => 'masuk', 'tanggal' => now()->toDateString(), 'jumlah' => 5]);
        $this->post('/bhp/mutasi', ['barang_id' => $b->id, 'jenis' => 'keluar', 'tanggal' => now()->toDateString(), 'jumlah' => 10]);
        $this->assertSame(20, $b->fresh()->stok);

        $this->post('/bhp/mutasi', ['barang_id' => $b->id, 'jenis' => 'keluar', 'tanggal' => now()->toDateString(), 'jumlah' => 999])
            ->assertSessionHas('error');
        $this->assertSame(20, $b->fresh()->stok);
    }

    public function test_stok_opname_draft_lalu_final_menyesuaikan_stok(): void
    {
        $this->actingAs($this->admin());
        $b1 = BarangHabisPakai::where('kode', 'BHP-001')->first(); // 25
        $b2 = BarangHabisPakai::where('kode', 'BHP-002')->first(); // 40

        $this->post('/opname', [
            'tanggal' => now()->toDateString(), 'petugas' => 'Budi', 'aksi' => 'draft',
            'fisik' => [$b1->id => 22, $b2->id => 40], 'ket' => [$b1->id => '3 rim rusak'],
        ])->assertRedirect();

        $opname = StokOpname::latest('id')->first();
        $this->assertSame('draft', $opname->status);
        $this->assertSame(25, $b1->fresh()->stok);

        $this->get("/opname/{$opname->id}")->assertOk();
        $this->get("/opname/{$opname->id}/edit")->assertOk();

        $this->post("/opname/{$opname->id}/final")->assertRedirect();
        $this->assertSame('final', $opname->fresh()->status);
        $this->assertSame(22, $b1->fresh()->stok);
        $this->assertDatabaseHas('mutasi_stok', ['barang_id' => $b1->id, 'jenis' => 'penyesuaian', 'jumlah' => -3, 'stok_opname_id' => $opname->id]);

        // Laporan stok mencerminkan penyesuaian
        $this->get('/laporan/stok')->assertOk()->assertSee($opname->nomor);
        $this->get("/laporan/opname/{$opname->id}?cetak=1")->assertOk()->assertSee('3 rim rusak');
        $this->get("/laporan/opname/{$opname->id}?export=csv")->assertOk();

        // Final tidak bisa diedit / dihapus
        $this->get("/opname/{$opname->id}/edit")->assertRedirect("/opname/{$opname->id}");
        $this->delete("/opname/{$opname->id}")->assertSessionHas('error');
    }

    public function test_pemeliharaan_simpan_dan_laporan(): void
    {
        $this->actingAs($this->admin());
        $this->post('/pemeliharaan', [
            'jenis' => 'ruang_lab', 'objek' => 'Lab IPA', 'ruangan_id' => 4, 'tanggal' => now()->toDateString(),
            'tipe' => 'perbaikan', 'uraian' => 'Wastafel bocor', 'status' => 'selesai', 'biaya' => 150000,
        ])->assertRedirect('/pemeliharaan');

        $p = Pemeliharaan::where('objek', 'Lab IPA')->first();
        $this->assertNotNull($p->tanggal_selesai);
        $this->assertStringStartsWith('PML-', $p->nomor);

        $this->get('/laporan/pemeliharaan?jenis=ruang_lab')->assertOk()->assertSee('Wastafel bocor');
        $this->get('/laporan/pemeliharaan?export=csv')->assertOk();
    }
}
