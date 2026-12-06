<?php

namespace Tests\Feature;

use App\Models\BeritaAcara;
use App\Models\Inventaris;
use App\Models\MutasiAset;
use App\Models\Penghapusan;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenghapusanMutasiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->first();
    }

    public function test_semua_halaman_terbuka(): void
    {
        $this->actingAs($this->user('admin@sarpras.test'));
        $hps = Penghapusan::first();
        $mts = MutasiAset::first();
        $ba = BeritaAcara::first();

        $this->get('/penghapusan')->assertOk()->assertSee('Pengajuan Penghapusan Aset')->assertSee('Review Kepsek')
            ->assertSee('Torso Manusia')->assertSee('BA Digital Diterbitkan')->assertSee('Berita Acara Terbaru');
        $this->get('/penghapusan/persetujuan')->assertOk()->assertSee('Riwayat Perbaikan');
        $this->get('/penghapusan/create?inventaris_id=' . Inventaris::first()->id)->assertOk();
        $this->get("/penghapusan/{$hps->id}")->assertOk();
        $this->get('/mutasi')->assertOk()->assertSee('Mutasi &amp; Perpindahan Aset', false)->assertSee('SD Negeri 3');
        $this->get('/mutasi/create')->assertOk();
        $this->get("/mutasi/{$mts->id}")->assertOk();
        $this->get('/berita-acara')->assertOk()->assertSee($ba->nomor);
        $this->get("/berita-acara/{$ba->id}")->assertOk()->assertSee('Ditandatangani digital');
        $this->get("/berita-acara/{$ba->id}/cetak")->assertOk();
        $this->get('/penghapusan/rekap')->assertOk()->assertSee('Daftar Aset yang Dihapuskan')->assertSee('Mesin Ketik Manual');
        $this->get('/penghapusan/rekap?cetak=1')->assertOk();
        $this->get('/penghapusan/rekap?export=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_verifikasi_ba_publik(): void
    {
        $ba = BeritaAcara::first();
        $this->get('/ba/verifikasi/' . $ba->kode_verifikasi)->assertOk()->assertSee('Dokumen Asli')->assertSee($ba->nomor);
        $this->get('/ba/verifikasi/palsu123')->assertOk()->assertSee('Tidak Terdaftar');
    }

    public function test_penghapusan_sebagian_unit_disetujui_kepsek(): void
    {
        $pc = Inventaris::where('kode', 'INV-0004')->first(); // 30 unit, 2 sudah diajukan di seeder
        $this->actingAs($this->user('petugas@sarpras.test'));

        // Melebihi sisa (30 - 2 diajukan) ditolak
        $this->post('/penghapusan', ['inventaris_id' => $pc->id, 'jumlah' => 29, 'tanggal' => today()->toDateString(), 'pengaju' => 'X',
            'alasan' => 'rusak_berat', 'metode' => 'dimusnahkan'])->assertSessionHas('error');

        $this->post('/penghapusan', ['inventaris_id' => $pc->id, 'jumlah' => 3, 'tanggal' => today()->toDateString(), 'pengaju' => 'Admin Lab',
            'alasan' => 'rusak_berat', 'metode' => 'dilelang', 'keterangan' => 'Monitor & CPU mati total'])->assertRedirect();
        $p = Penghapusan::latest('id')->first();
        $this->assertSame('diajukan', $p->status);
        $this->assertEquals(round($pc->nilai_buku_satuan * 3, 2), (float) $p->nilai_buku); // PC 2021, umur 5 th -> nilai buku habis

        // Petugas tidak boleh menyetujui
        $this->post("/penghapusan/{$p->id}/setujui")->assertSessionHas('error');
        $this->assertSame('diajukan', $p->fresh()->status);

        $this->actingAs($this->user('kepsek@sarpras.test'));
        $this->post("/penghapusan/{$p->id}/setujui", ['catatan' => 'Lelang sesuai aturan'])->assertRedirect();
        $p->refresh();
        $this->assertSame('disetujui', $p->status);
        $this->assertSame(27, $pc->fresh()->jumlah);

        $arsip = Inventaris::onlyTrashed()->find($p->aset_dihapus_id);
        $this->assertNotNull($arsip);
        $this->assertSame(3, $arsip->jumlah);
        $this->assertDatabaseHas('riwayat_inventaris', ['inventaris_id' => $arsip->id, 'jenis' => 'penghapusan']);

        $ba = $p->beritaAcara;
        $this->assertSame('penghapusan', $ba->jenis);
        $this->assertSame('Kepala Sekolah', $ba->penandatangan->name);
        $this->assertSame(3, $ba->data['jumlah']);

        // Aset arsip hilang dari katalog tetapi detailnya masih bisa dibuka
        $this->get('/inventaris?q=' . $arsip->kode)->assertOk()->assertDontSee($arsip->kode . '</span>', false);
        $this->get("/inventaris/{$arsip->id}")->assertOk()->assertSee('dikeluarkan dari inventaris');

        // Tolak wajib alasan
        $torso = Penghapusan::whereHas('inventaris', fn ($q) => $q->where('kode', 'INV-0006'))->first();
        $this->post("/penghapusan/{$torso->id}/tolak", [])->assertSessionHasErrors('catatan');
    }

    public function test_mutasi_antar_ruang_dan_keluar_unit(): void
    {
        $this->actingAs($this->user('admin@sarpras.test'));
        $proyektor = Inventaris::where('kode', 'INV-0003')->first();
        $lab = Ruangan::where('kode', 'LAB-IPA')->first();

        $this->post('/mutasi', ['inventaris_id' => $proyektor->id, 'jumlah' => 1, 'jenis' => 'antar_ruang', 'ruangan_tujuan_id' => $proyektor->ruangan_id,
            'tanggal' => today()->toDateString(), 'pengaju' => 'X', 'alasan' => 'Y'])->assertSessionHas('error'); // tujuan = asal

        $this->post('/mutasi', ['inventaris_id' => $proyektor->id, 'jumlah' => 1, 'jenis' => 'antar_ruang', 'ruangan_tujuan_id' => $lab->id,
            'tanggal' => today()->toDateString(), 'pengaju' => 'Kepala Lab', 'alasan' => 'Dipakai praktikum'])->assertRedirect();
        $m = MutasiAset::latest('id')->first();

        $this->post("/mutasi/{$m->id}/laksanakan", ['penerima' => 'Z'])->assertStatus(422); // belum disetujui
        $this->post("/mutasi/{$m->id}/setujui")->assertSessionHas('success');
        $this->post("/mutasi/{$m->id}/laksanakan", ['penerima' => 'Kepala Lab IPA'])->assertRedirect();

        $this->assertSame('selesai', $m->fresh()->status);
        $this->assertSame($lab->id, $proyektor->fresh()->ruangan_id);
        $this->assertDatabaseHas('riwayat_inventaris', ['inventaris_id' => $proyektor->id, 'jenis' => 'mutasi', 'ruangan_tujuan_id' => $lab->id]);
        $this->assertSame('mutasi', $m->fresh()->beritaAcara->jenis);

        // Mutasi keluar unit yang sudah disetujui (seeder): 3 kursi diarsipkan
        $keluar = MutasiAset::where('jenis', 'antar_unit')->first();
        $sebelum = $keluar->inventaris->jumlah;
        $this->post("/mutasi/{$keluar->id}/laksanakan", ['penerima' => 'Kepala SDN 3'])->assertRedirect();
        $this->assertSame($sebelum - 3, $keluar->inventaris()->first()->jumlah);
        $this->assertTrue(Inventaris::withTrashed()->find($keluar->fresh()->aset_hasil_id)->trashed());
    }

    public function test_hapus_dari_katalog_permanen_untuk_koreksi(): void
    {
        $this->actingAs($this->user('admin@sarpras.test'));
        $inv = Inventaris::where('kode', 'INV-0007')->first();
        $this->delete("/inventaris/{$inv->id}")->assertRedirect('/inventaris');
        $this->assertNull(Inventaris::withTrashed()->find($inv->id));
    }
}
