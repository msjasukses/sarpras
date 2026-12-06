<?php

namespace Tests\Feature;

use App\Models\Inventaris;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KatalogAsetTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::where('email', 'admin@sarpras.test')->first());
    }

    public function test_katalog_statistik_filter_dan_panel(): void
    {
        $laptop = Inventaris::where('nama', 'Laptop ASUS VivoBook 14')->first();

        $this->get('/inventaris')->assertOk()
            ->assertSee('Total Aset Tercatat')->assertSee('Perlu Perhatian')->assertSee('Daftar Aset');

        $this->get("/inventaris?q=ASUS-2024&pilih={$laptop->id}")->assertOk()
            ->assertSee('AST-ELK-0001')->assertSee('8GB / 512GB SSD')->assertSee('Print Label');

        $this->get("/inventaris/{$laptop->id}/panel")->assertOk()->assertSee('QR Code Aset')->assertSee('Riwayat Perubahan');
        $this->get('/inventaris?kondisi=rusak_berat')->assertOk()->assertSee('Torso Manusia')->assertDontSee('Meja Siswa');
        $this->get('/laporan/inventaris?export=csv&q=VivoBook')->assertOk();
    }

    public function test_tambah_aset_kode_otomatis_spesifikasi_dan_foto(): void
    {
        Storage::fake('local');
        $elk = Kategori::where('kode', 'ELK')->first();
        $kodeBerikut = Inventaris::nextKode($elk);

        $this->post('/inventaris', [
            'nama' => 'Smart TV 55"', 'kategori_id' => $elk->id, 'jumlah' => 1, 'satuan' => 'unit', 'kondisi' => 'baik',
            'nomor_seri' => 'TV-55-001', 'garansi_sampai' => now()->addYear()->toDateString(),
            'spek' => [['nama' => 'Ukuran', 'nilai' => '55 inci'], ['nama' => '', 'nilai' => '']],
            'foto' => UploadedFile::fake()->image('tv.jpg', 400, 300),
        ])->assertRedirect();

        $tv = Inventaris::where('nama', 'Smart TV 55"')->first();
        $this->assertSame($kodeBerikut, $tv->kode);
        $this->assertStringStartsWith('AST-ELK-', $tv->kode);
        $this->assertSame([['nama' => 'Ukuran', 'nilai' => '55 inci']], $tv->spesifikasi_detail);
        $this->assertTrue($tv->garansi_aktif);
        Storage::disk('local')->assertExists($tv->foto);
        $this->get("/inventaris/{$tv->id}/foto")->assertOk();
        $this->get("/inventaris/{$tv->id}")->assertOk()->assertSee('55 inci')->assertSee('TV-55-001');
    }

    public function test_perubahan_data_tercatat_di_riwayat(): void
    {
        $inv = Inventaris::where('kode', 'INV-0007')->first();
        $this->put("/inventaris/{$inv->id}", $inv->only('kode', 'nama', 'kategori_id', 'ruangan_id', 'jumlah', 'satuan', 'kondisi', 'merk') + [
            'harga' => 2700000, 'nomor_seri' => 'PRN-01',
        ])->assertRedirect();

        $this->assertDatabaseHas('riwayat_inventaris', ['inventaris_id' => $inv->id, 'jenis' => 'koreksi']);
        $r = $inv->riwayat()->latest('id')->first();
        $this->assertStringContainsString('harga', $r->keterangan);
        $this->assertStringContainsString('no. seri', $r->keterangan);

        // Simpan tanpa perubahan tidak menambah riwayat
        $jumlah = $inv->riwayat()->count();
        $this->put("/inventaris/{$inv->id}", $inv->fresh()->only('kode', 'nama', 'kategori_id', 'ruangan_id', 'jumlah', 'satuan', 'kondisi', 'merk', 'harga', 'nomor_seri'));
        $this->assertSame($jumlah, $inv->riwayat()->count());

        $this->get('/inventaris/riwayat')->assertOk()->assertSee($inv->nama);
        $this->get('/inventaris/riwayat?jenis=koreksi&dari=' . now()->toDateString())->assertOk()->assertSee('Pembaruan Data');
    }

    public function test_scan_qr_dan_halaman_label(): void
    {
        $inv = Inventaris::where('kode', 'INV-0003')->first();
        $this->get('/inventaris/cari?kode=' . urlencode($inv->url_scan))->assertRedirect(route('inventaris.index', ['pilih' => $inv->id, 'q' => $inv->kode]));
        $this->get('/inventaris/cari?kode=EPS-2023-0087')->assertRedirect(route('inventaris.index', ['pilih' => $inv->id, 'q' => $inv->kode]));
        $this->get('/inventaris/cari?kode=TIDAK-ADA')->assertRedirect(route('inventaris.index'))->assertSessionHas('error');

        $this->get('/inventaris/qr')->assertOk()->assertSee('Cetak Label Terpilih');
        $this->get("/inventaris/label?ukuran=kecil&ids[]={$inv->id}")->assertOk()->assertSee('repeat(4, 1fr)', false);
    }

    public function test_kategori_dan_klasifikasi(): void
    {
        $this->get('/kategori')->assertOk()->assertSee('KIB B · Peralatan dan Mesin');
        $this->post('/kategori', ['nama' => 'Alat Musik', 'kode' => 'msk', 'golongan' => 'B', 'ikon' => 'bi-music-note-beamed', 'warna' => 'danger'])
            ->assertRedirect('/kategori');
        $k = Kategori::where('nama', 'Alat Musik')->first();
        $this->assertSame('MSK', $k->kode);
        $this->assertSame('AST-MSK-0001', Inventaris::nextKode($k));
        $this->post('/kategori', ['nama' => 'X', 'kode' => 'ELK'])->assertSessionHasErrors('kode');
        $this->get("/kategori/{$k->id}/edit")->assertOk();
    }
}
