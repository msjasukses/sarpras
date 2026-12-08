<?php

namespace Tests\Feature;

use App\Models\Gedung;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Ruang3dTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::where('email', 'admin@sarpras.test')->first());
    }

    public function test_tata_letak_ruangan_tersimpan(): void
    {
        $r = Ruangan::where('gedung', 'Gedung A')->first();
        $this->get("/ruangan/{$r->id}/3d")->assertOk()->assertSee('Tambah Barang');

        $this->putJson("/ruangan/{$r->id}/3d", ['panjang' => 9, 'lebar' => 8, 'benda' => [
            ['j' => 'meja_siswa', 'x' => 1.23456, 'z' => -2, 'r' => 0, 'i' => 5], ['j' => 'sofa', 'x' => 0, 'z' => 0, 'r' => 1.5],
        ]])->assertOk();
        $tata = $r->fresh()->tata_letak;
        $this->assertEquals(['j' => 'meja_siswa', 'x' => 1.235, 'z' => -2, 'r' => 0, 'i' => 5], $tata['benda'][0]);
        $this->assertArrayNotHasKey('i', $tata['benda'][1]);

        // Mengosongkan ruangan tetap boleh
        $this->putJson("/ruangan/{$r->id}/3d", ['panjang' => 9, 'lebar' => 8, 'benda' => []])->assertOk();
        $this->assertSame([], $r->fresh()->tata_letak['benda']);
    }

    public function test_pintu_dan_sekat_tersimpan(): void
    {
        $r = Ruangan::first();
        $this->get("/ruangan/{$r->id}/3d")->assertOk()->assertSee('Split panjang');

        $this->putJson("/ruangan/{$r->id}/3d", ['panjang' => 9, 'lebar' => 8, 'benda' => [['j' => 'layar_proyektor', 'x' => -4.45, 'z' => -2.5, 'r' => 1.5708]],
            'pintu' => [['s' => 3, 't' => 3.55], ['s' => 0, 't' => -1.23456]],
            'sekat' => [['s' => 0, 'v' => 1.5, 't' => -2], ['s' => 1, 'v' => 0, 't' => null]],
        ])->assertOk();
        $tata = $r->fresh()->tata_letak;
        $this->assertEquals([['s' => 3, 't' => 3.55], ['s' => 0, 't' => -1.235]], $tata['pintu']);
        $this->assertEquals([['s' => 0, 'v' => 1.5, 't' => -2], ['s' => 1, 'v' => 0]], $tata['sekat']);

        // Dinding keliling yang dihapus tersimpan urut
        $this->putJson("/ruangan/{$r->id}/3d", ['panjang' => 9, 'lebar' => 8, 'benda' => [], 'buka' => [3, 0]])->assertOk();
        $this->assertSame([0, 3], $r->fresh()->tata_letak['buka']);
        foreach ([[4], [1, 1], ['a'], 'x'] as $salah) {
            $this->putJson("/ruangan/{$r->id}/3d", ['panjang' => 9, 'lebar' => 8, 'benda' => [], 'buka' => $salah])->assertUnprocessable();
        }

        // Tanpa data pintu: tidak disimpan, tampilan memakai pintu bawaan
        $this->putJson("/ruangan/{$r->id}/3d", ['panjang' => 9, 'lebar' => 8, 'benda' => []])->assertOk();
        $this->assertArrayNotHasKey('pintu', $r->fresh()->tata_letak);

        foreach ([['pintu' => [['s' => 4, 't' => 0]]], ['pintu' => [['s' => 0]]], ['sekat' => [['s' => 2, 'v' => 0]]], ['sekat' => [['s' => 0, 'v' => 'a']]], ['sekat' => 'x']] as $salah) {
            $this->putJson("/ruangan/{$r->id}/3d", ['panjang' => 9, 'lebar' => 8, 'benda' => []] + $salah)->assertUnprocessable();
        }
    }

    public function test_tolak_tata_letak_tidak_valid(): void
    {
        $r = Ruangan::first();
        foreach (['x', ['j' => '<b>', 'x' => 0, 'z' => 0, 'r' => 0], ['j' => 'sofa', 'x' => 'a', 'z' => 0, 'r' => 0], ['j' => 'sofa', 'x' => 0, 'z' => 0]] as $b) {
            $this->putJson("/ruangan/{$r->id}/3d", ['panjang' => 9, 'lebar' => 8, 'benda' => [$b]])->assertUnprocessable();
        }
        $this->putJson("/ruangan/{$r->id}/3d", ['panjang' => 900, 'lebar' => 8, 'benda' => []])->assertUnprocessable();
        $this->putJson("/ruangan/{$r->id}/3d", ['panjang' => 9, 'lebar' => 8, 'benda' => 'teks'])->assertUnprocessable();
        $this->assertNull($r->fresh()->tata_letak);
    }

    public function test_gedung_dikelompokkan_per_lantai(): void
    {
        $lantai = $this->get('/gedung/3d?nama=gedung+b')->assertOk()->assertSee('Gedung B')->viewData('lantai');
        $this->assertSame(['Lantai 1', 'Lantai 2'], $lantai->pluck('nama')->all());
        $this->get('/gedung/3d?nama=Tidak+Ada')->assertNotFound();
        $this->get('/gedung/3d')->assertNotFound();
        $this->get('/ruangan')->assertOk()->assertSee('/3d');
    }

    public function test_gedung_3d_memakai_bentuk_dari_peta(): void
    {
        $denah = [[106.8, -6.2], [106.8002, -6.2], [106.8002, -6.2001], [106.8, -6.2001]];
        $isi = ['latitude' => -6.2, 'longitude' => 106.8, 'denah' => $denah];
        Gedung::create(['nama' => 'Aula', 'jumlah_lantai' => 3] + $isi);
        Gedung::create(['nama' => 'Gedung B', 'jumlah_lantai' => 1] + $isi);
        Gedung::create(['nama' => 'Jauh', 'latitude' => -6.3] + $isi);

        // Gedung tanpa ruangan tetap bisa dibuka, lengkap dengan gedung di sekitarnya
        $r = $this->get('/gedung/3d?nama=aula')->assertOk()->assertDontSee('masih perkiraan');
        $this->assertEquals($denah, $r->viewData('gedung')['denah']);
        $this->assertCount(3, $r->viewData('lantai'));
        $this->assertSame(['Gedung B'], $r->viewData('sekitar')->pluck('nama')->all());

        // Ruangan di lantai 2 menambah lantai; lantai yang tidak wajar masuk ke lantai 1
        Ruangan::where('gedung', 'Gedung B')->where('lantai', '1')->update(['lantai' => '2024']);
        $lantai = $this->get('/gedung/3d?nama=Gedung+B')->assertOk()->viewData('lantai');
        $this->assertSame([1, 1], $lantai->map(fn ($l) => count($l['ruangan']))->all());

        $this->get('/gedung/3d?nama=Gedung+A')->assertOk()->assertSee('masih perkiraan');
    }
}
