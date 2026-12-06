<?php

namespace App\Http\Controllers;

use App\Models\Dokumentasi;
use App\Models\Inventaris;
use App\Models\Pemeliharaan;
use App\Models\RiwayatInventaris;
use App\Models\Ruangan;
use App\Models\Teknisi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PemeliharaanController extends Controller
{
    /* ===================== Pencatatan Kerusakan (aktif) ===================== */
    public function index(Request $request)
    {
        $query = Pemeliharaan::with(['ruangan', 'inventaris.kategori', 'teknisi'])
            ->where('tipe', 'perbaikan')
            ->when($request->status, fn ($q, $v) => $q->where('status', $v), fn ($q) => $q->whereIn('status', Pemeliharaan::STATUS_AKTIF))
            ->when($request->q, fn ($q, $s) => $this->cari($q, $s))
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($request->prioritas, fn ($q, $v) => $q->where('prioritas', $v));

        if ($request->export === 'csv') {
            return $this->csv('laporan-kerusakan.csv', $query->orderBy('tanggal')->get());
        }

        $items = $query->urutPrioritas()->latest('tanggal')->latest('id')->paginate(10)->withQueryString();
        return view('pemeliharaan.index', compact('items'));
    }

    public function create(Request $request)
    {
        $tipe = $request->tipe === 'rutin' ? 'rutin' : 'perbaikan';
        $jenis = array_key_exists($request->jenis, Pemeliharaan::JENIS) ? $request->jenis : 'gedung';
        $item = new Pemeliharaan([
            'jenis' => $jenis, 'tanggal' => now(), 'tipe' => $tipe, 'prioritas' => 'sedang', 'biaya' => 0,
            'status' => $tipe === 'rutin' ? 'dijadwalkan' : 'dilaporkan',
            'dilaporkan_oleh' => $tipe === 'perbaikan' ? auth()->user()->name : null,
        ]);
        if ($inv = Inventaris::find($request->inventaris_id)) {
            $item->fill(['jenis' => 'alat_pembelajaran', 'inventaris_id' => $inv->id, 'objek' => $inv->nama, 'ruangan_id' => $inv->ruangan_id]);
        }
        if ($ru = Ruangan::find($request->ruangan_id)) {
            $item->fill(['ruangan_id' => $ru->id, 'objek' => $item->objek ?? $ru->nama]);
        }
        return view('pemeliharaan.form', $this->formData($item));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $p = DB::transaction(function () use ($request, $data) {
            $p = Pemeliharaan::create($data + ['nomor' => $this->nextNomor(), 'user_id' => auth()->id()]);
            $this->simpanFoto($request, $p);
            $this->ubahKondisiAset($p, $request->input('kondisi_aset'), 'Dilaporkan rusak: ' . $p->nomor);
            return $p;
        });
        $lanjut = $this->jadwalkanBerikutnya($p);
        return redirect()->route($p->tipe === 'rutin' ? 'pemeliharaan.jadwal' : 'pemeliharaan.index')
            ->with('success', ($p->tipe === 'rutin' ? 'Jadwal pemeliharaan disimpan.' : "Laporan kerusakan {$p->nomor} tercatat.") . $lanjut);
    }

    public function show(Pemeliharaan $pemeliharaan)
    {
        $pemeliharaan->load(['ruangan', 'inventaris.kategori', 'user', 'lanjutan', 'teknisi', 'dokumentasi']);
        $sebelumnya = $pemeliharaan->inventaris_id
            ? Pemeliharaan::where('inventaris_id', $pemeliharaan->inventaris_id)->where('id', '!=', $pemeliharaan->id)->latest('tanggal')->take(5)->get()
            : collect();
        return view('pemeliharaan.show', [
            'item' => $pemeliharaan, 'sebelumnya' => $sebelumnya,
            'teknisi' => Teknisi::where('aktif', true)->denganBeban()->orderBy('nama')->get(),
        ]);
    }

    public function edit(Pemeliharaan $pemeliharaan)
    {
        return view('pemeliharaan.form', $this->formData($pemeliharaan));
    }

    public function update(Request $request, Pemeliharaan $pemeliharaan)
    {
        $statusLama = $pemeliharaan->status;
        DB::transaction(function () use ($request, $pemeliharaan, $statusLama) {
            $data = $this->validated($request);
            if ($data['status'] === 'proses' && ! $pemeliharaan->mulai_dikerjakan) {
                $data['mulai_dikerjakan'] = now();
            }
            $pemeliharaan->update($data);
            $this->simpanFoto($request, $pemeliharaan);
            if ($statusLama !== 'selesai' && $pemeliharaan->status === 'selesai') {
                $this->ubahKondisiAset($pemeliharaan, $pemeliharaan->kondisi_setelah, "Selesai {$pemeliharaan->tipe_label}: {$pemeliharaan->nomor}");
            }
        });
        $lanjut = $this->jadwalkanBerikutnya($pemeliharaan);
        return redirect()->route('pemeliharaan.show', $pemeliharaan)->with('success', 'Data pemeliharaan berhasil diperbarui.' . $lanjut);
    }

    public function destroy(Pemeliharaan $pemeliharaan)
    {
        $pemeliharaan->dokumentasi()->get()->each->delete();
        $pemeliharaan->delete();
        return redirect()->route('pemeliharaan.index')->with('success', 'Data pemeliharaan berhasil dihapus.');
    }

    /* ===================== Jadwal Pemeliharaan Rutin ===================== */
    public function jadwal(Request $request)
    {
        $bulan = $request->filled('bulan') ? Carbon::parse($request->bulan . '-01') : now()->startOfMonth();
        $base = Pemeliharaan::with(['ruangan', 'inventaris', 'teknisi'])->where('tipe', 'rutin')
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($request->q, fn ($q, $s) => $this->cari($q, $s));

        $kalender = (clone $base)->whereBetween('tanggal', [$bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth()])
            ->orderBy('tanggal')->get()->groupBy(fn ($p) => $p->tanggal->toDateString());

        return view('pemeliharaan.jadwal', [
            'bulan' => $bulan,
            'kalender' => $kalender,
            'terlambat' => (clone $base)->where('status', 'dijadwalkan')->whereDate('tanggal', '<', today())->orderBy('tanggal')->get(),
            'mendatang' => (clone $base)->whereIn('status', ['dijadwalkan', 'proses'])->whereDate('tanggal', '>=', today())->orderBy('tanggal')->take(15)->get(),
            'berkala' => Pemeliharaan::where('tipe', 'rutin')->whereNotNull('interval_hari')->whereIn('status', Pemeliharaan::STATUS_AKTIF)->count(),
        ]);
    }

    /* ===================== Manajemen Perbaikan (papan kerja) ===================== */
    public function perbaikan(Request $request)
    {
        $base = Pemeliharaan::with(['ruangan', 'inventaris.kategori', 'teknisi'])->where('tipe', 'perbaikan')
            ->when($request->teknisi_id, fn ($q, $v) => $q->where('teknisi_id', $v))
            ->when($request->q, fn ($q, $s) => $this->cari($q, $s));

        return view('pemeliharaan.perbaikan', [
            'baru' => (clone $base)->whereIn('status', ['dilaporkan', 'dijadwalkan'])->urutPrioritas()->orderBy('tanggal')->get(),
            'proses' => (clone $base)->where('status', 'proses')->urutPrioritas()->orderBy('mulai_dikerjakan')->get(),
            'selesai' => (clone $base)->where('status', 'selesai')->whereDate('tanggal_selesai', '>=', today()->subDays(14))->latest('tanggal_selesai')->get(),
            'teknisi' => Teknisi::where('aktif', true)->denganBeban()->orderBy('nama')->get(),
        ]);
    }

    /** Tugaskan teknisi & mulai pengerjaan. */
    public function tugaskan(Request $request, Pemeliharaan $pemeliharaan)
    {
        abort_if($pemeliharaan->status === 'selesai', 422, 'Pekerjaan sudah selesai.');
        $data = $request->validate(['teknisi_id' => 'required|exists:teknisi,id', 'catatan' => 'nullable|string|max:255'],
            ['teknisi_id.required' => 'Pilih teknisi yang ditugaskan.']);
        $pemeliharaan->update([
            'teknisi_id' => $data['teknisi_id'], 'status' => 'proses',
            'mulai_dikerjakan' => $pemeliharaan->mulai_dikerjakan ?? now(),
            'tindakan' => ! empty($data['catatan']) ? trim(($pemeliharaan->tindakan ? $pemeliharaan->tindakan . "\n" : '') . $data['catatan']) : $pemeliharaan->tindakan,
        ]);
        return back()->with('success', "{$pemeliharaan->nomor} ditugaskan ke " . $pemeliharaan->teknisi->nama . '.');
    }

    /** Selesaikan pekerjaan: catat tindakan, biaya, & kondisi aset setelah diperbaiki. */
    public function selesaikan(Request $request, Pemeliharaan $pemeliharaan)
    {
        abort_if($pemeliharaan->status === 'selesai', 422, 'Pekerjaan sudah selesai.');
        $data = $request->validate([
            'tindakan' => 'required|string',
            'biaya' => 'nullable|numeric|min:0',
            'tanggal_selesai' => 'nullable|date',
            'kondisi_setelah' => ['nullable', Rule::in(array_keys(Inventaris::KONDISI))],
        ], ['tindakan.required' => 'Tuliskan tindakan / hasil perbaikan.']);

        DB::transaction(function () use ($pemeliharaan, $data) {
            $pemeliharaan->update([
                'status' => 'selesai', 'tindakan' => $data['tindakan'], 'biaya' => $data['biaya'] ?? $pemeliharaan->biaya,
                'tanggal_selesai' => $data['tanggal_selesai'] ?? today(), 'kondisi_setelah' => $data['kondisi_setelah'] ?? null,
                'mulai_dikerjakan' => $pemeliharaan->mulai_dikerjakan ?? now(),
            ]);
            $this->ubahKondisiAset($pemeliharaan, $data['kondisi_setelah'] ?? null, "Selesai {$pemeliharaan->tipe_label}: {$pemeliharaan->nomor}");
        });
        $lanjut = $this->jadwalkanBerikutnya($pemeliharaan);
        return back()->with('success', "{$pemeliharaan->nomor} selesai dikerjakan." . $lanjut);
    }

    /* ===================== Riwayat Pemeliharaan ===================== */
    public function riwayat(Request $request)
    {
        $query = Pemeliharaan::with(['ruangan', 'inventaris.kategori', 'teknisi'])->where('status', 'selesai')
            ->when($request->q, fn ($q, $s) => $this->cari($q, $s))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($request->teknisi_id, fn ($q, $v) => $q->where('teknisi_id', $v))
            ->when($request->dari, fn ($q, $v) => $q->whereDate('tanggal_selesai', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->whereDate('tanggal_selesai', '<=', $v));

        if ($request->export === 'csv') {
            return $this->csv('riwayat-pemeliharaan.csv', (clone $query)->orderBy('tanggal_selesai')->get());
        }

        $semua = (clone $query)->get(['id', 'tipe', 'biaya', 'tanggal', 'tanggal_selesai']);
        $ringkas = [
            'total' => $semua->count(),
            'perbaikan' => $semua->where('tipe', 'perbaikan')->count(),
            'rutin' => $semua->where('tipe', 'rutin')->count(),
            'biaya' => $semua->sum('biaya'),
            'rata_hari' => $semua->count() ? round($semua->avg(fn ($p) => $p->tanggal->diffInDays($p->tanggal_selesai)), 1) : null,
        ];
        $items = $query->latest('tanggal_selesai')->latest('id')->paginate(15)->withQueryString();

        return view('pemeliharaan.riwayat', compact('items', 'ringkas') + ['teknisi' => Teknisi::orderBy('nama')->get()]);
    }

    /* ===================== Helper ===================== */
    private function cari($q, string $s)
    {
        return $q->where(fn ($w) => $w->where('objek', 'like', "%$s%")->orWhere('nomor', 'like', "%$s%")->orWhere('uraian', 'like', "%$s%")
            ->orWhere('dilaporkan_oleh', 'like', "%$s%")->orWhereHas('inventaris', fn ($i) => $i->where('kode', 'like', "%$s%"))
            ->orWhereHas('teknisi', fn ($t) => $t->where('nama', 'like', "%$s%")));
    }

    /** Servis rutin berkala yang selesai otomatis dibuatkan jadwal berikutnya. */
    private function jadwalkanBerikutnya(Pemeliharaan $p): string
    {
        if ($p->status !== 'selesai' || $p->tipe !== 'rutin' || ! $p->interval_hari || $p->lanjutan_id) {
            return '';
        }
        $dasar = $p->tanggal_selesai ?? $p->tanggal;
        $baru = Pemeliharaan::create([
            'nomor' => $this->nextNomor(),
            'jenis' => $p->jenis, 'objek' => $p->objek, 'ruangan_id' => $p->ruangan_id, 'inventaris_id' => $p->inventaris_id,
            'tanggal' => $dasar->copy()->addDays($p->interval_hari), 'tipe' => 'rutin', 'interval_hari' => $p->interval_hari,
            'uraian' => $p->uraian, 'pelaksana' => $p->pelaksana, 'teknisi_id' => $p->teknisi_id, 'status' => 'dijadwalkan', 'biaya' => 0,
            'prioritas' => $p->prioritas, 'user_id' => auth()->id(),
        ]);
        $p->update(['lanjutan_id' => $baru->id]);
        return ' Servis berikutnya dijadwalkan ' . tgl($baru->tanggal) . '.';
    }

    /** Ubah kondisi aset terkait (bila dipilih) dan catat ke riwayat aset. */
    private function ubahKondisiAset(Pemeliharaan $p, ?string $kondisi, string $keterangan): void
    {
        $inv = $p->inventaris_id ? Inventaris::find($p->inventaris_id) : null;
        if (! $inv || ! $kondisi || ! array_key_exists($kondisi, Inventaris::KONDISI) || $inv->kondisi === $kondisi) {
            return;
        }
        $lama = $inv->kondisi;
        $inv->update(['kondisi' => $kondisi]);
        RiwayatInventaris::catat($inv, 'kondisi', [
            'ruangan_asal_id' => $inv->ruangan_id, 'ruangan_tujuan_id' => $inv->ruangan_id,
            'kondisi_asal' => $lama, 'kondisi_tujuan' => $kondisi, 'keterangan' => $keterangan,
        ]);
    }

    private function simpanFoto(Request $request, Pemeliharaan $p): void
    {
        foreach ($request->file('foto', []) as $file) {
            Dokumentasi::simpan($file, [
                'jenis' => 'kondisi', 'pemeliharaan_id' => $p->id, 'inventaris_id' => $p->inventaris_id,
                'judul' => ($p->tipe === 'rutin' ? 'Servis ' : 'Kerusakan ') . $p->objek . ' (' . $p->nomor . ')',
            ]);
        }
    }

    private function csv(string $nama, $items)
    {
        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nomor', 'Tgl Lapor/Jadwal', 'Tipe', 'Jenis', 'Objek', 'Kode Aset', 'Ruangan', 'Kerusakan/Kegiatan', 'Dilaporkan Oleh', 'Prioritas', 'Teknisi', 'Status', 'Tgl Selesai', 'Tindakan', 'Biaya'], ';');
            foreach ($items as $p) {
                fputcsv($out, [
                    $p->nomor, $p->tanggal->format('d-m-Y'), $p->tipe_label, $p->jenis_label, $p->objek, $p->inventaris?->kode, $p->ruangan?->nama,
                    $p->uraian, $p->dilaporkan_oleh, Pemeliharaan::PRIORITAS[$p->prioritas] ?? '', $p->nama_teknisi, $p->status_label,
                    $p->tanggal_selesai?->format('d-m-Y'), $p->tindakan, $p->biaya,
                ], ';');
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function formData(Pemeliharaan $item): array
    {
        return [
            'item' => $item,
            'ruangan' => Ruangan::orderBy('nama')->get(),
            'inventaris' => Inventaris::with('ruangan')->orderBy('nama')->get(),
            'teknisi' => Teknisi::where('aktif', true)->orderBy('nama')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(Pemeliharaan::JENIS))],
            'objek' => 'required|string|max:255',
            'ruangan_id' => 'nullable|exists:ruangan,id',
            'inventaris_id' => 'nullable|exists:inventaris,id',
            'tanggal' => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal',
            'tipe' => ['required', Rule::in(array_keys(Pemeliharaan::TIPE))],
            'interval_hari' => 'nullable|integer|min:1|max:3650',
            'uraian' => 'required|string',
            'tindakan' => 'nullable|string',
            'pelaksana' => 'nullable|string|max:255',
            'teknisi_id' => 'nullable|exists:teknisi,id',
            'dilaporkan_oleh' => 'nullable|string|max:255',
            'prioritas' => ['nullable', Rule::in(array_keys(Pemeliharaan::PRIORITAS))],
            'biaya' => 'nullable|numeric|min:0',
            'kondisi_setelah' => ['nullable', Rule::in(array_keys(Inventaris::KONDISI))],
            'status' => ['required', Rule::in(array_keys(Pemeliharaan::STATUS))],
            'foto' => 'nullable|array|max:10',
            'foto.*' => Dokumentasi::ATURAN_FILE,
            'kondisi_aset' => ['nullable', Rule::in(array_keys(Inventaris::KONDISI))],
        ], ['foto.*.mimes' => 'Foto harus jpg/png/webp atau PDF.', 'foto.*.max' => 'Ukuran tiap foto maksimal 5 MB.']);
        unset($data['foto'], $data['kondisi_aset']);
        $data['biaya'] = $data['biaya'] ?? 0;
        $data['prioritas'] = $data['prioritas'] ?? 'sedang';
        if ($data['status'] === 'selesai' && empty($data['tanggal_selesai'])) {
            $data['tanggal_selesai'] = now()->toDateString();
        }
        return $data;
    }

    private function nextNomor(): string
    {
        return nomor_dokumen(Pemeliharaan::class, 'PML');
    }
}
