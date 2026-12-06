<?php

namespace App\Http\Controllers;

use App\Models\BarangHabisPakai;
use App\Models\Dokumentasi;
use App\Models\Kategori;
use App\Models\Pengadaan;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Pengajuan kebutuhan aset & persetujuan pengadaan. Penerimaan ada di PenerimaanController. */
class PengadaanController extends Controller
{
    /* ===================== Pengajuan Kebutuhan ===================== */
    public function index(Request $request)
    {
        $query = $this->filtered($request);

        if ($request->export === 'csv') {
            return $this->exportCsv($query->with(['detail', 'supplier'])->orderBy('tanggal')->get());
        }

        $items = $query->with(['detail', 'supplier'])->latest('tanggal')->latest('id')->paginate(10)->withQueryString();
        $aktif = Pengadaan::whereIn('status', ['diajukan', 'disetujui', 'sebagian'])->count();

        return view('pengadaan.index', compact('items', 'aktif'));
    }

    public function create()
    {
        $item = new Pengadaan(['tanggal' => now(), 'pengaju' => auth()->user()->name, 'prioritas' => 'sedang']);
        return view('pengadaan.form', $this->formData($item, []));
    }

    public function store(Request $request)
    {
        [$data, $detail] = $this->validated($request);
        $p = DB::transaction(function () use ($request, $data, $detail) {
            $p = Pengadaan::create($data + ['nomor' => nomor_dokumen(Pengadaan::class, 'PGD'), 'status' => 'diajukan', 'user_id' => auth()->id()]);
            $p->detail()->createMany($detail);
            $this->simpanLampiran($request, $p);
            return $p;
        });
        return redirect()->route('pengadaan.show', $p)->with('success', "Pengajuan {$p->nomor} terkirim dan menunggu persetujuan.");
    }

    public function show(Pengadaan $pengadaan)
    {
        $pengadaan->load(['detail.kategori', 'detail.barang', 'penyetuju', 'user', 'supplier', 'dokumentasi',
            'penerimaan.detail.pengadaanDetail', 'penerimaan.detail.inventaris', 'penerimaan.ruangan', 'penerimaan.supplier', 'penerimaan.dokumentasi']);
        return view('pengadaan.show', ['item' => $pengadaan]);
    }

    public function cetak(Pengadaan $pengadaan)
    {
        $pengadaan->load(['detail.kategori', 'penyetuju', 'supplier']);
        return view('pengadaan.cetak', ['item' => $pengadaan]);
    }

    public function edit(Pengadaan $pengadaan)
    {
        if ($pengadaan->status !== 'diajukan') {
            return redirect()->route('pengadaan.show', $pengadaan)->with('error', 'Hanya pengajuan yang belum diproses yang dapat diubah.');
        }
        $rows = $pengadaan->detail->map->only('jenis', 'nama_barang', 'kategori_id', 'barang_id', 'spesifikasi', 'jumlah', 'satuan', 'harga_estimasi')->all();
        return view('pengadaan.form', $this->formData($pengadaan, $rows));
    }

    public function update(Request $request, Pengadaan $pengadaan)
    {
        if ($pengadaan->status !== 'diajukan') {
            return redirect()->route('pengadaan.show', $pengadaan)->with('error', 'Hanya pengajuan yang belum diproses yang dapat diubah.');
        }
        [$data, $detail] = $this->validated($request);
        DB::transaction(function () use ($request, $pengadaan, $data, $detail) {
            $pengadaan->update($data);
            $pengadaan->detail()->delete();
            $pengadaan->detail()->createMany($detail);
            $this->simpanLampiran($request, $pengadaan);
        });
        return redirect()->route('pengadaan.show', $pengadaan)->with('success', 'Pengajuan pengadaan diperbarui.');
    }

    public function destroy(Pengadaan $pengadaan)
    {
        if (! in_array($pengadaan->status, ['diajukan', 'ditolak'])) {
            return back()->with('error', 'Pengadaan yang sudah disetujui / diterima tidak dapat dihapus.');
        }
        $pengadaan->dokumentasi()->get()->each->delete();
        $pengadaan->delete();
        return redirect()->route('pengadaan.index')->with('success', 'Pengajuan pengadaan dihapus.');
    }

    /* ===================== Persetujuan Pengadaan ===================== */
    public function persetujuan(Request $request)
    {
        $menunggu = Pengadaan::with(['detail.kategori', 'supplier', 'dokumentasi'])->where('status', 'diajukan')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nomor', 'like', "%$s%")->orWhere('judul', 'like', "%$s%")->orWhere('pengaju', 'like', "%$s%")))
            ->orderByRaw("CASE prioritas WHEN 'mendesak' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END")
            ->orderBy('tanggal')->get();

        $riwayat = Pengadaan::with(['detail', 'penyetuju'])->whereNotNull('disetujui_pada')->latest('disetujui_pada')->take(10)->get();

        return view('pengadaan.persetujuan', compact('menunggu', 'riwayat'));
    }

    public function setujui(Request $request, Pengadaan $pengadaan)
    {
        abort_unless($pengadaan->status === 'diajukan', 422, 'Status tidak valid.');
        $pengadaan->update(['status' => 'disetujui', 'disetujui_oleh' => auth()->id(), 'disetujui_pada' => now(), 'catatan_persetujuan' => $request->input('catatan')]);
        return back()->with('success', "Pengadaan {$pengadaan->nomor} disetujui. Barang dapat dicatat saat diterima.");
    }

