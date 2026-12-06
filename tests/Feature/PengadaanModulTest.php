<?php

namespace Tests\Feature;

use App\Models\Dokumentasi;
use App\Models\Inventaris;
use App\Models\Penerimaan;
use App\Models\Pengadaan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengadaanModulTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@sarpras.test')->first();
    }

    public function test_semua_tab_dan_halaman_terbuka(): void
    {
        $this->actingAs($this->admin());
        $pn = Penerimaan::first();
        $s = Supplier::first();

        $this->get('/pengadaan')->assertOk()->assertSee('Daftar Pengajuan Kebutuhan')->assertSee('Penerimaan Terbaru')->assertSee('Supplier Aktif')
            ->assertSee('AC Split Daikin 1 PK')->assertSee('Menunggu');
        $this->get('/pengadaan?status=ditolak')->assertOk()->assertSee('Papan Tulis Whiteboard')->assertDontSee('AC Split Daikin');
        $this->get('/pengadaan/persetujuan')->assertOk()->assertSee('Prioritas Mendesak');
        $this->get('/penerimaan')->assertOk()->assertSee('Laptop Lenovo IdeaPad')->assertSee($pn->nomor);
        $this->get("/penerimaan/{$pn->id}")->assertOk()->assertSee('MJ/INV/0815');
        $this->get("/penerimaan/{$pn->id}/bast")->assertOk()->assertSee('Berita Acara Serah Terima');
        $this->get('/supplier')->assertOk()->assertSee('CV Maju Jaya Furniture');
        $this->get("/supplier/{$s->id}")->assertOk();
        $this->get('/supplier/create')->assertOk();
        $this->get('/dokumentasi')->assertOk();
        $this->get('/pengadaan/create')->assertOk()->assertSee('Rencana Supplier');
        $this->get('/pengadaan?export=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_pengajuan_lampiran_persetujuan_dan_penerimaan_dengan_foto(): void
    {
        Storage::fake('local');
        $petugas = User::where('email', 'petugas@sarpras.test')->first();
        $tekno = Supplier::where('nama', 'PT Sumber Tekno')->first();

        $this->actingAs($petugas)->post('/pengadaan', [
            'tanggal' => now()->toDateString(), 'pengaju' => 'Bu Rina', 'judul' => 'Proyektor kelas', 'prioritas' => 'tinggi',
            'supplier_id' => $tekno->id, 'dibutuhkan_tanggal' => now()->addWeek()->toDateString(),
            'lampiran' => [UploadedFile::fake()->create('penawaran.pdf', 200, 'application/pdf')],
            'items' => [['jenis' => 'inventaris', 'nama_barang' => 'Proyektor BenQ', 'kategori_id' => 2, 'jumlah' => 2, 'satuan' => 'unit', 'harga_estimasi' => 6000000]],
        ])->assertRedirect();
        $p = Pengadaan::where('judul', 'Proyektor kelas')->first();
        $this->assertSame('tinggi', $p->prioritas);
        $this->assertSame(1, $p->dokumentasi()->where('jenis', 'penawaran')->count());

        // Petugas tidak boleh menyetujui
        $this->post("/pengadaan/{$p->id}/setujui")->assertSessionHas('error');
        $this->actingAs($this->admin())->post("/pengadaan/{$p->id}/tolak", [])->assertSessionHasErrors('catatan');
        $this->post("/pengadaan/{$p->id}/setujui", ['catatan' => 'OK, gunakan dana BOS'])->assertSessionHas('success');
        $this->assertSame('disetujui', $p->fresh()->status);

        $d = $p->detail()->first();
        $resp = $this->post("/pengadaan/{$p->id}/terima", [
            'tanggal' => now()->toDateString(), 'penerima' => 'Admin', 'supplier_id' => $tekno->id, 'no_faktur' => 'ST-01',
            'penilaian' => 4, 'jumlah' => [$d->id => 2], 'harga' => [$d->id => 5900000], 'jadikan_foto_aset' => 1,
            'foto' => [UploadedFile::fake()->image('proyektor.jpg', 640, 480)],
            'dokumen' => [UploadedFile::fake()->create('faktur.pdf', 100, 'application/pdf')],
        ]);
        $pn = Penerimaan::latest('id')->first();
        $resp->assertRedirect(route('penerimaan.show', $pn));

        $this->assertSame('selesai', $p->fresh()->status);
        $this->assertSame($tekno->id, $pn->supplier_id);
        $this->assertSame(2, $pn->dokumentasi()->count());
        $aset = Inventaris::where('nama', 'Proyektor BenQ')->first();
        $this->assertNotNull($aset->foto);
        Storage::disk('local')->assertExists($aset->foto);
        $this->assertSame($aset->id, $pn->dokumentasi()->where('jenis', 'foto_barang')->value('inventaris_id'));
        $this->assertEquals(4.0, Supplier::denganStatistik()->find($tekno->id)->rating);
    }

    public function test_manajemen_supplier(): void
    {
        $this->actingAs($this->admin());
        $this->post('/supplier', ['nama' => 'TB Bangun Sejahtera', 'bidang' => 'Bahan Bangunan', 'email' => 'bukan-email'])->assertSessionHasErrors('email');
        $this->post('/supplier', ['nama' => 'TB Bangun Sejahtera', 'bidang' => 'Bahan Bangunan', 'aktif' => 1])->assertRedirect();
        $baru = Supplier::where('nama', 'TB Bangun Sejahtera')->first();
        $this->assertTrue($baru->aktif);

        // Tanpa transaksi: benar-benar dihapus
        $this->delete("/supplier/{$baru->id}")->assertRedirect('/supplier');
        $this->assertNull(Supplier::find($baru->id));

        // Punya transaksi: hanya dinonaktifkan
        $mj = Supplier::where('nama', 'CV Maju Jaya Furniture')->first();
        $this->delete("/supplier/{$mj->id}");
        $this->assertFalse($mj->fresh()->aktif);
    }

    public function test_unggah_lihat_dan_hapus_dokumentasi(): void
    {
        Storage::fake('local');
        $this->actingAs($this->admin());
        $inv = Inventaris::first();

        $this->post('/dokumentasi', [
            'berkas' => [UploadedFile::fake()->image('kondisi.jpg'), UploadedFile::fake()->image('kondisi2.png')],
            'jenis' => 'kondisi', 'inventaris_id' => $inv->id, 'judul' => 'Kondisi meja',
        ])->assertSessionHas('success');
        $this->post('/dokumentasi', ['berkas' => [UploadedFile::fake()->create('virus.exe', 10)], 'jenis' => 'lainnya'])->assertSessionHasErrors('berkas.0');

        $dok = Dokumentasi::where('inventaris_id', $inv->id)->first();
        $this->get("/dokumentasi/{$dok->id}/file")->assertOk();
        $this->get('/dokumentasi?jenis=kondisi')->assertOk()->assertSee('Foto Kondisi');
        $this->get("/inventaris/{$inv->id}")->assertOk()->assertSee('Foto &amp; Dokumentasi Aset', false);

        $file = $dok->file;
        $this->delete("/dokumentasi/{$dok->id}")->assertSessionHas('success');
        Storage::disk('local')->assertMissing($file);
    }
}
