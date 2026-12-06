<?php

namespace App\Http\Controllers;

use App\Models\BeritaAcara;
use App\Models\Dokumentasi;
use App\Models\Inventaris;
use App\Models\MutasiAset;
use App\Models\Pemeliharaan;
use App\Models\Penghapusan;
use App\Models\Ruangan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenghapusanController extends Controller
{
    /* ===================== Pengajuan Penghapusan ===================== */
    public function index(Request $request)
    {
        $items = Penghapusan::with(['inventaris.kategori', 'inventaris.ruangan', 'beritaAcara'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->q, fn ($q, $s) => $this->cari($q, $s))
            ->orderByRaw("CASE status WHEN 'diajukan' THEN 0 ELSE 1 END")->latest('tanggal')->latest('id')
            ->paginate(10)->withQueryString();
        return view('penghapusan.index', compact('items'));
    }

    public function create(Request $request)
    {
        $item = new Penghapusan(['tanggal' => now(), 'pengaju' => auth()->user()->name, 'jumlah' => 1, 'alasan' => 'rusak_berat', 'metode' => 'dimusnahkan',
            'inventaris_id' => $request->inventaris_id]);
        // Aset rusak berat ditampilkan paling atas sebagai kandidat penghapusan
        $aset = Inventaris::with(['kategori', 'ruangan'])
            ->orderByRaw("CASE kondisi WHEN 'rusak_berat' THEN 0 WHEN 'rusak_ringan' THEN 1 ELSE 2 END")->orderBy('nama')->get();
        return view('penghapusan.form', compact('item', 'aset'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'inventaris_id' => 'required|exists:inventaris,id',
            'jumlah' => 'required|integer|min:1',
            'tanggal' => 'required|date',
            'pengaju' => 'required|string|max:255',
            'alasan' => ['required', Rule::in(array_keys(Penghapusan::ALASAN))],
            'keterangan' => 'nullable|string',
            'metode' => ['required', Rule::in(array_keys(Penghapusan::METODE))],
            'nilai_buku' => 'nullable|numeric|min:0',
            'foto' => 'nullable|array|max:10',
            'foto.*' => Dokumentasi::ATURAN_FILE,
        ], ['inventaris_id.required' => 'Pilih aset yang akan dihapuskan.']);

        $inv = Inventaris::findOrFail($data['inventaris_id']);
        if ($data['jumlah'] > $inv->jumlah) {
            return back()->withInput()->with('error', "Jumlah melebihi unit aset yang tercatat ({$inv->jumlah} {$inv->satuan}).");
        }
        $diajukan = Penghapusan::where('inventaris_id', $inv->id)->where('status', 'diajukan')->sum('jumlah');
        if ($diajukan + $data['jumlah'] > $inv->jumlah) {
            return back()->withInput()->with('error', "Aset ini sudah diajukan penghapusan {$diajukan} {$inv->satuan} dan masih menunggu persetujuan.");
        }

        $p = DB::transaction(function () use ($request, $data, $inv) {
            $p = Penghapusan::create(collect($data)->except('foto')->all() + [
                'nomor' => nomor_dokumen(Penghapusan::class, 'HPS'),
                'nilai_buku' => $data['nilai_buku'] ?? $inv->nilai_buku_satuan * $data['jumlah'],
                'status' => 'diajukan', 'user_id' => auth()->id(),
            ]);
            foreach ($request->file('foto', []) as $f) {
                Dokumentasi::simpan($f, ['jenis' => 'kondisi', 'penghapusan_id' => $p->id, 'inventaris_id' => $inv->id, 'judul' => 'Bukti kondisi ' . $p->nomor]);
            }
            return $p;
        });

        return redirect()->route('penghapusan.show', $p)->with('success', "Pengajuan penghapusan {$p->nomor} terkirim dan menunggu persetujuan Kepala Sekolah.");
    }

    public function show(Penghapusan $penghapusan)
    {
        $penghapusan->load(['inventaris.kategori', 'inventaris.ruangan', 'asetDihapus', 'beritaAcara', 'dokumentasi', 'penyetuju', 'user']);
        return view('penghapusan.show', ['item' => $penghapusan, 'pertimbangan' => $this->pertimbangan($penghapusan)]);
    }

    public function destroy(Penghapusan $penghapusan)
    {
        abort_if($penghapusan->status === 'disetujui', 422, 'Penghapusan yang sudah disetujui tidak dapat dibatalkan.');
        $penghapusan->dokumentasi()->get()->each->delete();
        $penghapusan->delete();
        return redirect()->route('penghapusan.index')->with('success', 'Pengajuan penghapusan dibatalkan.');
    }

    /* ===================== Persetujuan Penghapusan ===================== */
    public function persetujuan(Request $request)
    {
        $items = Penghapusan::with(['inventaris.kategori', 'inventaris.ruangan', 'dokumentasi'])->where('status', 'diajukan')
            ->when($request->q, fn ($q, $s) => $this->cari($q, $s))->orderBy('tanggal')->get()
            ->each(fn ($p) => $p->setAttribute('pertimbangan', $this->pertimbangan($p)));
        $riwayat = Penghapusan::with(['inventaris', 'penyetuju', 'beritaAcara'])->whereNotNull('disetujui_pada')->latest('disetujui_pada')->take(8)->get();
        return view('penghapusan.persetujuan', compact('items', 'riwayat'));
    }

    public function setujui(Request $request, Penghapusan $penghapusan)
    {
        abort_unless($penghapusan->status === 'diajukan', 422, 'Status tidak valid.');
        $ba = $penghapusan->setujui($request->user(), $request->input('catatan'));
        return redirect()->route('berita-acara.show', $ba)->with('success', "Penghapusan disetujui. Aset diarsipkan dan {$ba->nomor} diterbitkan.");
    }

    public function tolak(Request $request, Penghapusan $penghapusan)
    {
        abort_unless($penghapusan->status === 'diajukan', 422, 'Status tidak valid.');
        $request->validate(['catatan' => 'required|string|max:255'], ['catatan.required' => 'Alasan penolakan wajib diisi.']);
        $penghapusan->update(['status' => 'ditolak', 'disetujui_oleh' => auth()->id(), 'disetujui_pada' => now(), 'catatan_persetujuan' => $request->catatan]);
        return back()->with('success', "Pengajuan {$penghapusan->nomor} ditolak.");
    }

    /* ===================== Rekap & Laporan Mutasi ===================== */
    public function rekap(Request $request)
    {
        $dari = $request->filled('dari') ? Carbon::parse($request->dari) : now()->startOfYear();
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : now()->endOfYear();
        [$d, $s] = [$dari->toDateString(), $sampai->toDateString()];

        $hapus = Penghapusan::with(['inventaris.kategori', 'beritaAcara'])->where('status', 'disetujui')
            ->whereBetween(DB::raw('DATE(disetujui_pada)'), [$d, $s])->orderBy('disetujui_pada')->get();
        $mutasi = MutasiAset::with(['inventaris', 'ruanganAsal', 'ruanganTujuan', 'beritaAcara'])->where('status', 'selesai')
            ->whereBetween('tanggal_pelaksanaan', [$d, $s])->orderBy('tanggal_pelaksanaan')->get();

        if ($request->export === 'csv') {
            return response()->streamDownload(function () use ($hapus, $mutasi) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Jenis', 'Nomor', 'Tanggal', 'Kode Aset', 'Nama Aset', 'Jumlah', 'Dari', 'Ke / Metode', 'Alasan', 'Nilai Buku', 'No. BA'], ';');
                foreach ($hapus as $p) {
                    fputcsv($out, ['Penghapusan', $p->nomor, $p->disetujui_pada->format('d-m-Y'), $p->inventaris?->kode, $p->inventaris?->nama, $p->jumlah,
                        $p->beritaAcara?->data['ruangan'] ?? '', $p->metode_label, $p->alasan_label, $p->nilai_buku, $p->beritaAcara?->nomor], ';');
                }
                foreach ($mutasi as $m) {
                    fputcsv($out, ['Mutasi', $m->nomor, $m->tanggal_pelaksanaan->format('d-m-Y'), $m->inventaris?->kode, $m->inventaris?->nama, $m->jumlah,
                        $m->asal, $m->tujuan, $m->alasan, $m->beritaAcara?->data['nilai_buku'] ?? '', $m->beritaAcara?->nomor], ';');
                }
                fclose($out);
            }, 'rekap-penghapusan-mutasi.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $ringkas = [
            'hapus_jumlah' => $hapus->count(), 'hapus_unit' => $hapus->sum('jumlah'), 'hapus_nilai' => $hapus->sum('nilai_buku'),
            'mutasi_jumlah' => $mutasi->count(), 'mutasi_unit' => $mutasi->sum('jumlah'),
            'mutasi_keluar' => $mutasi->where('jenis', 'antar_unit')->count(),
            'ba' => BeritaAcara::whereBetween('tanggal', [$d, $s])->count(),
        ];
        $perAlasan = $hapus->groupBy('alasan')->map(fn ($g, $k) => ['label' => Penghapusan::ALASAN[$k] ?? $k, 'jumlah' => $g->count(), 'unit' => $g->sum('jumlah'), 'nilai' => $g->sum('nilai_buku')]);
        $perKategori = $hapus->groupBy(fn ($p) => $p->inventaris?->kategori?->nama ?? '-')->map(fn ($g) => ['unit' => $g->sum('jumlah'), 'nilai' => $g->sum('nilai_buku')]);
        $perRuangan = $mutasi->where('jenis', 'antar_ruang')->groupBy('ruangan_tujuan_id')
            ->map(fn ($g) => ['nama' => $g->first()->tujuan, 'masuk' => $g->sum('jumlah')]);

        return view('penghapusan.rekap', compact('hapus', 'mutasi', 'ringkas', 'perAlasan', 'perKategori', 'perRuangan', 'dari', 'sampai')
            + ['cetak' => $request->boolean('cetak')]);
    }

    /* ===================== Helper ===================== */
    private function cari($q, string $s)
    {
        return $q->where(fn ($w) => $w->where('nomor', 'like', "%$s%")->orWhere('pengaju', 'like', "%$s%")->orWhere('keterangan', 'like', "%$s%")
            ->orWhereHas('inventaris', fn ($i) => $i->withTrashed()->where('nama', 'like', "%$s%")->orWhere('kode', 'like', "%$s%")));
    }

    /** Bahan pertimbangan persetujuan: umur pakai, kondisi, biaya perbaikan yang sudah dikeluarkan. */
    private function pertimbangan(Penghapusan $p): array
    {
        $inv = $p->inventaris;
        $pml = $inv ? Pemeliharaan::where('inventaris_id', $inv->id)->get(['status', 'biaya']) : collect();
        return [
            'umur_pakai' => $inv?->tahun_perolehan ? now()->year - $inv->tahun_perolehan : null,
            'umur_ekonomis' => $inv?->umur_ekonomis,
            'perbaikan' => $pml->count(),
            'biaya_perbaikan' => $pml->sum('biaya'),
            'harga_perolehan' => $inv ? (float) $inv->harga * $p->jumlah : 0,
        ];
    }
}
