<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use App\Models\Ruangan;
use App\Support\RekapSarpras;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class GedungController extends Controller
{
    /** Peta 3D: cari koordinat dan lihat gedung beserta ruangannya. */
    public function index()
    {
        $ruangan = Ruangan::withCount('inventaris')->whereNotNull('gedung')
            ->orderBy('lantai')->orderBy('nama')->get()
            ->groupBy(fn ($r) => Gedung::kunci($r->gedung));

        $gedung = Gedung::orderBy('nama')->get()->map(fn ($g) => [
            ...$g->only(['id', 'nama', 'latitude', 'longitude', 'denah', 'jumlah_lantai', 'tinggi_lantai', 'warna', 'warna_dinding', 'warna_atap', 'keterangan']),
            'url_ubah' => route('gedung.edit', $g),
            'url_denah' => route('gedung.denah', $g),
            'url_3d' => route('gedung.3d', ['nama' => $g->nama]),
            'ruangan' => $ruangan->get(Gedung::kunci($g->nama), collect())->map(fn ($r) => [
                'nama' => $r->nama,
                'lantai' => $r->lantai,
                'inventaris' => $r->inventaris_count,
                'url' => route('ruangan.3d', $r),
            ])->values(),
        ]);

        return view('gedung.index', ['gedung' => $gedung, 'tanpaLokasi' => $this->namaTanpaLokasi()]);
    }

    public function create(Request $request)
    {
        $item = new Gedung();
        if (is_string($request->nama)) {
            $item->nama = $request->nama;
        }
        if (is_numeric($request->lat) && is_numeric($request->lng)) {
            $item->latitude = $request->lat;
            $item->longitude = $request->lng;
        }
        return view('gedung.form', ['item' => $item, 'tanpaLokasi' => $this->namaTanpaLokasi()]);
    }

    public function store(Request $request)
    {
        Gedung::create($this->validated($request));
        return redirect()->route('gedung.index')->with('success', 'Gedung berhasil ditambahkan ke peta.');
    }

    public function edit(Gedung $gedung)
    {
        return view('gedung.form', ['item' => $gedung, 'tanpaLokasi' => $this->namaTanpaLokasi()]);
    }

    public function update(Request $request, Gedung $gedung)
    {
        $data = $this->validated($request, $gedung);
        DB::transaction(function () use ($gedung, $data) {
            // Ruangan terhubung lewat nama, jadi ikut diganti saat gedung berganti nama
            if ($gedung->nama !== $data['nama']) {
                Ruangan::where('gedung', $gedung->nama)->update(['gedung' => $data['nama']]);
            }
            // Ubahan tembok bergantung pada bentuk denah peta, jadi tidak berlaku lagi bila bentuknya berubah
            if (array_key_exists('denah', $data) && $data['denah'] != $gedung->denah) {
                $gedung->ubah_dinding = null;
            }
            $gedung->update($data);
        });
        return redirect()->route('gedung.index')->with('success', 'Gedung berhasil diperbarui.');
    }

    public function destroy(Gedung $gedung)
    {
        $gedung->delete();
        return redirect()->route('gedung.index')->with('success', 'Gedung berhasil dihapus dari peta.');
    }

    /** Cari nama & koordinat sekolah dari NPSN di portal Data Referensi Kemendikdasmen. */
    public function npsn(string $npsn)
    {
        abort_unless(preg_match('/^[0-9A-Z]\d{7}$/i', $npsn), 404, 'NPSN terdiri dari 8 karakter.');

        $sekolah = Cache::get("npsn-rekap:$npsn");
        if (! $sekolah) {
            try {
                $respons = Http::timeout(15)->get("https://referensi.data.kemendikdasmen.go.id/satpen/detail/$npsn");
            } catch (\Illuminate\Http\Client\ConnectionException) {
                abort(502, 'Data Kemendikdasmen tidak dapat dihubungi. Coba lagi, atau masukkan titik koordinat.');
            }
            abort_if($respons->serverError(), 502, 'Data Kemendikdasmen sedang bermasalah. Coba lagi, atau masukkan titik koordinat.');

            $isi = function (string $label) use ($respons) {
                preg_match('~detail-label">\s*' . $label . '\s*</div>\s*<div class="detail-value">(.*?)</div>~s', $respons->body(), $m);
                return trim(html_entity_decode(strip_tags($m[1] ?? ''), ENT_QUOTES));
            };
            $sekolah = ['nama' => $isi('Nama'), 'alamat' => $isi('Alamat'), 'lat' => (float) $isi('Lintang'), 'lng' => (float) $isi('Bujur'), 'npsn' => strtoupper($npsn), 'rekap' => null, 'sumber_rekap' => null];

            abort_if($sekolah['nama'] === '', 404, 'NPSN tidak ditemukan di data Kemendikdasmen.');
            // Koordinat kosong (0) atau di luar Indonesia tidak bisa dipakai
            abort_if($sekolah['lat'] == 0 || abs($sekolah['lat']) > 12 || $sekolah['lng'] < 94 || $sekolah['lng'] > 142, 404,
                "Koordinat {$sekolah['nama']} belum benar di data Kemendikdasmen. Masukkan titik koordinatnya.");
            // Rekap sarana & prasarana dari profil sekolah yang ditautkan halaman tersebut
            if (preg_match('~profil-sekolah/([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})~i', $respons->body(), $m)) {
                $sekolah['rekap'] = RekapSarpras::ambil($m[1]);
                $sekolah['sumber_rekap'] = $sekolah['rekap'] ? RekapSarpras::PROFIL . $m[1] : null;
            }
            Cache::put("npsn-rekap:$npsn", $sekolah, now()->addDay());
        }
        return response()->json($sekolah);
    }

    /** Simpan beberapa bangunan sekaligus (hasil pencarian NPSN). */
    public function massal(Request $request)
    {
        $data = $request->validate([
            'bangunan' => 'present|list|max:100',
            'gedung_ada' => 'nullable|list|max:100',
            'gedung_ada.*' => 'integer|exists:gedung,id',
            'npsn' => ['nullable', 'regex:/^[0-9A-Z]\d{7}$/i'],
            'ruang' => 'nullable|list|max:40',
            'ruang.*.nama' => 'required|string|max:200',
            'ruang.*.jenis' => ['required', Rule::in(array_keys(Ruangan::JENIS))],
            'ruang.*.jumlah' => 'required|integer|between:0,200',
            'ruang.*.kondisi' => 'nullable|array:baik,rusak_ringan,rusak_sedang,rusak_berat',
            'ruang.*.kondisi.*' => 'integer|between:0,200',
            'ruang.*.perkiraan' => 'boolean',
            'bangunan.*.nama' => 'required|string|max:255|distinct:ignore_case|unique:gedung,nama',
            ...collect($this->aturan())->mapWithKeys(fn ($aturan, $kolom) => ["bangunan.*.$kolom" => $aturan]),
        ], [
            'bangunan.*.nama.required' => 'Nama gedung tidak boleh kosong.',
            'bangunan.*.nama.distinct' => 'Nama gedung ":input" dipakai lebih dari sekali.',
            'bangunan.*.nama.unique' => 'Nama gedung ":input" sudah ada.',
        ]);
        if (! $data['bangunan'] && empty($data['gedung_ada'])) {
            return response()->json(['message' => 'Pilih minimal satu gedung.', 'errors' => ['bangunan' => ['Pilih minimal satu gedung.']]], 422);
        }
        if (collect($data['ruang'] ?? [])->sum('jumlah') > 500) {
            return response()->json(['message' => 'Ruangan terlalu banyak.', 'errors' => ['ruang' => ['Jumlah ruangan paling banyak 500.']]], 422);
        }

        $jumlahRuang = DB::transaction(function () use ($data) {
            $gedung = [...array_map(fn ($b) => Gedung::create($b), $data['bangunan']), ...Gedung::findMany($data['gedung_ada'] ?? [])->all()];
            return RekapSarpras::buatRuangan($gedung, $data['ruang'] ?? [], 'R' . strtoupper($data['npsn'] ?? 'SKL'));
        });
        $pesan = array_filter([
            $data['bangunan'] ? count($data['bangunan']) . ' gedung ditambahkan ke peta' : null,
            $jumlahRuang ? "$jumlahRuang ruangan dibuat sesuai rekap sarana & prasarana" : null,
        ]);
        session()->flash('success', ucfirst(implode(' dan ', $pesan)) . '.');
        return response()->json(['ok' => true]);
    }

    /** Nama gedung yang dipakai di data ruangan tetapi belum punya lokasi di peta. */
    private function namaTanpaLokasi()
    {
        $ada = Gedung::pluck('nama')->map(fn ($n) => Gedung::kunci($n));
        return Ruangan::whereNotNull('gedung')->where('gedung', '!=', '')->distinct()->orderBy('gedung')->pluck('gedung')
            ->unique(fn ($n) => Gedung::kunci($n))
            ->reject(fn ($n) => $ada->contains(Gedung::kunci($n)))->values();
    }

    private function validated(Request $request, ?Gedung $item = null): array
    {
        // Formulir mengirim denah sebagai teks JSON
        if (is_string($request->denah)) {
            $request->merge(['denah' => json_decode($request->denah, true) ?? $request->denah]);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('gedung')->ignore($item?->id)],
            ...$this->aturan(),
        ]);
        if (! empty($data['denah'])) {
            $data['denah'] = array_map(fn ($t) => [(float) $t[0], (float) $t[1]], $data['denah']);
        }
        // Kolom warna yang tidak dikirim (pilihan "asli" dicentang) kembali ke bawaan
        return [...$data, 'warna_dinding' => $data['warna_dinding'] ?? null, 'warna_atap' => $data['warna_atap'] ?? null];
    }

    private function aturan(): array
    {
        return [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'denah' => 'nullable|list|min:3|max:1000',
            'denah.*' => 'list|size:2',
            'denah.*.0' => 'numeric|between:-180,180',
            'denah.*.1' => 'numeric|between:-90,90',
            'jumlah_lantai' => 'required|integer|between:1,100',
            'tinggi_lantai' => 'required|numeric|between:2,20',
            ...$this->aturanWarna(),
            'keterangan' => 'nullable|string',
        ];
    }

    /** Warna aksen (wajib), dinding dan atap. Dinding/atap kosong berarti tampilan bawaan: krem dan genteng asli. */
    private function aturanWarna(): array
    {
        return [
            'warna' => ['required', 'regex:/^#[0-9a-f]{6}$/i'],
            'warna_dinding' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
            'warna_atap' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
        ];
    }

    /** Jenis bagian denah yang boleh digambar. */
    public const JENIS_DENAH = ['ruang', 'toilet', 'gudang', 'tangga', 'lobi', 'selasar', 'taman'];

    /** Editor denah lantai: gambar ruang, tembok, jendela, dan pintu sendiri. */
    public function denahLantai(Gedung $gedung)
    {
        $ruangan = Ruangan::whereNotNull('gedung')->orderBy('lantai')->orderBy('nama')->get()
            ->filter(fn ($r) => Gedung::kunci($r->gedung) === Gedung::kunci($gedung->nama))
            ->map(fn ($r) => [
                'id' => $r->id, 'nama' => $r->nama, 'lantai' => ctype_digit((string) $r->lantai) ? (int) $r->lantai : 1,
                'panjang' => $r->tata_letak['panjang'] ?? null, 'lebar' => $r->tata_letak['lebar'] ?? null,
            ])->values();

        return view('gedung.denah', ['gedung' => $gedung, 'ruangan' => $ruangan]);
    }

    /** Simpan denah lantai. Lantai kosong: kembali ke tata letak otomatis dari bentuk peta. */
    public function simpanDenahLantai(Request $request, Gedung $gedung)
    {
        $angka = fn ($v, $batas) => is_int($v) || is_float($v) ? abs($v) <= $batas : false;
        $titik = fn ($t) => is_array($t) && array_is_list($t) && count($t) === 2 && $angka($t[0], 400) && $angka($t[1], 400);
        $data = $request->validate([
            // Sudut putar denah terhadap peta (radian), untuk denah yang dibuat dari struktur otomatis
            'sudut' => 'sometimes|nullable|numeric|between:-7,7',
            'lantai' => ['bail', 'present', 'list', 'max:10', function ($atribut, $lantai, $gagal) use ($angka, $titik) {
                $jumlahDinding = 0;
                foreach ($lantai as $l) {
                    $sah = is_array($l) && is_array($l['ruang'] ?? null) && array_is_list($l['ruang']) && count($l['ruang']) <= 300
                        && is_array($l['dinding'] ?? null) && array_is_list($l['dinding']);
                    $sah = $sah && collect($l['ruang'])->every(fn ($r) => is_array($r)
                        && $angka($r['x'] ?? null, 400) && $angka($r['z'] ?? null, 400)
                        && $angka($r['p'] ?? null, 200) && $r['p'] >= .5 && $angka($r['l'] ?? null, 200) && $r['l'] >= .5
                        && in_array($r['j'] ?? null, self::JENIS_DENAH, true)
                        && (! isset($r['n']) || is_string($r['n']) && mb_strlen($r['n']) <= 100)
                        && (! isset($r['r']) || is_int($r['r'])));
                    $sah = $sah && collect($l['dinding'])->every(fn ($d) => is_array($d) && $titik($d['a'] ?? null) && $titik($d['b'] ?? null)
                        && (! isset($d['o']) || is_array($d['o']) && array_is_list($d['o']) && count($d['o']) <= 60
                            && collect($d['o'])->every(fn ($o) => is_array($o) && $angka($o['t'] ?? null, 400) && in_array($o['j'] ?? null, ['jendela', 'pintu'], true))));
                    $jumlahDinding += $sah ? count($l['dinding']) : 0;
                    if (! $sah) {
                        return $gagal('Data denah tidak valid.');
                    }
                }
                if ($jumlahDinding > 5000) {
                    $gagal('Tembok terlalu banyak (paling banyak 5000).');
                }
            }],
        ]);

        $bulat = fn ($v) => round((float) $v, 3);
        $lantai = array_map(fn ($l) => [
            'ruang' => array_map(fn ($r) => [
                'x' => $bulat($r['x']), 'z' => $bulat($r['z']), 'p' => $bulat($r['p']), 'l' => $bulat($r['l']), 'j' => $r['j'],
                ...(isset($r['n']) && trim($r['n']) !== '' ? ['n' => trim($r['n'])] : []),
                ...(isset($r['r']) ? ['r' => $r['r']] : []),
            ], $l['ruang']),
            'dinding' => array_map(fn ($d) => [
                'a' => array_map($bulat, $d['a']), 'b' => array_map($bulat, $d['b']),
                ...(! empty($d['o']) ? ['o' => array_map(fn ($o) => ['t' => $bulat($o['t']), 'j' => $o['j']], $d['o'])] : []),
            ], $l['dinding']),
        ], $data['lantai']);

        // Editor denah 2D tidak mengirim sudut: pertahankan yang lama
        $sudut = array_key_exists('sudut', $data) ? $data['sudut'] : ($gedung->tata_denah['sudut'] ?? null);
        $gedung->tata_denah = $lantai ? ['lantai' => $lantai, ...($sudut !== null ? ['sudut' => round((float) $sudut, 6)] : [])] : null;
        // Jumlah lantai di peta mengikuti denah
        if ($lantai) {
            $gedung->jumlah_lantai = count($lantai);
        }
        $gedung->save();
        return response()->json(['ok' => true]);
    }

    /** Simpan ubahan tembok gedung 3D otomatis: tembok dihapus atau jendela/pintunya diatur ulang. */
    public function simpanDinding(Request $request, Gedung $gedung)
    {
        $request->validate([
            'ubah' => ['present', 'array', 'max:3000', function ($atribut, $ubah, $gagal) {
                if (array_is_list($ubah) && $ubah) return $gagal('Format ubahan tembok tidak dikenali.');
                foreach ($ubah as $kunci => $isi) {
                    $sah = preg_match('/^\d{1,2}\|-?\d{1,4}\.\d,-?\d{1,4}\.\d$/', (string) $kunci) && is_array($isi)
                        && (($isi['h'] ?? null) === true || (isset($isi['o']) && is_array($isi['o']) && array_is_list($isi['o']) && count($isi['o']) <= 30
                            && collect($isi['o'])->every(fn ($o) => is_array($o) && is_numeric($o['t'] ?? null) && $o['t'] >= 0 && $o['t'] <= 1000 && in_array($o['j'] ?? null, ['jendela', 'pintu'], true))));
                    if (! $sah) return $gagal('Ubahan tembok tidak sah.');
                }
            }],
        ]);
        $ubah = collect($request->input('ubah'))->map(fn ($isi) => ($isi['h'] ?? null) === true ? ['h' => true]
            : ['o' => array_map(fn ($o) => ['t' => round((float) $o['t'], 3), 'j' => $o['j']], $isi['o'])])->all();
        $gedung->ubah_dinding = $ubah ?: null;
        $gedung->save();
        return response()->json(['ok' => true]);
    }

    /** Simpan warna gedung dari halaman gedung 3D. */
    public function warna(Request $request, Gedung $gedung)
    {
        $data = $request->validate($this->aturanWarna());
        $gedung->update([...$data, 'warna_dinding' => $data['warna_dinding'] ?? null, 'warna_atap' => $data['warna_atap'] ?? null]);
        return response()->json(['ok' => true]);
    }
}
