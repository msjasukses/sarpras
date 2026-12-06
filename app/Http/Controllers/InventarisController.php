<?php

namespace App\Http\Controllers;

use App\Models\Inventaris;
use App\Models\Kategori;
use App\Models\RiwayatInventaris;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class InventarisController extends Controller
{
    /* ===================== Katalog Aset ===================== */
    public function index(Request $request)
    {
        $items = $this->filtered($request)->with(['kategori', 'ruangan'])->orderBy('kode')->paginate(10)->withQueryString();

        $awalBulan = now()->startOfMonth();
        $stat = [
            'total' => (int) Inventaris::sum('jumlah'),
            'bulan_ini' => (int) Inventaris::where('created_at', '>=', $awalBulan)->sum('jumlah'),
            'baik' => (int) Inventaris::where('kondisi', 'baik')->sum('jumlah'),
            'ringan' => (int) Inventaris::where('kondisi', 'rusak_ringan')->sum('jumlah'),
            'berat' => (int) Inventaris::where('kondisi', 'rusak_berat')->sum('jumlah'),
            'kategori' => Kategori::count(),
            'kategori_terpakai' => Kategori::has('inventaris')->count(),
        ];

        // Aset yang tampil di panel kanan: ?pilih=ID atau baris pertama
        $pilih = $request->pilih ? Inventaris::find($request->pilih) : $items->first();

        return view('inventaris.index', [
            'items' => $items,
            'stat' => $stat,
            'pilih' => $pilih?->load(['kategori', 'ruangan']),
            'kategori' => Kategori::orderBy('nama')->get(),
            'ruangan' => Ruangan::orderBy('nama')->get(),
        ]);
    }

    /** Potongan HTML panel detail (dimuat via fetch saat baris katalog diklik). */
    public function panel(Inventaris $inventaris)
    {
        return view('inventaris._panel', ['pilih' => $inventaris->load(['kategori', 'ruangan'])]);
    }

    public function create(Request $request)
    {
        $item = new Inventaris(['jumlah' => 1, 'satuan' => 'unit', 'kondisi' => 'baik', 'tahun_perolehan' => now()->year, 'kategori_id' => $request->kategori_id]);
        return view('inventaris.form', $this->formData($item));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $inv = DB::transaction(function () use ($request, $data) {
            $data['kode'] = $data['kode'] ?: Inventaris::nextKode(Kategori::find($data['kategori_id']));
            if ($request->hasFile('foto')) {
                $data['foto'] = $request->file('foto')->store('aset', 'local');
            }
            $inv = Inventaris::create($data);
            RiwayatInventaris::catat($inv, 'pencatatan', [
                'ruangan_tujuan_id' => $inv->ruangan_id,
                'kondisi_tujuan' => $inv->kondisi,
                'keterangan' => 'Aset dicatat ke dalam inventaris',
            ]);
            return $inv;
        });
        return redirect()->route('inventaris.index', ['pilih' => $inv->id])->with('success', "Aset {$inv->kode} berhasil ditambahkan.");
    }

    public function show(Inventaris $inventaris)
    {
        $inventaris->load(['kategori', 'ruangan']);
        return view('inventaris.show', ['item' => $inventaris, 'linimasa' => $inventaris->linimasa()]);
    }

    public function edit(Inventaris $inventaris)
    {
        return view('inventaris.form', $this->formData($inventaris));
    }

    public function update(Request $request, Inventaris $inventaris)
    {
        $data = $this->validated($request, $inventaris);
        $data['kode'] = $data['kode'] ?: $inventaris->kode;

        DB::transaction(function () use ($request, $inventaris, $data) {
            $fotoLama = $inventaris->foto;
            if ($request->hasFile('foto')) {
                $data['foto'] = $request->file('foto')->store('aset', 'local');
            } elseif ($request->boolean('hapus_foto')) {
                $data['foto'] = null;
            }

            $lama = $inventaris->only('ruangan_id', 'kondisi', 'jumlah');
            $inventaris->fill($data);
            $berubah = array_keys($inventaris->getDirty());
            $inventaris->save();

            if ($fotoLama && $inventaris->foto !== $fotoLama) {
                Storage::disk('local')->delete($fotoLama);
            }
            $this->catatPerubahan($inventaris, $lama, $berubah);
        });

        return redirect()->route('inventaris.show', $inventaris)->with('success', 'Data aset berhasil diperbarui.');
    }

    public function destroy(Inventaris $inventaris)
    {
        if ($inventaris->foto) {
            Storage::disk('local')->delete($inventaris->foto);
        }
        $inventaris->forceDelete(); // koreksi salah input; penghapusan resmi lewat modul Penghapusan
        return redirect()->route('inventaris.index')->with('success', 'Data aset berhasil dihapus.');
    }

    /** Foto aset disimpan di storage privat dan dialirkan lewat route (tanpa storage:link). */
    public function foto(Inventaris $inventaris)
    {
        abort_unless($inventaris->foto && Storage::disk('local')->exists($inventaris->foto), 404);
        return Storage::disk('local')->response($inventaris->foto);
    }

    /* ===================== Mutasi lokasi / kondisi ===================== */
    public function mutasiForm(Inventaris $inventaris)
    {
        return view('inventaris.mutasi', ['item' => $inventaris->load('ruangan'), 'ruangan' => Ruangan::orderBy('nama')->get()]);
    }

    public function mutasiStore(Request $request, Inventaris $inventaris)
    {
        $data = $request->validate([
            'tanggal' => 'required|date',
            'ruangan_id' => 'nullable|exists:ruangan,id',
            'kondisi' => ['required', Rule::in(array_keys(Inventaris::KONDISI))],
            'jumlah' => 'required|integer|min:1|max:' . $inventaris->jumlah,
            'keterangan' => 'nullable|string|max:255',
        ]);

        if ($data['ruangan_id'] == $inventaris->ruangan_id && $data['kondisi'] === $inventaris->kondisi) {
            return back()->withInput()->with('error', 'Tidak ada perubahan lokasi maupun kondisi.');
        }

        $target = DB::transaction(fn () => \App\Support\AsetService::pindahkan(
            $inventaris, (int) $data['jumlah'], $data['ruangan_id'] ? (int) $data['ruangan_id'] : null, $data['kondisi'],
            ['tanggal' => $data['tanggal'], 'keterangan' => $data['keterangan'] ?? null]
        ));


        return redirect()->route('inventaris.show', $target)->with('success', 'Mutasi aset berhasil dicatat.');
    }

    /* ===================== QR Code & Label ===================== */
    public function qr(Request $request)
    {
        $items = $this->filtered($request)->with(['kategori', 'ruangan'])->orderBy('kode')->paginate(24)->withQueryString();
        return view('inventaris.qr', [
            'items' => $items,
            'kategori' => Kategori::orderBy('nama')->get(),
            'ruangan' => Ruangan::orderBy('nama')->get(),
        ]);
    }

    public function label(Request $request)
    {
        $query = $request->filled('ids')
            ? Inventaris::whereIn('id', (array) $request->ids)
            : $this->filtered($request);
        $items = $query->with('ruangan')->orderBy('kode')->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak ada aset yang dipilih untuk dicetak labelnya.');
        }
        $ukuran = in_array($request->ukuran, ['kecil', 'besar']) ? $request->ukuran : 'sedang';
        return view('inventaris.label', compact('items', 'ukuran'));
    }

    /** Hasil pindai QR / input kode manual: buka aset di katalog. */
    public function cariKode(Request $request)
    {
        $kode = trim((string) $request->kode);
        // Isi QR berupa URL .../aset/{kode}; ambil bagian kodenya saja
        if (preg_match('~/aset/([^/?#]+)~', $kode, $m)) {
            $kode = urldecode($m[1]);
        }
        $inv = Inventaris::where('kode', $kode)->orWhere('nomor_seri', $kode)->first();
        return $inv
            ? redirect()->route('inventaris.index', ['pilih' => $inv->id, 'q' => $inv->kode])
            : redirect()->route('inventaris.index')->with('error', "Aset dengan kode \"{$kode}\" tidak ditemukan.");
    }

    /** Halaman publik ketika QR label dipindai (tanpa login, informasi terbatas). */
    public function scan(string $kode)
    {
        $item = Inventaris::with(['kategori', 'ruangan', 'pemeliharaan' => fn ($q) => $q->latest('tanggal')->take(3)])
            ->where('kode', $kode)->firstOrFail();
        return view('inventaris.scan', compact('item'));
    }

    /* ===================== Riwayat Perubahan (semua aset) ===================== */
    public function riwayat(Request $request)
    {
        $items = RiwayatInventaris::with(['inventaris.kategori', 'ruanganAsal', 'ruanganTujuan', 'user'])
            ->when($request->q, fn ($q, $s) => $q->whereHas('inventaris', fn ($w) => $w->where('nama', 'like', "%$s%")->orWhere('kode', 'like', "%$s%")))
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($request->kategori_id, fn ($q, $v) => $q->whereHas('inventaris', fn ($w) => $w->where('kategori_id', $v)))
            ->when($request->ruangan_id, fn ($q, $v) => $q->where(fn ($w) => $w->where('ruangan_asal_id', $v)->orWhere('ruangan_tujuan_id', $v)))
            ->when($request->dari, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v))
            ->latest('tanggal')->latest('id')->paginate(25)->withQueryString();

        $ringkas = RiwayatInventaris::where('tanggal', '>=', now()->subDays(30))->selectRaw('jenis, COUNT(*) as total')->groupBy('jenis')->pluck('total', 'jenis');

        return view('inventaris.riwayat', [
            'items' => $items, 'ringkas' => $ringkas,
            'kategori' => Kategori::orderBy('nama')->get(), 'ruangan' => Ruangan::orderBy('nama')->get(),
        ]);
    }

    /* ===================== Helper ===================== */
    private function catatPerubahan(Inventaris $inv, array $lama, array $berubah): void
    {
        $pindah = $lama['ruangan_id'] != $inv->ruangan_id;
        $kondisi = $lama['kondisi'] !== $inv->kondisi;
        $lain = collect($berubah)->diff(['ruangan_id', 'kondisi', 'updated_at'])
            ->map(fn ($k) => $k === 'jumlah' ? "jumlah {$lama['jumlah']} → {$inv->jumlah}" : (Inventaris::LABEL_KOLOM[$k] ?? $k));

        if (! $pindah && ! $kondisi && $lain->isEmpty()) {
            return;
        }
        RiwayatInventaris::catat($inv, $pindah ? 'pindah' : ($kondisi ? 'kondisi' : 'koreksi'), [
            'ruangan_asal_id' => $lama['ruangan_id'], 'ruangan_tujuan_id' => $inv->ruangan_id,
            'kondisi_asal' => $lama['kondisi'], 'kondisi_tujuan' => $inv->kondisi,
            'keterangan' => $lain->isNotEmpty() ? 'Data diperbarui: ' . $lain->implode(', ') : 'Diubah melalui form data',
        ]);
    }

    private function filtered(Request $request)
    {
        return Inventaris::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nama', 'like', "%$s%")->orWhere('kode', 'like', "%$s%")
                ->orWhere('merk', 'like', "%$s%")->orWhere('nomor_seri', 'like', "%$s%")))
            ->when($request->kategori_id, fn ($q, $v) => $q->where('kategori_id', $v))
            ->when($request->ruangan_id, fn ($q, $v) => $q->where('ruangan_id', $v))
            ->when($request->kondisi, fn ($q, $v) => $q->where('kondisi', $v));
    }

    private function formData(Inventaris $item): array
    {
        return [
            'item' => $item,
            'kategori' => Kategori::orderBy('nama')->get(),
            'ruangan' => Ruangan::orderBy('nama')->get(),
        ];
    }

    private function validated(Request $request, ?Inventaris $item = null): array
    {
        $data = $request->validate([
            'kode' => ['nullable', 'string', 'max:50', Rule::unique('inventaris')->ignore($item?->id)],
            'nama' => 'required|string|max:255',
            'kategori_id' => 'required|exists:kategori,id',
            'ruangan_id' => 'nullable|exists:ruangan,id',
            'merk' => 'nullable|string|max:255',
            'nomor_seri' => 'nullable|string|max:255',
            'spesifikasi' => 'nullable|string',
            'spek' => 'nullable|array',
            'spek.*.nama' => 'nullable|string|max:60',
            'spek.*.nilai' => 'nullable|string|max:255',
            'tahun_perolehan' => 'nullable|integer|min:1900|max:' . (now()->year + 1),
            'sumber_dana' => 'nullable|string|max:255',
            'garansi_sampai' => 'nullable|date',
            'harga' => 'nullable|numeric|min:0',
            'jumlah' => 'required|integer|min:0',
            'satuan' => 'required|string|max:30',
            'kondisi' => ['required', Rule::in(array_keys(Inventaris::KONDISI))],
            'keterangan' => 'nullable|string',
            'foto' => 'nullable|image|max:2048',
        ], ['foto.image' => 'Foto harus berupa gambar (jpg/png/webp).', 'foto.max' => 'Ukuran foto maksimal 2 MB.']);

        // Spesifikasi terstruktur: pasangan nama → nilai, baris kosong diabaikan
        $data['spesifikasi_detail'] = collect($data['spek'] ?? [])
            ->filter(fn ($s) => filled($s['nama'] ?? null) && filled($s['nilai'] ?? null))
            ->map(fn ($s) => ['nama' => trim($s['nama']), 'nilai' => trim($s['nilai'])])
            ->values()->all() ?: null;
        unset($data['spek'], $data['foto']);
        $data['harga'] = $data['harga'] ?? 0;
        $data['kode'] = $data['kode'] ?? null;
        return $data;
    }
}