    public function tolak(Request $request, Pengadaan $pengadaan)
    {
        abort_unless($pengadaan->status === 'diajukan', 422, 'Status tidak valid.');
        $request->validate(['catatan' => 'required|string|max:255'], ['catatan.required' => 'Alasan penolakan wajib diisi.']);
        $pengadaan->update(['status' => 'ditolak', 'disetujui_oleh' => auth()->id(), 'disetujui_pada' => now(), 'catatan_persetujuan' => $request->catatan]);
        return back()->with('success', "Pengadaan {$pengadaan->nomor} ditolak.");
    }

    /* ===================== Helper ===================== */
    private function filtered(Request $request)
    {
        return Pengadaan::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nomor', 'like', "%$s%")->orWhere('judul', 'like', "%$s%")
                ->orWhere('pengaju', 'like', "%$s%")->orWhereHas('detail', fn ($d) => $d->where('nama_barang', 'like', "%$s%"))))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->prioritas, fn ($q, $v) => $q->where('prioritas', $v));
    }

    private function exportCsv($items)
    {
        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nomor', 'Tanggal', 'Perihal', 'Barang', 'Qty', 'Pengaju', 'Unit', 'Prioritas', 'Rencana Supplier', 'Sumber Dana', 'Estimasi', 'Status'], ';');
            foreach ($items as $p) {
                fputcsv($out, [
                    $p->nomor, $p->tanggal->format('d-m-Y'), $p->judul,
                    $p->detail->map(fn ($d) => "{$d->nama_barang} ({$d->jumlah} {$d->satuan})")->implode(', '),
                    $p->detail->sum('jumlah'), $p->pengaju, $p->unit, Pengadaan::PRIORITAS[$p->prioritas] ?? '', $p->supplier?->nama,
                    $p->sumber_dana, $p->total_estimasi, $p->status_label,
                ], ';');
            }
            fclose($out);
        }, 'pengajuan-pengadaan.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function simpanLampiran(Request $request, Pengadaan $p): void
    {
        foreach ($request->file('lampiran', []) as $file) {
            Dokumentasi::simpan($file, ['jenis' => 'penawaran', 'pengadaan_id' => $p->id, 'judul' => 'Lampiran pengajuan ' . $p->nomor]);
        }
    }

    private function formData(Pengadaan $item, array $rows): array
    {
        return [
            'item' => $item,
            'rows' => old('items', $rows ?: [['jenis' => 'inventaris', 'jumlah' => 1, 'satuan' => 'unit']]),
            'kategori' => Kategori::orderBy('nama')->get(),
            'bhp' => BarangHabisPakai::orderBy('nama')->get(),
            'supplier' => Supplier::where('aktif', true)->orderBy('nama')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'tanggal' => 'required|date',
            'pengaju' => 'required|string|max:255',
            'unit' => 'nullable|string|max:255',
            'judul' => 'required|string|max:255',
            'alasan' => 'nullable|string',
            'sumber_dana' => 'nullable|string|max:255',
            'prioritas' => ['nullable', Rule::in(array_keys(Pengadaan::PRIORITAS))],
            'dibutuhkan_tanggal' => 'nullable|date',
            'supplier_id' => 'nullable|exists:supplier,id',
            'lampiran' => 'nullable|array|max:10',
            'lampiran.*' => Dokumentasi::ATURAN_FILE,
        ], ['lampiran.*.mimes' => 'Lampiran harus berupa foto (jpg/png/webp) atau PDF.', 'lampiran.*.max' => 'Ukuran lampiran maksimal 5 MB per berkas.']);
        unset($data['lampiran']);
        $data['prioritas'] = $data['prioritas'] ?? 'sedang';

        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.jenis' => ['required', Rule::in(['inventaris', 'bhp'])],
            'items.*.nama_barang' => 'required|string|max:255',
            'items.*.kategori_id' => 'nullable|required_if:items.*.jenis,inventaris|exists:kategori,id',
            'items.*.barang_id' => 'nullable|exists:barang_habis_pakai,id',
            'items.*.spesifikasi' => 'nullable|string',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.satuan' => 'required|string|max:30',
            'items.*.harga_estimasi' => 'nullable|numeric|min:0',
        ], [
            'items.*.kategori_id.required_if' => 'Kategori wajib dipilih untuk barang aset/inventaris.',
            'items.*.nama_barang.required' => 'Nama barang wajib diisi pada setiap baris.',
        ]);

        $detail = collect($request->items)->map(fn ($r) => [
            'jenis' => $r['jenis'],
            'nama_barang' => $r['nama_barang'],
            'kategori_id' => $r['jenis'] === 'inventaris' ? ($r['kategori_id'] ?? null) : null,
            'barang_id' => $r['jenis'] === 'bhp' ? ($r['barang_id'] ?? null) : null,
            'spesifikasi' => $r['spesifikasi'] ?? null,
            'jumlah' => (int) $r['jumlah'],
            'satuan' => $r['satuan'],
            'harga_estimasi' => (float) ($r['harga_estimasi'] ?? 0),
        ])->values()->all();

        return [$data, $detail];
    }
}
