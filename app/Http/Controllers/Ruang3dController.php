<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Models\Ruangan;
use Illuminate\Http\Request;

/** Tampilan 3D isi ruangan (bisa ditata) dan isi gedung per lantai. */
class Ruang3dController extends Controller
{
    public function ruangan(Ruangan $ruangan)
    {
        return view('ruang3d.ruangan', ['ruangan' => $ruangan, 'data' => $this->data($ruangan->load('inventaris'))]);
    }

    public function simpan(Request $request, Ruangan $ruangan)
    {
        $data = $request->validate([
            'panjang' => 'required|numeric|between:2,40',
            'lebar' => 'required|numeric|between:2,40',
            'benda' => ['bail', 'present', 'list', 'max:600', function ($atribut, $benda, $gagal) {
                foreach ($benda as $b) {
                    $sah = is_array($b) && is_string($b['j'] ?? null) && preg_match('/^[a-z_]{1,30}$/', $b['j'])
                        && collect(['x', 'z', 'r'])->every(fn ($k) => is_numeric($b[$k] ?? null) && abs($b[$k]) <= 100)
                        && (! isset($b['i']) || is_int($b['i']));
                    if (! $sah) {
                        return $gagal('Data barang tidak valid.');
                    }
                }
            }],
            // Pintu: s = sisi dinding (0..3), t = letak sepanjang dinding
            'pintu' => 'sometimes|list|max:8',
            'pintu.*.s' => 'required|integer|between:0,3',
            'pintu.*.t' => 'required|numeric|between:-20,20',
            // Sekat (split ruangan): s = arah (0 membagi panjang, 1 membagi lebar), v = letak, t = letak pintu (boleh tanpa pintu)
            'sekat' => 'sometimes|list|max:6',
            'sekat.*.s' => 'required|integer|between:0,1',
            'sekat.*.v' => 'required|numeric|between:-20,20',
            'sekat.*.t' => 'nullable|numeric|between:-20,20',
            // Dinding keliling yang dihapus (sisi 0..3)
            'buka' => 'sometimes|list|max:4',
            'buka.*' => 'integer|between:0,3|distinct',
        ]);
        $ruangan->tata_letak = [
            'panjang' => (float) $data['panjang'],
            'lebar' => (float) $data['lebar'],
            'benda' => array_map(fn ($b) => [
                'j' => $b['j'], 'x' => round($b['x'], 3), 'z' => round($b['z'], 3), 'r' => round($b['r'], 4),
                ...(isset($b['i']) ? ['i' => $b['i']] : []),
            ], $data['benda']),
            // Tanpa data pintu, tampilan memakai pintu bawaan di dinding koridor
            ...(isset($data['pintu']) ? ['pintu' => array_map(fn ($p) => ['s' => (int) $p['s'], 't' => round($p['t'], 3)], $data['pintu'])] : []),
            'sekat' => array_map(fn ($s) => [
                's' => (int) $s['s'], 'v' => round($s['v'], 3),
                ...(isset($s['t']) ? ['t' => round($s['t'], 3)] : []),
            ], $data['sekat'] ?? []),
            ...(! empty($data['buka']) ? ['buka' => collect($data['buka'])->map(fn ($s) => (int) $s)->sort()->values()->all()] : []),
        ];
        $ruangan->save();
        return response()->json(['ok' => true]);
    }

    /** Gedung 3D dengan bentuk dari peta. Gedung dikenali dari namanya, jadi tidak harus sudah ada di peta. */
    public function gedung(Request $request)
    {
        $kunci = Gedung::kunci(is_string($request->nama) ? $request->nama : '');
        $semua = Gedung::all();
        $gedung = $semua->first(fn ($g) => Gedung::kunci($g->nama) === $kunci);
        $ruangan = Ruangan::with('inventaris')->whereNotNull('gedung')->orderBy('nama')->get()
            ->filter(fn ($r) => $kunci !== '' && Gedung::kunci($r->gedung) === $kunci);
        abort_if(! $gedung && $ruangan->isEmpty(), 404, 'Gedung tidak ditemukan.');

        // Ruangan yang lantainya kosong atau bukan angka wajar ditempatkan di lantai 1
        $tingkat = fn ($r) => ctype_digit((string) $r->lantai) && $r->lantai >= 1 && $r->lantai <= max(20, $gedung?->jumlah_lantai) ? (int) $r->lantai : 1;
        $per = $ruangan->groupBy($tingkat);
        $lantai = collect(range(1, max($gedung?->jumlah_lantai ?? 1, $per->keys()->max() ?? 1)))
            ->map(fn ($n) => ['nama' => "Lantai $n", 'ruangan' => $per->get($n, collect())->map(fn ($r) => $this->data($r))->values()]);

        return view('ruang3d.gedung', [
            'nama' => $gedung->nama ?? $ruangan->first()->gedung,
            'lantai' => $lantai,
            'gedung' => $gedung?->only(['id', 'latitude', 'longitude', 'denah', 'tata_denah', 'ubah_dinding', 'warna', 'warna_dinding', 'warna_atap']),
            'urlLokasi' => $gedung ? route('gedung.edit', $gedung) : route('gedung.create', ['nama' => $ruangan->first()->gedung]),
            'urlDenah' => $gedung ? route('gedung.denah', $gedung) : null,
            'sekitar' => $gedung?->denah ? $this->sekitar($gedung, $semua) : [],
        ]);
    }

    /** Gedung lain yang terdaftar dalam jarak sekitar 250 m, terdekat dulu. */
    private function sekitar(Gedung $pusat, $semua)
    {
        $jarak = fn ($g) => hypot(($g->longitude - $pusat->longitude) * cos(deg2rad($pusat->latitude)), $g->latitude - $pusat->latitude) * 111320;

        return $semua->filter(fn ($g) => $g->id !== $pusat->id && $g->denah && $jarak($g) < 250)->sortBy($jarak)->take(40)
            ->map(fn ($g) => [...$g->only(['nama', 'denah', 'jumlah_lantai', 'warna', 'warna_dinding', 'warna_atap']), 'url' => route('gedung.3d', ['nama' => $g->nama])])->values();
    }

    private function data(Ruangan $r): array
    {
        return [
            'id' => $r->id,
            'nama' => $r->nama,
            'jenis' => $r->jenis,
            'url' => route('ruangan.3d', $r),
            'tata_letak' => $r->tata_letak,
            'inventaris' => $r->inventaris->map(fn ($i) => [
                'id' => $i->id, 'nama' => $i->nama, 'kode' => $i->kode, 'jumlah' => (int) $i->jumlah,
                'kondisi' => $i->kondisi_label, 'url' => route('inventaris.show', $i),
            ])->values(),
        ];
    }
}
