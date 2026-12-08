<?php

namespace Tests\Feature;

use App\Models\Gedung;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GedungTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::where('email', 'admin@sarpras.test')->first());
    }

    private function isian(array $ubah = []): array
    {
        return [
            'nama' => 'Gedung A', 'latitude' => '-6.1753920', 'longitude' => '106.8271530', 'jumlah_lantai' => 2,
            'tinggi_lantai' => 3.5, 'warna' => '#2563eb', 'denah' => '[[106.827,-6.175],[106.828,-6.175],[106.828,-6.176]]', ...$ubah,
        ];
    }

    public function test_simpan_gedung_dan_tampil_bersama_ruangannya(): void
    {
        $this->get('/gedung')->assertOk()->assertSee('Belum Punya Lokasi')->assertSee('Gedung A');
        $this->get('/gedung/create?lat=-6.2&lng=106.8&nama=Gedung+A')->assertOk()->assertSee('value="-6.2"', false);

        $this->post('/gedung', $this->isian())->assertSessionHasNoErrors()->assertRedirect('/gedung');
        $gedung = Gedung::sole();
        $this->assertSame([106.828, -6.175], $gedung->denah[1]);

        $data = $this->get('/gedung')->assertOk()->viewData('gedung')->first();
        $this->assertCount(Ruangan::where('gedung', 'Gedung A')->count(), $data['ruangan']);
        $this->get("/gedung/{$gedung->id}/edit")->assertOk()->assertSee('Ubah Gedung');
    }

    public function test_warna_dinding_dan_atap_bisa_diatur_dan_dikembalikan(): void
    {
        $this->post('/gedung', $this->isian(['warna_dinding' => '#f3dc8f', 'warna_atap' => '#2f5d8a']))->assertSessionHasNoErrors();
        $gedung = Gedung::sole();
        $this->assertSame(['#f3dc8f', '#2f5d8a'], [$gedung->warna_dinding, $gedung->warna_atap]);
        $this->get('/gedung/3d?nama=Gedung+A')->assertOk()->assertSee('Warna gedung')->assertSee('#2f5d8a');

        // Dari halaman 3D: atap kembali ke genteng asli
        $this->putJson("/gedung/{$gedung->id}/warna", ['warna' => '#dc2626', 'warna_dinding' => '#cfe4c0', 'warna_atap' => null])->assertOk();
        $this->assertSame(['#dc2626', '#cfe4c0', null], [$gedung->fresh()->warna, $gedung->fresh()->warna_dinding, $gedung->fresh()->warna_atap]);
        $this->putJson("/gedung/{$gedung->id}/warna", ['warna' => 'merah'])->assertUnprocessable();

        // Dari formulir: kolom yang tidak dikirim (pilihan "asli") kembali ke bawaan
        $this->put("/gedung/{$gedung->id}", $this->isian())->assertSessionHasNoErrors();
        $this->assertNull($gedung->fresh()->warna_dinding);
    }

    public function test_ganti_nama_ikut_memperbarui_ruangan_dan_hapus_tidak_menghapus_ruangan(): void
    {
        $this->post('/gedung', $this->isian(['denah' => '']));
        $gedung = Gedung::sole();
        $jumlah = Ruangan::where('gedung', 'Gedung A')->count();
        $this->assertGreaterThan(0, $jumlah);

        $this->put("/gedung/{$gedung->id}", $this->isian(['nama' => 'Gedung Utama']))->assertSessionHasNoErrors();
        $this->assertSame($jumlah, Ruangan::where('gedung', 'Gedung Utama')->count());

        $this->delete("/gedung/{$gedung->id}")->assertRedirect('/gedung');
        $this->assertSame(0, Gedung::count());
        $this->assertSame($jumlah, Ruangan::where('gedung', 'Gedung Utama')->count());
    }

    public function test_cari_sekolah_dari_npsn(): void
    {
        $baris = fn ($l, $v) => "<div class=\"detail-label\">$l</div>\n <div class=\"detail-value\">$v</div>";
        Http::fake([
            '*/20100001' => Http::response($baris('Nama', 'SMAN 1 CONTOH') . $baris('Alamat', 'Jl. A &amp; B') . $baris('Lintang', '-6.2011') . $baris('Bujur', '106.8326')),
            '*/20100002' => Http::response($baris('Nama', 'SMAN 2') . $baris('Lintang', '.0000') . $baris('Bujur', '.0000')),
            '*/20100003' => Http::response('', 404),
            '*/20100004' => Http::response('', 500),
        ]);
        $this->getJson('/gedung/npsn/20100001')->assertOk()->assertExactJson(['nama' => 'SMAN 1 CONTOH', 'alamat' => 'Jl. A & B', 'lat' => -6.2011, 'lng' => 106.8326, 'npsn' => '20100001', 'rekap' => null, 'sumber_rekap' => null]);
        $this->getJson('/gedung/npsn/20100002')->assertNotFound()->assertSee('Koordinat SMAN 2');
        $this->getJson('/gedung/npsn/20100003')->assertNotFound()->assertSee('tidak ditemukan');
        $this->getJson('/gedung/npsn/20100004')->assertStatus(502);
        $this->getJson('/gedung/npsn/abc')->assertNotFound();
        Http::assertSentCount(4);
    }

    public function test_rekap_sarpras_dari_npsn_menjadi_ruangan_di_gedung(): void
    {
        $id = '801AEA95-2BF5-E011-A5D7-C507B6E4C9CF';
        $baris = fn ($l, $v) => "<div class=\"detail-label\">$l</div>\n <div class=\"detail-value\">$v</div>";
        Http::fake([
            '*/satpen/detail/20101564' => Http::response($baris('Nama', 'SMP NEGERI 142 JAKARTA') . $baris('Lintang', '-6.2166') . $baris('Bujur', '106.734')
                . "<a href=\"https://sekolah.data.kemendikdasmen.go.id/profil-sekolah/$id\">20101564</a>"),
            "*/sarana-prasarana/$id" => Http::response(['data' => [[
                'ruang_kelas_baik' => 14, 'ruang_kelas_rusak_ringan' => 2, 'ruang_perpustakaan_baik' => 1,
                'laboratorium_ipa_baik' => 1, 'laboratorium_komputer_baik' => 1, 'laboratorium_bahasa_baik' => 0,
            ]]]),
        ]);
        $hasil = $this->getJson('/gedung/npsn/20101564')->assertOk()->json();
        $this->assertSame("https://sekolah.data.kemendikdasmen.go.id/profil-sekolah/$id", $hasil['sumber_rekap']);
        $kelas = collect($hasil['rekap'])->firstWhere('nama', 'Ruang Kelas');
        $this->assertSame([16, 14, 2, false], [$kelas['jumlah'], $kelas['kondisi']['baik'], $kelas['kondisi']['rusak_ringan'], $kelas['perkiraan']]);
        $this->assertNull(collect($hasil['rekap'])->firstWhere('nama', 'Laboratorium Bahasa'));
        $this->assertTrue(collect($hasil['rekap'])->firstWhere('nama', 'Ruang Guru')['perkiraan']);

        // Simpan satu gedung baru (2 lantai) beserta semua ruangan dari rekap
        $denah = [[106.7340, -6.2166], [106.7346, -6.2166], [106.7346, -6.2170], [106.7340, -6.2170]];
        $this->postJson('/gedung/massal', [
            'bangunan' => [$this->isian(['nama' => 'SMP NEGERI 142 JAKARTA', 'denah' => $denah])],
            'npsn' => '20101564', 'ruang' => $hasil['rekap'],
        ])->assertOk();
        $ruang = Ruangan::where('gedung', 'SMP NEGERI 142 JAKARTA')->get();
        $this->assertCount(16 + 1 + 1 + 1 + 1 + 1 + 1 + 1 + 2 + 1, $ruang);
        $this->assertSame(['1', '2'], $ruang->pluck('lantai')->unique()->sort()->values()->all());
        $this->assertSame('1', $ruang->firstWhere('nama', 'Ruang Kepala Sekolah')->lantai);
        $this->assertSame(2, $ruang->filter(fn ($r) => str_contains($r->keterangan, 'Rusak ringan'))->count());
        $this->assertSame('R20101564-001', $ruang->sortBy('kode')->first()->kode);
        $this->get('/gedung/3d?nama=SMP+NEGERI+142+JAKARTA')->assertOk()->assertSee('Ruang Kelas 16');

        // Gedung yang sudah ada juga bisa diisi; kode ruangan tidak bentrok
        $ada = Gedung::create(['nama' => 'Gedung Lama', 'latitude' => -6.2, 'longitude' => 106.7, 'jumlah_lantai' => 1]);
        $this->postJson('/gedung/massal', ['bangunan' => [], 'gedung_ada' => [$ada->id], 'npsn' => '20101564',
            'ruang' => [['nama' => 'Ruang Kelas', 'jenis' => 'kelas', 'jumlah' => 3]]])->assertOk();
        $this->assertSame(3, Ruangan::where('gedung', 'Gedung Lama')->count());
        $this->postJson('/gedung/massal', ['bangunan' => []])->assertUnprocessable();
    }

    public function test_simpan_banyak_bangunan_sekaligus(): void
    {
        $b = fn ($nama) => $this->isian(['nama' => $nama, 'denah' => [[106.827, -6.175], [106.828, -6.175], [106.828, -6.176]]]);
        $this->postJson('/gedung/massal', ['bangunan' => [$b('Satu'), $b('satu')]])->assertUnprocessable()->assertSee('lebih dari sekali');
        $this->assertSame(0, Gedung::count());
        $this->postJson('/gedung/massal', ['bangunan' => [$b('Satu'), $b('Dua')]])->assertOk();
        $this->assertCount(3, Gedung::where('nama', 'Dua')->sole()->denah);
        $this->postJson('/gedung/massal', ['bangunan' => [$b('Dua')]])->assertUnprocessable()->assertSee('sudah ada');
    }

    public function test_tolak_koordinat_dan_denah_tidak_valid(): void
    {
        $this->post('/gedung', $this->isian(['latitude' => 95]))->assertSessionHasErrors('latitude');
        foreach (['bukan json', '[[1,2],[3,4]]', '[1,2,3]', '[[1,2],[3,4],[5]]', '{"a":[1,2],"b":[1,2],"c":[1,2]}'] as $denah) {
            $this->post('/gedung', $this->isian(['denah' => $denah]))->assertSessionHasErrors();
        }
        $this->assertSame(0, Gedung::count());
        // Formulir tetap terbuka setelah isian ditolak
        $this->from('/gedung/create')->followingRedirects()->post('/gedung', $this->isian(['denah' => 'bukan json']))->assertOk()->assertSee('Periksa kembali');
    }

    public function test_ubah_tembok_gedung_otomatis(): void
    {
        $g = Gedung::create(['nama' => 'Gedung B', 'latitude' => -6.2, 'longitude' => 106.8, 'denah' => [[106.8, -6.2], [106.8001, -6.2], [106.8001, -6.2001]]]);
        $ubah = ['0|-13.8,22.0' => ['h' => true], '1|2.5,-0.0' => ['o' => [['t' => 1.23456, 'j' => 'pintu'], ['t' => 4, 'j' => 'jendela']]]];
        $this->putJson("/gedung/{$g->id}/dinding", ['ubah' => $ubah])->assertOk();
        $g->refresh();
        $this->assertSame(['h' => true], $g->ubah_dinding['0|-13.8,22.0']);
        $this->assertEquals([['t' => 1.235, 'j' => 'pintu'], ['t' => 4, 'j' => 'jendela']], $g->ubah_dinding['1|2.5,-0.0']['o']);
        $this->get('/gedung/3d?nama=Gedung+B')->assertOk()->assertSee('Edit struktur 3D');

        foreach ([['ubah' => ['x' => ['h' => true]]], ['ubah' => ['0|1.0,1.0' => ['o' => [['t' => 1, 'j' => 'lubang']]]]], ['ubah' => [['h' => true]]], ['ubah' => ['0|1.0,1.0' => ['h' => 1]]]] as $salah) {
            $this->putJson("/gedung/{$g->id}/dinding", $salah)->assertUnprocessable();
        }

        $this->putJson("/gedung/{$g->id}/dinding", ['ubah' => []])->assertOk();
        $this->assertNull($g->refresh()->ubah_dinding);

        // Bentuk peta berubah: ubahan lama tidak berlaku lagi
        $g->forceFill(['ubah_dinding' => $ubah])->save();
        $this->put("/gedung/{$g->id}", $this->isian(['nama' => 'Gedung B', 'denah' => json_encode($g->denah)]))->assertSessionHasNoErrors();
        $this->assertNotNull($g->refresh()->ubah_dinding); // bentuk sama: ubahan tetap
        $this->put("/gedung/{$g->id}", $this->isian(['nama' => 'Gedung B']))->assertSessionHasNoErrors();
        $this->assertNull($g->refresh()->ubah_dinding);
    }

    public function test_denah_lantai_gambar_sendiri(): void
    {
        $g = Gedung::create(['nama' => 'Gedung A', 'latitude' => -6.2, 'longitude' => 106.8, 'jumlah_lantai' => 3]);
        $r = Ruangan::where('gedung', 'Gedung A')->first();
        $this->get("/gedung/{$g->id}/denah")->assertOk()->assertSee('Jenis ruang')->assertSee($r->nama);

        $lantai = [
            ['ruang' => [
                ['x' => 0, 'z' => 0, 'p' => 9, 'l' => 7, 'j' => 'ruang', 'n' => ' Kelas ', 'r' => $r->id],
                ['x' => 0, 'z' => 7, 'p' => 9, 'l' => 2.5, 'j' => 'selasar'],
                ['x' => 0, 'z' => 9.5, 'p' => 9, 'l' => 6, 'j' => 'taman', 'n' => ''],
            ], 'dinding' => [
                ['a' => [0, 0], 'b' => [9, 0], 'o' => [['t' => 2.4444, 'j' => 'jendela']]],
                ['a' => [0, 7], 'b' => [9, 7], 'o' => [['t' => 1.1, 'j' => 'pintu']]],
                ['a' => [0, 0], 'b' => [0, 7], 'o' => []],
            ]],
            ['ruang' => [], 'dinding' => []],
        ];
        $this->putJson("/gedung/{$g->id}/denah", ['lantai' => $lantai])->assertOk();
        $g->refresh();
        $this->assertSame(2, $g->jumlah_lantai);
        $this->assertEquals(['x' => 0, 'z' => 0, 'p' => 9, 'l' => 7, 'j' => 'ruang', 'n' => 'Kelas', 'r' => $r->id], $g->tata_denah['lantai'][0]['ruang'][0]);
        $this->assertArrayNotHasKey('n', $g->tata_denah['lantai'][0]['ruang'][2]);
        $this->assertEquals([['t' => 2.444, 'j' => 'jendela']], $g->tata_denah['lantai'][0]['dinding'][0]['o']);
        $this->assertArrayNotHasKey('sudut', $g->tata_denah);

        // Denah dari struktur otomatis menyimpan sudutnya terhadap peta; editor 2D yang tidak mengirim sudut tidak menghapusnya
        $this->putJson("/gedung/{$g->id}/denah", ['lantai' => $lantai, 'sudut' => -1.7480362568])->assertOk();
        $this->assertSame(-1.748036, $g->refresh()->tata_denah['sudut']);
        $this->putJson("/gedung/{$g->id}/denah", ['lantai' => $lantai])->assertOk();
        $this->assertSame(-1.748036, $g->refresh()->tata_denah['sudut']);
        $this->putJson("/gedung/{$g->id}/denah", ['lantai' => $lantai, 'sudut' => 'x'])->assertUnprocessable();
        $this->assertArrayNotHasKey('o', $g->tata_denah['lantai'][0]['dinding'][2]);

        // Halaman 3D membawa denah dan tautan ke editornya
        $this->get('/gedung/3d?nama=Gedung+A')->assertOk()->assertSee("/gedung/{$g->id}/denah");
        $this->assertSame(9, $this->get('/gedung/3d?nama=Gedung+A')->viewData('gedung')['tata_denah']['lantai'][0]['ruang'][0]['p']);

        foreach ([
            [['ruang' => [['x' => 0, 'z' => 0, 'p' => 9, 'l' => 7, 'j' => 'kolam']], 'dinding' => []]],
            [['ruang' => [['x' => 0, 'z' => 0, 'p' => 0, 'l' => 7, 'j' => 'ruang']], 'dinding' => []]],
            [['ruang' => [['x' => '0', 'z' => 0, 'p' => 9, 'l' => 7, 'j' => 'ruang']], 'dinding' => []]],
            [['ruang' => [], 'dinding' => [['a' => [0, 0], 'b' => [9]]]]],
            [['ruang' => [], 'dinding' => [['a' => [0, 0], 'b' => [9, 0], 'o' => [['t' => 1, 'j' => 'pagar']]]]]],
            [['ruang' => []]],
            'x',
        ] as $salah) {
            $this->putJson("/gedung/{$g->id}/denah", ['lantai' => $salah])->assertUnprocessable();
        }
        $this->assertSame(9, $g->fresh()->tata_denah['lantai'][0]['ruang'][0]['p']);

        // Denah kosong: kembali ke susunan otomatis
        $this->putJson("/gedung/{$g->id}/denah", ['lantai' => []])->assertOk();
        $this->assertNull($g->fresh()->tata_denah);
    }
}
