<?php

namespace Tests\Feature;

use App\Models\Inventaris;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeminjamanModulTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::where('email', 'admin@sarpras.test')->first());
    }

    public function test_tab_aktif_menampilkan_statistik_dan_keterlambatan(): void
    {
        $this->get('/peminjaman')->assertOk()
            ->assertSee('Sedang Dipinjam')->assertSee('Menunggu Persetujuan')->assertSee('Booking Ruangan Aktif')
            ->assertSee('Peminjaman Aktif')->assertSee('Jadwal Booking Hari Ini')
            ->assertSee('Bu Wati')->assertSee('Terlambat')
            ->assertDontSee('Dokumentasi upacara bendera'); // sudah dikembalikan -> bukan aktif

        $this->get('/peminjaman?status=terlambat')->assertOk()->assertSee('Pembelajaran kelas XI');
        $this->get('/peminjaman?status=diajukan')->assertRedirect(route('peminjaman.persetujuan'));
        $this->get('/peminjaman?q=Sigit')->assertOk()->assertSee('Pak Sigit')->assertDontSee('Pembelajaran kelas XI');
    }

    public function test_persetujuan_menampilkan_kendala_bentrok(): void
    {
        $lab = Ruangan::where('kode', 'LAB-IPA')->first();
        // Pengajuan yang bentrok dengan booking "Praktikum Kimia" (13.00-15.00, sudah disetujui)
        $this->post('/peminjaman', [
            'tipe' => 'ruang', 'ruangan_id' => $lab->id, 'peminjam' => 'Pak Andi', 'kategori_peminjam' => 'guru', 'keperluan' => 'Ujian praktik',
            'mulai' => today()->setTime(14, 0)->format('Y-m-d H:i'), 'selesai' => today()->setTime(16, 0)->format('Y-m-d H:i'),
        ])->assertSessionHas('error'); // ditolak sejak pengajuan

        $this->get('/peminjaman/persetujuan')->assertOk()->assertSee('Remedial Fisika')->assertSee('Tersedia');
        $p = Peminjaman::where('keperluan', 'Remedial Fisika')->first();
        $this->post("/peminjaman/{$p->id}/setujui")->assertSessionHas('success');
        $this->get('/peminjaman/persetujuan')->assertSee('Keputusan Terakhir')->assertSee('Bu Wati');
    }

    public function test_riwayat_dan_filter_ketepatan(): void
    {
        $this->get('/peminjaman/riwayat')->assertOk()->assertSee('Dokumentasi upacara bendera')->assertSee('Rapat koordinasi OSIS')
            ->assertDontSee('Pembelajaran kelas XI'); // masih dipinjam -> bukan riwayat
        $this->get('/peminjaman/riwayat?ketepatan=terlambat')->assertOk()->assertSee('Rapat koordinasi OSIS')->assertDontSee('Dokumentasi upacara bendera');
        $this->get('/peminjaman/riwayat?ketepatan=tepat')->assertOk()->assertSee('Dokumentasi upacara bendera');
    }

    public function test_detail_riwayat_per_aset_ruang_dan_peminjam(): void
    {
        $this->get('/peminjaman/riwayat-detail')->assertOk()->assertSee('Aset Paling Sering Dipinjam');

        $printer = Inventaris::where('kode', 'INV-0007')->first();
        $this->get("/peminjaman/riwayat-detail?inventaris_id={$printer->id}")->assertOk()
            ->assertSee('Printer')->assertSee('Total Peminjaman')->assertSee('Dika Ramadhan');

        $perpus = Ruangan::where('kode', 'PERPUS')->first();
        $this->get("/peminjaman/riwayat-detail?ruangan_id={$perpus->id}")->assertOk()->assertSee('Bu Lestari')->assertSee('terlambat');

        $this->get('/peminjaman/riwayat-detail?peminjam=' . urlencode('Bu Wati'))->assertOk()
            ->assertSee('Remedial Fisika')->assertSee('Pembelajaran kelas XI');
    }

    public function test_booking_ruangan_dan_prefill_form(): void
    {
        $this->get('/peminjaman/booking')->assertOk()->assertSee('Ketersediaan Ruangan')->assertSee('Laboratorium Komputer')->assertSee('Bu Sari');
        $this->get('/peminjaman/booking?tanggal=' . now()->addWeek()->toDateString() . '&jenis=lab')->assertOk()->assertDontSee('Kelas X-1');

        $lab = Ruangan::where('kode', 'LAB-KOM')->first();
        $tgl = now()->addDays(2)->toDateString();
        $this->get("/peminjaman/create?tipe=ruang&ruangan_id={$lab->id}&tanggal={$tgl}&jam=10")->assertOk()
            ->assertSee($tgl . 'T10:00', false)->assertSee($tgl . 'T12:00', false);
    }

    public function test_detail_peminjaman_menampilkan_linimasa(): void
    {
        $p = Peminjaman::where('keperluan', 'Rapat koordinasi OSIS')->first();
        $this->get("/peminjaman/{$p->id}")->assertOk()
            ->assertSee('Riwayat Status')->assertSee('Disetujui')->assertSee('Dikembalikan')->assertSee('terlambat');
    }
}
