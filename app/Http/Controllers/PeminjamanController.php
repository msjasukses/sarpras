<?php

namespace App\Http\Controllers;

use App\Models\Inventaris;
use App\Models\Pemeliharaan;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PeminjamanController extends Controller
{
    /* ===================== Data Peminjaman Aktif ===================== */
    public function index(Request $request)
    {
        // Status lama (?status=diajukan) diarahkan ke tab yang sesuai
        if ($request->status === 'diajukan') {
            return redirect()->route('peminjaman.persetujuan');
        }
        if (in_array($request->status, ['dikembalikan', 'ditolak', 'dibatalkan'])) {
            return redirect()->route('peminjaman.riwayat', ['status' => $request->status]);
        }

        $items = Peminjaman::with(['ruangan', 'detail.inventaris'])
            ->whereIn('status', Peminjaman::STATUS_AKTIF)
            ->when($request->q, fn ($q, $s) => $this->cari($q, $s))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->status === 'terlambat', fn ($q) => $q->terlambat())
            ->when(in_array($request->status, Peminjaman::STATUS_AKTIF), fn ($q) => $q->where('status', $request->status))
            // Yang terlambat paling atas, lalu yang sedang dipinjam, lalu yang terjadwal
            ->orderByRaw("CASE WHEN status = 'dipinjam' AND selesai < ? THEN 0 WHEN status = 'dipinjam' THEN 1 ELSE 2 END", [now()])
            ->orderBy('selesai')->paginate(10)->withQueryString();

        return view('peminjaman.index', compact('items'));
    }

    /* ===================== Persetujuan Peminjaman ===================== */
    public function persetujuan(Request $request)
    {
        $items = Peminjaman::with(['ruangan', 'detail.inventaris.ruangan', 'user'])->where('status', 'diajukan')
            ->when($request->q, fn ($q, $s) => $this->cari($q, $s))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->orderBy('mulai')->get()
            ->each(fn ($p) => $p->kendala = $this->kendala($p));

        $riwayat = Peminjaman::with(['penyetuju', 'ruangan', 'detail.inventaris'])->whereNotNull('disetujui_pada')
            ->latest('disetujui_pada')->take(8)->get();

        return view('peminjaman.persetujuan', compact('items', 'riwayat'));
    }

    /* ===================== Riwayat Peminjaman ===================== */
    public function riwayat(Request $request)
    {
        $query = Peminjaman::with(['ruangan', 'detail.inventaris'])
            ->whereIn('status', ['dikembalikan', 'ditolak', 'dibatalkan'])
            ->when($request->q, fn ($q, $s) => $this->cari($q, $s))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->kategori_peminjam, fn ($q, $v) => $q->where('kategori_peminjam', $v))
            ->when($request->dari, fn ($q, $v) => $q->whereDate('mulai', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->whereDate('mulai', '<=', $v))
            ->when($request->ketepatan === 'terlambat', fn ($q) => $q->where('status', 'dikembalikan')->whereColumn('dikembalikan_pada', '>', 'selesai'))
            ->when($request->ketepatan === 'tepat', fn ($q) => $q->where('status', 'dikembalikan')->whereColumn('dikembalikan_pada', '<=', 'selesai'));

        $semua = (clone $query)->get(['id', 'status', 'selesai', 'dikembalikan_pada']);
        $kembali = $semua->where('status', 'dikembalikan');
        $ringkas = [
            'total' => $semua->count(),
            'dikembalikan' => $kembali->count(),
            'terlambat' => $kembali->filter(fn ($p) => $p->dikembalikan_pada?->gt($p->selesai))->count(),
            'ditolak' => $semua->whereIn('status', ['ditolak', 'dibatalkan'])->count(),
        ];
        $ringkas['tepat_persen'] = $ringkas['dikembalikan'] ? round(($ringkas['dikembalikan'] - $ringkas['terlambat']) / $ringkas['dikembalikan'] * 100) : null;

        $items = $query->latest('mulai')->latest('id')->paginate(15)->withQueryString();
        return view('peminjaman.riwayat', compact('items', 'ringkas'));
    }

    /** Detail riwayat per aset atau per peminjam. */
    public function riwayatDetail(Request $request)
    {
        $inventaris = Inventaris::orderBy('nama')->get(['id', 'kode', 'nama']);
        $peminjamList = Peminjaman::select('peminjam')->distinct()->orderBy('peminjam')->pluck('peminjam');

        $aset = $request->inventaris_id ? Inventaris::with('kategori', 'ruangan')->find($request->inventaris_id) : null;
        $ruang = $request->ruangan_id ? Ruangan::find($request->ruangan_id) : null;
        $orang = $request->peminjam ?: null;

        $data = null;
        if ($aset || $ruang || $orang) {
            $data = Peminjaman::with(['ruangan', 'detail.inventaris', 'penyetuju'])
                ->when($aset, fn ($q) => $q->whereHas('detail', fn ($d) => $d->where('inventaris_id', $aset->id)))
                ->when($ruang, fn ($q) => $q->where('tipe', 'ruang')->where('ruangan_id', $ruang->id))
                ->when($orang, fn ($q) => $q->where('peminjam', $orang))
                ->latest('mulai')->get();
        }

        $statistik = null;
        if ($data) {
            $kembali = $data->where('status', 'dikembalikan');
            $statistik = [
                'total' => $data->count(),
                'selesai' => $kembali->count(),
                'aktif' => $data->whereIn('status', Peminjaman::STATUS_AKTIF)->count(),
                'jam' => round($kembali->sum(fn ($p) => $p->dipinjam_pada?->diffInMinutes($p->dikembalikan_pada) ?? $p->mulai->diffInMinutes($p->selesai)) / 60, 1),
                'terlambat' => $kembali->filter(fn ($p) => $p->dikembalikan_pada?->gt($p->selesai))->count(),
                'rusak' => $kembali->flatMap->detail->filter(fn ($d) => $d->kondisi_kembali && $d->kondisi_kembali !== 'baik'
                    && (! $aset || $d->inventaris_id === $aset->id))->count(),
                'ditolak' => $data->whereIn('status', ['ditolak', 'dibatalkan'])->count(),
            ];
            $statistik['tepat_persen'] = $statistik['selesai'] ? round(($statistik['selesai'] - $statistik['terlambat']) / $statistik['selesai'] * 100) : null;
        }

        // Saran awal: aset & peminjam paling sering
        $topAset = \App\Models\PeminjamanDetail::selectRaw('inventaris_id, COUNT(*) as kali')->groupBy('inventaris_id')
            ->orderByDesc('kali')->take(6)->with('inventaris')->get();
        $topPeminjam = Peminjaman::selectRaw('peminjam, kategori_peminjam, COUNT(*) as kali')->groupBy('peminjam', 'kategori_peminjam')
            ->orderByDesc('kali')->take(6)->get();

        return view('peminjaman.riwayat-detail', compact('inventaris', 'peminjamList', 'aset', 'ruang', 'orang', 'data', 'statistik', 'topAset', 'topPeminjam')
            + ['ruanganList' => Ruangan::orderBy('nama')->get()]);
    }

    /* ===================== Jadwal & Booking Ruangan ===================== */
    public function booking(Request $request)
    {
        $tanggal = $request->filled('tanggal') ? Carbon::parse($request->tanggal)->startOfDay() : today();
        $awalMinggu = $tanggal->copy()->startOfWeek();

        $ruangan = Ruangan::when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))->orderBy('jenis')->orderBy('kode')->get();
        $booking = Peminjaman::where('tipe', 'ruang')->whereIn('status', ['diajukan', 'disetujui', 'dipinjam'])
            ->where('mulai', '<', $tanggal->copy()->endOfDay())->where('selesai', '>', $tanggal)
            ->orderBy('mulai')->get()->groupBy('ruangan_id');

        // Jumlah booking per hari dalam minggu ini (untuk strip tanggal)
        $perHari = Peminjaman::where('tipe', 'ruang')->whereIn('status', ['diajukan', 'disetujui', 'dipinjam'])
            ->whereBetween('mulai', [$awalMinggu, $awalMinggu->copy()->endOfWeek()])->get(['mulai'])
            ->groupBy(fn ($p) => $p->mulai->toDateString())->map->count();

        $mingguIni = Peminjaman::with('ruangan')->where('tipe', 'ruang')->whereIn('status', ['diajukan', 'disetujui', 'dipinjam'])
            ->whereBetween('mulai', [$awalMinggu, $awalMinggu->copy()->endOfWeek()])->orderBy('mulai')->get();

        return view('peminjaman.booking', compact('tanggal', 'awalMinggu', 'ruangan', 'booking', 'perHari', 'mingguIni') + ['jamAwal' => 6, 'jamAkhir' => 18]);
    }

    private function cari($q, string $s)
    {
        return $q->where(fn ($w) => $w->where('nomor', 'like', "%$s%")->orWhere('peminjam', 'like', "%$s%")->orWhere('keperluan', 'like', "%$s%")
            ->orWhere('unit', 'like', "%$s%")->orWhereHas('detail.inventaris', fn ($i) => $i->where('nama', 'like', "%$s%"))
            ->orWhereHas('ruangan', fn ($r) => $r->where('nama', 'like', "%$s%")));
    }

    /** Kendala ketersediaan sebuah pengajuan (null bila aman disetujui). */
    public function kendala(Peminjaman $p): ?string
    {
        $p->loadMissing('detail');
        return $this->cekKetersediaan([
            'tipe' => $p->tipe, 'ruangan_id' => $p->ruangan_id,
            'mulai' => $p->mulai->format('Y-m-d H:i:s'), 'selesai' => $p->selesai->format('Y-m-d H:i:s'),
        ], $p->detail->map->only('inventaris_id', 'jumlah')->all(), $p->id);
    }

    /** Jadwal penggunaan barang & ruang per minggu. */
    public function jadwal(Request $request)
    {
        $awal = ($request->filled('minggu') ? Carbon::parse($request->minggu) : now())->startOfWeek();
        $akhir = $awal->copy()->endOfWeek();

        $data = Peminjaman::with(['ruangan', 'detail.inventaris'])
            ->whereIn('status', ['diajukan', 'disetujui', 'dipinjam'])
            ->where('mulai', '<=', $akhir)->where('selesai', '>=', $awal)
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->ruangan_id, fn ($q, $v) => $q->where('ruangan_id', $v))
            ->orderBy('mulai')->get();

        $hari = collect(range(0, 6))->map(function ($i) use ($awal, $data) {
            $tgl = $awal->copy()->addDays($i);
            return [
                'tanggal' => $tgl,
                'items' => $data->filter(fn ($p) => $p->mulai->lte($tgl->copy()->endOfDay()) && $p->selesai->gte($tgl->copy()->startOfDay())),
            ];
        });

        return view('peminjaman.jadwal', [
            'hari' => $hari, 'awal' => $awal, 'akhir' => $akhir,
            'ruangan' => Ruangan::orderBy('nama')->get(),
        ]);
    }

    public function create(Request $request)
    {
        // Prefill dari halaman booking: ?tanggal=2026-11-26&jam=9
        $mulai = now()->addHour()->startOfHour();
        if ($request->filled('tanggal')) {
            $mulai = Carbon::parse($request->tanggal)->setTime((int) ($request->jam ?: 7), 0);
        }
        $item = new Peminjaman([
            'tipe' => $request->tipe === 'ruang' ? 'ruang' : 'barang',
            'ruangan_id' => $request->ruangan_id,
            'kategori_peminjam' => 'guru',
            'mulai' => $mulai,
            'selesai' => $mulai->copy()->addHours(2),
        ]);
        return view('peminjaman.form', $this->formData($item, $request->inventaris_id ? [['inventaris_id' => $request->inventaris_id, 'jumlah' => 1]] : []));
    }

    public function store(Request $request)
    {
        [$data, $barang] = $this->validated($request);
        if ($pesan = $this->cekKetersediaan($data, $barang)) {
            return back()->withInput()->with('error', $pesan);
        }

        $p = DB::transaction(function () use ($data, $barang) {
            $p = Peminjaman::create($data + ['nomor' => nomor_dokumen(Peminjaman::class, 'PJM'), 'status' => 'diajukan', 'user_id' => auth()->id()]);
            $p->detail()->createMany($barang);
            return $p;
        });

        return redirect()->route('peminjaman.show', $p)->with('success', 'Pengajuan peminjaman tersimpan dan menunggu persetujuan.');
    }

    public function show(Peminjaman $peminjaman)
    {
        $peminjaman->load(['ruangan', 'detail.inventaris.ruangan', 'detail.inventaris.kategori', 'penyetuju', 'user']);
        $lainnya = Peminjaman::with(['ruangan', 'detail.inventaris'])->where('peminjam', $peminjaman->peminjam)
            ->where('id', '!=', $peminjaman->id)->latest('mulai')->take(5)->get();
        // Tiket perbaikan yang dibuat otomatis saat barang kembali rusak
        $perbaikan = Pemeliharaan::where('uraian', 'like', "%{$peminjaman->nomor}%")->get();
        return view('peminjaman.show', ['item' => $peminjaman, 'lainnya' => $lainnya, 'perbaikan' => $perbaikan,
            'kendala' => $peminjaman->status === 'diajukan' ? $this->kendala($peminjaman) : null]);
    }

    public function bukti(Peminjaman $peminjaman)
    {
        return view('peminjaman.bukti', ['item' => $peminjaman->load(['ruangan', 'detail.inventaris', 'penyetuju'])]);
    }

    public function edit(Peminjaman $peminjaman)
    {
        if ($peminjaman->status !== 'diajukan') {
            return redirect()->route('peminjaman.show', $peminjaman)->with('error', 'Hanya pengajuan yang belum diproses yang dapat diubah.');
        }
        $peminjaman->load('detail');
        return view('peminjaman.form', $this->formData($peminjaman, $peminjaman->detail->map->only('inventaris_id', 'jumlah')->all()));
    }

    public function update(Request $request, Peminjaman $peminjaman)
    {
        if ($peminjaman->status !== 'diajukan') {
            return redirect()->route('peminjaman.show', $peminjaman)->with('error', 'Hanya pengajuan yang belum diproses yang dapat diubah.');
        }
        [$data, $barang] = $this->validated($request);
        if ($pesan = $this->cekKetersediaan($data, $barang, $peminjaman->id)) {
            return back()->withInput()->with('error', $pesan);
        }
        DB::transaction(function () use ($peminjaman, $data, $barang) {
            $peminjaman->update($data);
            $peminjaman->detail()->delete();
            $peminjaman->detail()->createMany($barang);
        });
        return redirect()->route('peminjaman.show', $peminjaman)->with('success', 'Pengajuan peminjaman diperbarui.');
    }

    public function destroy(Peminjaman $peminjaman)
    {
        if (in_array($peminjaman->status, Peminjaman::STATUS_AKTIF)) {
            return back()->with('error', 'Peminjaman yang sedang aktif tidak dapat dihapus. Batalkan atau selesaikan terlebih dahulu.');
        }
        $peminjaman->delete();
        return redirect()->route('peminjaman.index')->with('success', 'Data peminjaman dihapus.');
    }

    /* ------------------------- Alur status ------------------------- */

    public function setujui(Request $request, Peminjaman $peminjaman)
    {
        abort_unless($peminjaman->status === 'diajukan', 422, 'Status tidak valid.');
        if ($pesan = $this->kendala($peminjaman)) {
            return back()->with('error', 'Tidak dapat disetujui: ' . $pesan);
        }
        $peminjaman->update([
            'status' => 'disetujui', 'disetujui_oleh' => auth()->id(), 'disetujui_pada' => now(),
            'catatan_persetujuan' => $request->input('catatan'),
        ]);
        return back()->with('success', 'Peminjaman disetujui.');
    }

    public function tolak(Request $request, Peminjaman $peminjaman)
    {
        abort_unless($peminjaman->status === 'diajukan', 422, 'Status tidak valid.');
        $request->validate(['catatan' => 'required|string|max:255'], ['catatan.required' => 'Alasan penolakan wajib diisi.']);
        $peminjaman->update([
            'status' => 'ditolak', 'disetujui_oleh' => auth()->id(), 'disetujui_pada' => now(),
            'catatan_persetujuan' => $request->catatan,
        ]);
        return back()->with('success', 'Peminjaman ditolak.');
    }

    public function serahkan(Peminjaman $peminjaman)
    {
        abort_unless($peminjaman->status === 'disetujui', 422, 'Status tidak valid.');
        $peminjaman->update(['status' => 'dipinjam', 'dipinjam_pada' => now()]);
        return back()->with('success', 'Serah terima dicatat. Status: sedang dipinjam.');
    }

    public function batalkan(Peminjaman $peminjaman)
    {
        abort_unless(in_array($peminjaman->status, ['diajukan', 'disetujui']), 422, 'Status tidak valid.');
        $peminjaman->update(['status' => 'dibatalkan']);
        return back()->with('success', 'Peminjaman dibatalkan.');
    }

    public function kembalikanForm(Peminjaman $peminjaman)
    {
        abort_unless($peminjaman->status === 'dipinjam', 422, 'Status tidak valid.');
        return view('peminjaman.kembali', ['item' => $peminjaman->load('detail.inventaris', 'ruangan')]);
    }

    public function kembalikan(Request $request, Peminjaman $peminjaman)
    {
        abort_unless($peminjaman->status === 'dipinjam', 422, 'Status tidak valid.');
        $request->validate([
            'tanggal' => 'required|date',
            'kondisi' => 'array',
            'kondisi.*' => ['required', Rule::in(array_keys(Inventaris::KONDISI))],
            'keterangan.*' => 'nullable|string|max:255',
            'catatan' => 'nullable|string|max:255',
        ]);

        $jumlahRusak = 0;
        DB::transaction(function () use ($request, $peminjaman, &$jumlahRusak) {
            foreach ($peminjaman->detail()->with('inventaris')->get() as $d) {
                $kondisi = $request->input("kondisi.{$d->id}", 'baik');
                $ket = $request->input("keterangan.{$d->id}");
                $d->update(['kondisi_kembali' => $kondisi, 'keterangan' => $ket]);

                // Barang kembali rusak -> otomatis dibuatkan tiket perbaikan
                if ($kondisi !== 'baik' && $d->inventaris) {
                    $jumlahRusak++;
                    Pemeliharaan::create([
                        'nomor' => nomor_dokumen(Pemeliharaan::class, 'PML'),
                        'jenis' => 'alat_pembelajaran', 'objek' => $d->inventaris->nama,
                        'inventaris_id' => $d->inventaris_id, 'ruangan_id' => $d->inventaris->ruangan_id,
                        'tanggal' => $request->tanggal, 'tipe' => 'perbaikan', 'status' => 'dilaporkan', 'dilaporkan_oleh' => $peminjaman->peminjam . ' (pengembalian)',
                        'prioritas' => $kondisi === 'rusak_berat' ? 'tinggi' : 'sedang',
                        'uraian' => "Kembali dari peminjaman {$peminjaman->nomor} ({$peminjaman->peminjam}) dalam kondisi "
                            . Inventaris::KONDISI[$kondisi] . ($ket ? ": $ket" : ''),
                        'user_id' => auth()->id(),
                    ]);
                }
            }
            $peminjaman->update([
                'status' => 'dikembalikan',
                'dikembalikan_pada' => Carbon::parse($request->tanggal)->setTimeFrom(now()),
                'catatan_pengembalian' => $request->catatan,
            ]);
        });

        $pesan = 'Pengembalian dicatat.' . ($jumlahRusak ? " $jumlahRusak barang rusak otomatis dibuatkan jadwal perbaikan." : '');
        return redirect()->route('peminjaman.show', $peminjaman)->with('success', $pesan);
    }

    /* ------------------------- Helper ------------------------- */

    private function formData(Peminjaman $item, array $barang): array
    {
        return [
            'item' => $item,
            'barang' => old('barang', $barang ?: [['inventaris_id' => '', 'jumlah' => 1]]),
            'inventaris' => Inventaris::with('ruangan')->where('kondisi', '!=', 'rusak_berat')->orderBy('nama')->get(),
            'ruangan' => Ruangan::orderBy('nama')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'tipe' => 'required|in:barang,ruang',
            'ruangan_id' => 'nullable|required_if:tipe,ruang|exists:ruangan,id',
            'peminjam' => 'required|string|max:255',
            'kategori_peminjam' => ['required', Rule::in(array_keys(Peminjaman::KATEGORI_PEMINJAM))],
            'unit' => 'nullable|string|max:255',
            'kontak' => 'nullable|string|max:255',
            'keperluan' => 'required|string',
            'mulai' => 'required|date',
            'selesai' => 'required|date|after:mulai',
        ], ['ruangan_id.required_if' => 'Ruangan wajib dipilih untuk peminjaman ruang.', 'selesai.after' => 'Waktu selesai harus setelah waktu mulai.']);
        // Normalisasi "2026-11-25T10:00" -> "2026-11-25 10:00:00" agar perbandingan jadwal akurat
        $data['mulai'] = Carbon::parse($data['mulai'])->format('Y-m-d H:i:s');
        $data['selesai'] = Carbon::parse($data['selesai'])->format('Y-m-d H:i:s');
        if ($data['tipe'] === 'barang') {
            $data['ruangan_id'] = null;
        }

        $barang = [];
        if ($data['tipe'] === 'barang') {
            $request->validate([
                'barang' => 'required|array|min:1',
                'barang.*.inventaris_id' => 'required|exists:inventaris,id|distinct',
                'barang.*.jumlah' => 'required|integer|min:1',
            ], ['barang.*.inventaris_id.distinct' => 'Barang yang sama dipilih lebih dari sekali.', 'barang.*.inventaris_id.required' => 'Pilih barang pada setiap baris.']);
            $barang = collect($request->barang)->map(fn ($b) => ['inventaris_id' => (int) $b['inventaris_id'], 'jumlah' => (int) $b['jumlah']])->values()->all();
        }
        return [$data, $barang];
    }

    /** Mengembalikan pesan bila ruang/barang tidak tersedia pada rentang waktu tersebut. */
    private function cekKetersediaan(array $data, array $barang, ?int $kecuali = null): ?string
    {
        if ($data['tipe'] === 'ruang') {
            $bentrok = Peminjaman::bentrok($data['mulai'], $data['selesai'], $kecuali)->where('tipe', 'ruang')->where('ruangan_id', $data['ruangan_id'])->first();
            return $bentrok
                ? "Ruang sudah dipakai {$bentrok->peminjam} ({$bentrok->nomor}) pada " . tgl($bentrok->mulai, 'd M H:i') . ' – ' . tgl($bentrok->selesai, 'd M H:i') . '.'
                : null;
        }

        foreach ($barang as $b) {
            $inv = Inventaris::find($b['inventaris_id']);
            if ($inv->kondisi === 'rusak_berat') {
                return "{$inv->nama} dalam kondisi rusak berat dan tidak dapat dipinjam.";
            }
            $tersedia = $inv->jumlah - $inv->jumlahTerpinjam($data['mulai'], $data['selesai'], $kecuali);
            if ($b['jumlah'] > $tersedia) {
                return "{$inv->nama} hanya tersedia {$tersedia} {$inv->satuan} pada waktu tersebut (diminta {$b['jumlah']}).";
            }
        }
        return null;
    }
}
