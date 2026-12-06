<?php

namespace Tests\Feature;

use App\Models\Inventaris;
use App\Models\Pemeliharaan;
use App\Models\Teknisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PemeliharaanModulTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::where('email', 'admin@sarpras.test')->first());
    }

    public function test_semua_tab_terbuka(): void
    {
        $this->get('/pemeliharaan')->assertOk()
            ->assertSee('Kerusakan Aktif')->assertSee('Sedang Diperbaiki')->assertSee('Teknisi Terdaftar')
            ->assertSee('Laporan Kerusakan Aset')->assertSee('Freon habis')->assertSee('Belum ditugaskan')
            ->assertSee('Teknisi Bertugas')->assertSee('Pak Hartono')
            ->assertDontSee('Hard disk bermasalah'); // sudah selesai -> bukan aktif
        $this->get('/pemeliharaan?status=selesai')->assertOk()->assertSee('Hard disk bermasalah');
        $this->get('/pemeliharaan/jadwal')->assertOk()->assertSee('Jadwal Mendatang')->assertSee('Servis AC semua kelas');
        $this->get('/pemeliharaan/jadwal?bulan=' . now()->addMonth()->format('Y-m'))->assertOk();
        $this->get('/pemeliharaan/perbaikan')->assertOk()->assertSee('Sedang Dikerjakan')->assertSee('Lampu mati');
        $this->get('/pemeliharaan/riwayat')->assertOk()->assertSee('Ganti SSD');
        $this->get('/teknisi')->assertOk()->assertSee('Pak Doni');
        $this->get('/teknisi/create')->assertOk();
        $this->get('/teknisi/' . Teknisi::first()->id)->assertOk()->assertSee('Tugas Aktif');
        $this->get('/pemeliharaan/create?tipe=perbaikan')->assertOk()->assertSee('Laporkan Kerusakan Aset');
        $this->get('/pemeliharaan/create?tipe=rutin')->assertOk()->assertSee('Jadwalkan Pemeliharaan Rutin');
        $this->get('/pemeliharaan?export=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get('/pemeliharaan/riwayat?export=csv')->assertOk();
    }

    public function test_lapor_tugaskan_selesaikan_memperbarui_kondisi_aset(): void
    {
        Storage::fake('local');
        $meja = Inventaris::where('kode', 'INV-0001')->first();

        $this->post('/pemeliharaan', [
            'tipe' => 'perbaikan', 'jenis' => 'alat_pembelajaran', 'inventaris_id' => $meja->id, 'objek' => $meja->nama,
            'uraian' => 'Kaki meja patah', 'tanggal' => today()->toDateString(), 'dilaporkan_oleh' => 'Ketua Kelas',
            'prioritas' => 'tinggi', 'status' => 'dilaporkan', 'kondisi_aset' => 'rusak_ringan',
            'foto' => [UploadedFile::fake()->image('meja.jpg')],
        ])->assertRedirect(route('pemeliharaan.index'));

        $p = Pemeliharaan::where('uraian', 'Kaki meja patah')->first();
        $this->assertSame('rusak_ringan', $meja->fresh()->kondisi);
        $this->assertSame(1, $p->dokumentasi()->count());
        $this->assertDatabaseHas('riwayat_inventaris', ['inventaris_id' => $meja->id, 'jenis' => 'kondisi', 'kondisi_tujuan' => 'rusak_ringan']);

        $tek = Teknisi::where('nama', 'Pak Bambang')->first();
        $this->post("/pemeliharaan/{$p->id}/tugaskan", [])->assertSessionHasErrors('teknisi_id');
        $this->post("/pemeliharaan/{$p->id}/tugaskan", ['teknisi_id' => $tek->id])->assertSessionHas('success');
        $p->refresh();
        $this->assertSame('proses', $p->status);
        $this->assertNotNull($p->mulai_dikerjakan);

        $this->post("/pemeliharaan/{$p->id}/selesaikan", ['tindakan' => 'Kaki meja dilas ulang', 'biaya' => 75000, 'kondisi_setelah' => 'baik'])
            ->assertSessionHas('success');
        $p->refresh();
        $this->assertSame('selesai', $p->status);
        $this->assertSame('baik', $meja->fresh()->kondisi);
        $this->assertDatabaseHas('riwayat_inventaris', ['inventaris_id' => $meja->id, 'jenis' => 'kondisi', 'kondisi_asal' => 'rusak_ringan', 'kondisi_tujuan' => 'baik']);
        $this->get('/pemeliharaan/riwayat?teknisi_id=' . $tek->id)->assertOk()->assertSee('Kaki meja dilas ulang');

        // Tidak bisa diselesaikan dua kali
        $this->post("/pemeliharaan/{$p->id}/selesaikan", ['tindakan' => 'x'])->assertStatus(422);
    }

    public function test_selesaikan_rutin_membuat_jadwal_berikutnya(): void
    {
        $p = Pemeliharaan::where('uraian', 'Servis AC semua kelas')->first();
        $this->post("/pemeliharaan/{$p->id}/selesaikan", ['tindakan' => 'Cuci filter 24 unit', 'tanggal_selesai' => today()->toDateString()]);
        $p->refresh();
        $this->assertNotNull($p->lanjutan_id);
        $this->assertSame(today()->addDays(90)->toDateString(), $p->lanjutan->tanggal->toDateString());
        $this->assertSame($p->teknisi_id, $p->lanjutan->teknisi_id);
    }

    public function test_manajemen_teknisi(): void
    {
        $this->post('/teknisi', ['nama' => 'CV Sejuk Abadi', 'jenis' => 'vendor', 'perusahaan' => 'CV Sejuk Abadi', 'keahlian' => 'Teknisi AC', 'aktif' => 1])->assertRedirect();
        $baru = Teknisi::where('nama', 'CV Sejuk Abadi')->first();
        $this->assertSame('vendor', $baru->jenis);
        $this->delete("/teknisi/{$baru->id}")->assertRedirect('/teknisi');
        $this->assertNull(Teknisi::find($baru->id));

        $doni = Teknisi::where('nama', 'Pak Doni')->first();
        $this->delete("/teknisi/{$doni->id}");
        $this->assertFalse($doni->fresh()->aktif); // punya riwayat -> hanya dinonaktifkan
    }
}
