<?php

namespace App\Http\Controllers;

use App\Models\BarangHabisPakai;
use App\Models\Inventaris;
use App\Models\Kategori;
use App\Models\MutasiStok;
use App\Models\Pemeliharaan;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\RiwayatInventaris;
use App\Models\Ruangan;
use App\Models\StokOpname;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index()
    {
        return view('laporan.index', [
            'kategori' => Kategori::orderBy('nama')->get(),
            'ruangan' => Ruangan::orderBy('nama')->get(),
            'opname' => StokOpname::where('status', 'final')->latest('tanggal')->get(),
        ]);
    }

    /* ===================== 1. LAPORAN INVENTARIS ===================== */
    public function inventaris(Request $request)
    {
        $items = Inventaris::with(['kategori', 'ruangan'])
            ->when($request->kategori_id, fn ($q, $v) => $q->where('kategori_id', $v))
            ->when($request->ruangan_id, fn ($q, $v) => $q->where('ruangan_id', $v))
            ->when($request->kondisi, fn ($q, $v) => $q->where('kondisi', $v))
            ->when($request->tahun, fn ($q, $v) => $q->where('tahun_perolehan', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nama', 'like', "%$s%")->orWhere('kode', 'like', "%$s%")
                ->orWhere('merk', 'like', "%$s%")->orWhere('nomor_seri', 'like', "%$s%")))
            ->orderBy('kode')->get();

        if ($request->export === 'csv') {
            return $this->csv('laporan-inventaris.csv',
                ['No', 'Kode', 'Nama Barang', 'Kategori', 'Golongan', 'Ruangan', 'Merk', 'No. Seri', 'Spesifikasi', 'Tahun', 'Sumber Dana', 'Garansi s.d.', 'Jumlah', 'Satuan', 'Kondisi', 'Harga Satuan', 'Total Nilai'],
                $items->values()->map(fn ($i, $k) => [
                    $k + 1, $i->kode, $i->nama, $i->kategori?->nama, $i->kategori?->golongan, $i->ruangan?->nama, $i->merk, $i->nomor_seri,
                    collect($i->spesifikasi_detail ?? [])->map(fn ($s) => "{$s['nama']}: {$s['nilai']}")->push($i->spesifikasi)->filter()->implode('; '),
                    $i->tahun_perolehan, $i->sumber_dana, $i->garansi_sampai?->format('d-m-Y'), $i->jumlah, $i->satuan, $i->kondisi_label, $i->harga, $i->total_nilai,
                ]));
        }

        $rekapKategori = $items->groupBy(fn ($i) => $i->kategori?->nama ?? '-')->map(fn ($g) => [
            'jenis' => $g->count(),
            'unit' => $g->sum('jumlah'),
            'baik' => $g->where('kondisi', 'baik')->sum('jumlah'),
            'rusak_ringan' => $g->where('kondisi', 'rusak_ringan')->sum('jumlah'),
            'rusak_berat' => $g->where('kondisi', 'rusak_berat')->sum('jumlah'),
            'nilai' => $g->sum(fn ($i) => $i->total_nilai),
        ])->sortKeys();

        $filter = array_filter([
            'Kategori' => $request->kategori_id ? Kategori::find($request->kategori_id)?->nama : null,
            'Ruangan' => $request->ruangan_id ? Ruangan::find($request->ruangan_id)?->nama : null,
            'Kondisi' => Inventaris::KONDISI[$request->kondisi] ?? null,
            'Tahun Perolehan' => $request->tahun,
        ]);

        return view('laporan.inventaris', compact('items', 'rekapKategori', 'filter') + ['cetak' => $request->boolean('cetak')]);
    }

    /* ============ 2. LAPORAN STOK & STOK OPNAME BARANG HABIS PAKAI ============ */
    public function stok(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);

        $barang = BarangHabisPakai::orderBy('kode')->get();
        $mutasiPeriode = MutasiStok::whereBetween('tanggal', [$dari, $sampai])
            ->selectRaw("barang_id,
                SUM(CASE WHEN jenis='masuk' THEN jumlah ELSE 0 END) as masuk,
                SUM(CASE WHEN jenis='keluar' THEN -jumlah ELSE 0 END) as keluar,
                SUM(CASE WHEN jenis='penyesuaian' THEN jumlah ELSE 0 END) as penyesuaian,
                SUM(jumlah) as total")
            ->groupBy('barang_id')->get()->keyBy('barang_id');
        $mutasiSetelahAwal = MutasiStok::where('tanggal', '>=', $dari)
            ->selectRaw('barang_id, SUM(jumlah) as total')->groupBy('barang_id')->pluck('total', 'barang_id');

        $rows = $barang->map(function ($b) use ($mutasiPeriode, $mutasiSetelahAwal) {
            $m = $mutasiPeriode[$b->id] ?? null;
            $awal = $b->stok - (int) ($mutasiSetelahAwal[$b->id] ?? 0);
            $akhir = $awal + (int) ($m->total ?? 0);
            return (object) [
                'kode' => $b->kode, 'nama' => $b->nama, 'satuan' => $b->satuan,
                'awal' => $awal,
                'masuk' => (int) ($m->masuk ?? 0),
                'keluar' => (int) ($m->keluar ?? 0),
                'penyesuaian' => (int) ($m->penyesuaian ?? 0),
                'akhir' => $akhir,
                'minimum' => $b->stok_minimum,
                'nilai' => $akhir * (float) $b->harga_satuan,
            ];
        });

        if ($request->export === 'csv') {
            return $this->csv('laporan-stok-bhp.csv',
                ['No', 'Kode', 'Nama Barang', 'Satuan', 'Stok Awal', 'Masuk', 'Keluar', 'Penyesuaian Opname', 'Stok Akhir', 'Stok Minimum', 'Nilai Persediaan'],
                $rows->values()->map(fn ($r, $k) => [$k + 1, $r->kode, $r->nama, $r->satuan, $r->awal, $r->masuk, $r->keluar, $r->penyesuaian, $r->akhir, $r->minimum, $r->nilai]));
        }

        $opname = StokOpname::where('status', 'final')->whereBetween('tanggal', [$dari, $sampai])
            ->withCount('detail')->withSum('detail as total_selisih', 'selisih')->orderBy('tanggal')->get();

        return view('laporan.stok', compact('rows', 'opname', 'dari', 'sampai') + ['cetak' => $request->boolean('cetak')]);
    }

    /** Berita acara / laporan detail satu kegiatan stok opname */
    public function opname(Request $request, StokOpname $opname)
    {
        $opname->load('detail.barang');

        if ($request->export === 'csv') {
            return $this->csv('laporan-' . $opname->nomor . '.csv',
                ['No', 'Kode', 'Nama Barang', 'Satuan', 'Stok Sistem', 'Stok Fisik', 'Selisih', 'Keterangan'],
                $opname->detail->values()->map(fn ($d, $k) => [$k + 1, $d->barang?->kode, $d->barang?->nama, $d->barang?->satuan, $d->stok_sistem, $d->stok_fisik, $d->selisih, $d->keterangan]));
        }

        return view('laporan.opname', ['item' => $opname, 'cetak' => $request->boolean('cetak')]);
    }

    /* ===================== 3. LAPORAN PEMELIHARAAN ===================== */
    public function pemeliharaan(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);

        $items = Pemeliharaan::with(['ruangan', 'inventaris'])
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->orderBy('tanggal')->get();

        if ($request->export === 'csv') {
            return $this->csv('laporan-pemeliharaan.csv',
                ['No', 'Nomor', 'Tanggal', 'Jenis', 'Objek', 'Ruangan', 'Tipe', 'Uraian', 'Tindakan', 'Pelaksana', 'Status', 'Tgl Selesai', 'Biaya'],
                $items->values()->map(fn ($i, $k) => [
                    $k + 1, $i->nomor, $i->tanggal->format('d-m-Y'), $i->jenis_label, $i->objek, $i->ruangan?->nama, $i->tipe_label,
                    $i->uraian, $i->tindakan, $i->pelaksana, $i->status_label, $i->tanggal_selesai?->format('d-m-Y'), $i->biaya,
                ]));
        }

        $rekap = collect(Pemeliharaan::JENIS)->map(function ($label, $key) use ($items) {
            $g = $items->where('jenis', $key);
            return [
                'label' => $label,
                'total' => $g->count(),
                'dijadwalkan' => $g->whereIn('status', ['dilaporkan', 'dijadwalkan'])->count(),
                'proses' => $g->where('status', 'proses')->count(),
                'selesai' => $g->where('status', 'selesai')->count(),
                'biaya' => $g->sum('biaya'),
            ];
        });

        $filter = array_filter([
            'Jenis' => Pemeliharaan::JENIS[$request->jenis] ?? null,
            'Status' => Pemeliharaan::STATUS[$request->status] ?? null,
            'Tipe' => Pemeliharaan::TIPE[$request->tipe] ?? null,
        ]);

        return view('laporan.pemeliharaan', compact('items', 'rekap', 'dari', 'sampai', 'filter') + ['cetak' => $request->boolean('cetak')]);
    }

    /* ============ 4. KARTU INVENTARIS RUANGAN (KIR) ============ */
    public function kir(Request $request)
    {
        $ruangan = Ruangan::with(['inventaris' => fn ($q) => $q->with('kategori')->orderBy('kode')])
            ->when($request->ruangan_id, fn ($q, $v) => $q->where('id', $v))
            ->orderBy('kode')->get();

        if ($request->export === 'csv') {
            $rows = $ruangan->flatMap(fn ($r) => $r->inventaris->map(fn ($i) => [
                $r->kode, $r->nama, $i->kode, $i->nama, $i->merk, $i->tahun_perolehan, $i->jumlah, $i->satuan,
                $i->kondisi === 'baik' ? $i->jumlah : 0, $i->kondisi === 'rusak_ringan' ? $i->jumlah : 0, $i->kondisi === 'rusak_berat' ? $i->jumlah : 0,
            ]));
            return $this->csv('kartu-inventaris-ruangan.csv',
                ['Kode Ruang', 'Nama Ruang', 'Kode Barang', 'Nama Barang', 'Merk', 'Tahun', 'Jumlah', 'Satuan', 'Baik', 'Rusak Ringan', 'Rusak Berat'], $rows);
        }

        return view('laporan.kir', [
            'data' => $ruangan, 'semuaRuangan' => Ruangan::orderBy('kode')->get(), 'cetak' => $request->boolean('cetak'),
        ]);
    }

    /* ============ 5. RIWAYAT MUTASI ASET ============ */
    public function mutasiAset(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $items = RiwayatInventaris::with(['inventaris', 'ruanganAsal', 'ruanganTujuan', 'user'])
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($request->ruangan_id, fn ($q, $v) => $q->where(fn ($w) => $w->where('ruangan_asal_id', $v)->orWhere('ruangan_tujuan_id', $v)))
            ->orderBy('tanggal')->orderBy('id')->get();

        if ($request->export === 'csv') {
            return $this->csv('laporan-mutasi-aset.csv',
                ['No', 'Tanggal', 'Kode', 'Nama Aset', 'Jenis Mutasi', 'Ruang Asal', 'Ruang Tujuan', 'Kondisi Asal', 'Kondisi Tujuan', 'Jumlah', 'Keterangan', 'Petugas'],
                $items->values()->map(fn ($r, $k) => [
                    $k + 1, $r->tanggal->format('d-m-Y'), $r->inventaris?->kode, $r->inventaris?->nama, $r->jenis_label,
                    $r->ruanganAsal?->nama, $r->ruanganTujuan?->nama, Inventaris::KONDISI[$r->kondisi_asal] ?? '',
                    Inventaris::KONDISI[$r->kondisi_tujuan] ?? '', $r->jumlah, $r->keterangan, $r->user?->name,
                ]));
        }

        return view('laporan.mutasi', compact('items', 'dari', 'sampai') + ['ruangan' => Ruangan::orderBy('nama')->get(), 'cetak' => $request->boolean('cetak')]);
    }

    /* ============ 6. LAPORAN PEMINJAMAN ============ */
    public function peminjaman(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $items = Peminjaman::with(['ruangan', 'detail.inventaris'])
            ->whereBetween('mulai', [$dari . ' 00:00:00', $sampai . ' 23:59:59'])
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('mulai')->get();

        if ($request->export === 'csv') {
            return $this->csv('laporan-peminjaman.csv',
                ['No', 'Nomor', 'Tipe', 'Peminjam', 'Kategori', 'Kelas/Unit', 'Barang/Ruang', 'Keperluan', 'Mulai', 'Selesai', 'Dikembalikan', 'Status'],
                $items->values()->map(fn ($p, $k) => [
                    $k + 1, $p->nomor, Peminjaman::TIPE[$p->tipe], $p->peminjam, Peminjaman::KATEGORI_PEMINJAM[$p->kategori_peminjam] ?? '',
                    $p->unit, $p->objek, $p->keperluan, $p->mulai->format('d-m-Y H:i'), $p->selesai->format('d-m-Y H:i'),
                    $p->dikembalikan_pada?->format('d-m-Y H:i'), $p->status_label,
                ]));
        }

        $kembali = $items->where('status', 'dikembalikan');
        $ringkas = [
            'total' => $items->count(),
            'barang' => $items->where('tipe', 'barang')->count(),
            'ruang' => $items->where('tipe', 'ruang')->count(),
            'status' => collect(Peminjaman::STATUS)->map(fn ($l, $k) => $items->where('status', $k)->count()),
            'terlambat_aktif' => $items->filter->terlambat->count(),
            'tepat_waktu' => $kembali->count() ? round($kembali->filter(fn ($p) => $p->dikembalikan_pada->lte($p->selesai))->count() / $kembali->count() * 100) : null,
        ];
        $aktif = $items->whereNotIn('status', ['ditolak', 'dibatalkan']);
        $topBarang = $aktif->flatMap->detail->groupBy('inventaris_id')
            ->map(fn ($g) => ['nama' => $g->first()->inventaris?->nama, 'kali' => $g->count(), 'unit' => $g->sum('jumlah')])
            ->sortByDesc('kali')->take(10);
        $topRuang = $aktif->where('tipe', 'ruang')->groupBy('ruangan_id')
            ->map(fn ($g) => ['nama' => $g->first()->ruangan?->nama, 'kali' => $g->count(), 'jam' => round($g->sum(fn ($p) => $p->mulai->diffInMinutes($p->selesai)) / 60, 1)])
            ->sortByDesc('kali')->take(10);

        return view('laporan.peminjaman', compact('items', 'ringkas', 'topBarang', 'topRuang', 'dari', 'sampai') + ['cetak' => $request->boolean('cetak')]);
    }

    /* ============ 7. LAPORAN PENGADAAN ============ */
    public function pengadaan(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $items = Pengadaan::with(['detail', 'penerimaan.detail'])
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('tanggal')->get()
            ->each(function ($p) {
                $p->realisasi = $p->penerimaan->flatMap->detail->sum(fn ($d) => $d->jumlah * $d->harga_satuan);
            });

        if ($request->export === 'csv') {
            return $this->csv('laporan-pengadaan.csv',
                ['No', 'Nomor', 'Tanggal', 'Perihal', 'Pengaju', 'Sumber Dana', 'Jumlah Item', 'Estimasi', 'Realisasi', 'Status'],
                $items->values()->map(fn ($p, $k) => [
                    $k + 1, $p->nomor, $p->tanggal->format('d-m-Y'), $p->judul, $p->pengaju, $p->sumber_dana,
                    $p->detail->count(), $p->total_estimasi, $p->realisasi, $p->status_label,
                ]));
        }

        $rekap = collect(Pengadaan::STATUS)->map(fn ($l, $k) => [
            'label' => $l, 'jumlah' => $items->where('status', $k)->count(),
            'estimasi' => $items->where('status', $k)->sum('total_estimasi'), 'realisasi' => $items->where('status', $k)->sum('realisasi'),
        ]);
        $perDana = $items->whereNotIn('status', ['ditolak'])->groupBy(fn ($p) => $p->sumber_dana ?: '-')
            ->map(fn ($g) => ['jumlah' => $g->count(), 'estimasi' => $g->sum('total_estimasi'), 'realisasi' => $g->sum('realisasi')]);

        return view('laporan.pengadaan', compact('items', 'rekap', 'perDana', 'dari', 'sampai') + ['cetak' => $request->boolean('cetak')]);
    }

    /* ============ 8. REKAP SARPRAS UNTUK EVALUASI & AKREDITASI ============ */
    public function akreditasi(Request $request)
    {
        $tahun = (int) ($request->tahun ?: now()->year);
        $inv = Inventaris::with(['kategori', 'ruangan'])->get();

        $persenBaik = fn ($c) => ($t = $c->sum('jumlah')) ? round($c->where('kondisi', 'baik')->sum('jumlah') / $t * 100, 1) : 0;
        $kondisiRow = fn ($c) => [
            'unit' => $c->sum('jumlah'),
            'baik' => $c->where('kondisi', 'baik')->sum('jumlah'),
            'rusak_ringan' => $c->where('kondisi', 'rusak_ringan')->sum('jumlah'),
            'rusak_berat' => $c->where('kondisi', 'rusak_berat')->sum('jumlah'),
            'persen' => $persenBaik($c),
            'nilai' => $c->sum(fn ($i) => $i->total_nilai),
        ];

        $ruangPerJenis = collect(Ruangan::JENIS)->map(fn ($l, $k) => ['label' => $l, 'jumlah' => Ruangan::where('jenis', $k)->count()]);
        $perKategori = $inv->groupBy(fn ($i) => $i->kategori?->nama ?? '-')->map($kondisiRow)->sortKeys();
        $perRuangan = Ruangan::orderBy('kode')->get()->map(fn ($r) => ['ruang' => $r] + $kondisiRow($inv->where('ruangan_id', $r->id)));

        $pml = Pemeliharaan::whereYear('tanggal', $tahun)->get();
        $pemeliharaan = collect(Pemeliharaan::JENIS)->map(fn ($l, $k) => [
            'label' => $l,
            'rutin' => $pml->where('jenis', $k)->where('tipe', 'rutin')->count(),
            'perbaikan' => $pml->where('jenis', $k)->where('tipe', 'perbaikan')->count(),
            'selesai' => $pml->where('jenis', $k)->where('status', 'selesai')->count(),
            'total' => $pml->where('jenis', $k)->count(),
            'biaya' => $pml->where('jenis', $k)->sum('biaya'),
        ]);

        $pjm = Peminjaman::whereYear('mulai', $tahun)->get();
        $kembali = $pjm->where('status', 'dikembalikan');
        $peminjaman = [
            'total' => $pjm->count(),
            'barang' => $pjm->where('tipe', 'barang')->count(),
            'ruang' => $pjm->where('tipe', 'ruang')->count(),
            'disetujui' => $pjm->whereNotIn('status', ['diajukan', 'ditolak', 'dibatalkan'])->count(),
            'ditolak' => $pjm->where('status', 'ditolak')->count(),
            'tepat_waktu' => $kembali->count() ? round($kembali->filter(fn ($p) => $p->dikembalikan_pada->lte($p->selesai))->count() / $kembali->count() * 100, 1) : null,
        ];

        $pgd = Pengadaan::with(['detail', 'penerimaan.detail'])->whereYear('tanggal', $tahun)->get();
        $pengadaan = [
            'total' => $pgd->count(),
            'disetujui' => $pgd->whereIn('status', ['disetujui', 'sebagian', 'selesai'])->count(),
            'selesai' => $pgd->where('status', 'selesai')->count(),
            'estimasi' => $pgd->whereNotIn('status', ['ditolak'])->sum('total_estimasi'),
            'realisasi' => $pgd->flatMap->penerimaan->flatMap->detail->sum(fn ($d) => $d->jumlah * $d->harga_satuan),
        ];

        $persediaan = [
            'jenis' => BarangHabisPakai::count(),
            'menipis' => BarangHabisPakai::whereColumn('stok', '<=', 'stok_minimum')->count(),
            'nilai' => (float) BarangHabisPakai::selectRaw('COALESCE(SUM(stok * harga_satuan),0) t')->value('t'),
            'opname' => StokOpname::where('status', 'final')->whereYear('tanggal', $tahun)->count(),
        ];

        $total = $kondisiRow($inv);

        return view('laporan.akreditasi', compact('tahun', 'ruangPerJenis', 'perKategori', 'perRuangan', 'pemeliharaan', 'peminjaman', 'pengadaan', 'persediaan', 'total')
            + ['cetak' => $request->boolean('cetak')]);
    }

    /* ===================== Helper ===================== */
    private function periode(Request $request): array
    {
        $dari = $request->filled('dari') ? Carbon::parse($request->dari)->startOfDay() : now()->startOfMonth();
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai)->endOfDay() : now()->endOfMonth();
        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai->copy()->startOfDay(), $dari->copy()->endOfDay()];
        }
        return [$dari->toDateString(), $sampai->toDateString()];
    }

    private function csv(string $filename, array $header, $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar terbaca benar di Excel
            fputcsv($out, $header, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
