<?php

namespace App\Http\Controllers;

use App\Models\Dokumentasi;
use App\Models\Inventaris;
use App\Models\MutasiAset;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Mutasi formal aset (antar ruangan / keluar unit) dengan persetujuan dan BA serah terima. */
class MutasiAsetController extends Controller
{
    public function index(Request $request)
    {
        $items = MutasiAset::with(['inventaris.kategori', 'ruanganAsal', 'ruanganTujuan', 'beritaAcara'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nomor', 'like', "%$s%")->orWhere('pengaju', 'like', "%$s%")
                ->orWhere('unit_tujuan', 'like', "%$s%")->orWhereHas('inventaris', fn ($i) => $i->withTrashed()->where('nama', 'like', "%$s%")->orWhere('kode', 'like', "%$s%"))))
            ->orderByRaw("CASE status WHEN 'diajukan' THEN 0 WHEN 'disetujui' THEN 1 ELSE 2 END")->latest('tanggal')->latest('id')
            ->paginate(10)->withQueryString();
        return view('mutasi.index', compact('items'));
    }

    public function create(Request $request)
    {
        $item = new MutasiAset(['tanggal' => now(), 'pengaju' => auth()->user()->name, 'jumlah' => 1, 'jenis' => 'antar_ruang', 'inventaris_id' => $request->inventaris_id]);
        return view('mutasi.form', [
            'item' => $item,
            'aset' => Inventaris::with(['kategori', 'ruangan'])->orderBy('nama')->get(),
            'ruangan' => Ruangan::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'inventaris_id' => 'required|exists:inventaris,id',
            'jumlah' => 'required|integer|min:1',
            'jenis' => ['required', Rule::in(array_keys(MutasiAset::JENIS))],
            'ruangan_tujuan_id' => 'nullable|required_if:jenis,antar_ruang|exists:ruangan,id',
            'unit_tujuan' => 'nullable|required_if:jenis,antar_unit|string|max:255',
            'tanggal' => 'required|date',
            'pengaju' => 'required|string|max:255',
            'alasan' => 'required|string',
            'foto' => 'nullable|array|max:10',
            'foto.*' => Dokumentasi::ATURAN_FILE,
        ], ['ruangan_tujuan_id.required_if' => 'Pilih ruangan tujuan.', 'unit_tujuan.required_if' => 'Isi unit / sekolah tujuan.']);

        $inv = Inventaris::findOrFail($data['inventaris_id']);
        if ($data['jumlah'] > $inv->jumlah) {
            return back()->withInput()->with('error', "Jumlah melebihi unit aset yang tercatat ({$inv->jumlah} {$inv->satuan}).");
        }
        if ($data['jenis'] === 'antar_ruang' && $data['ruangan_tujuan_id'] == $inv->ruangan_id) {
            return back()->withInput()->with('error', 'Ruangan tujuan sama dengan lokasi aset saat ini.');
        }

        $m = DB::transaction(function () use ($request, $data, $inv) {
            $m = MutasiAset::create(collect($data)->except('foto')->all() + [
                'nomor' => nomor_dokumen(MutasiAset::class, 'MTS'), 'ruangan_asal_id' => $inv->ruangan_id,
                'ruangan_tujuan_id' => $data['jenis'] === 'antar_ruang' ? $data['ruangan_tujuan_id'] : null,
                'status' => 'diajukan', 'user_id' => auth()->id(),
            ]);
            foreach ($request->file('foto', []) as $f) {
                Dokumentasi::simpan($f, ['jenis' => 'foto_barang', 'mutasi_id' => $m->id, 'inventaris_id' => $inv->id, 'judul' => 'Mutasi ' . $m->nomor]);
            }
            return $m;
        });
        return redirect()->route('mutasi.show', $m)->with('success', "Pengajuan mutasi {$m->nomor} tersimpan dan menunggu persetujuan.");
    }

    public function show(MutasiAset $mutasi)
    {
        $mutasi->load(['inventaris.kategori', 'inventaris.ruangan', 'asetHasil', 'ruanganAsal', 'ruanganTujuan', 'beritaAcara', 'penyetuju']);
        $dokumen = Dokumentasi::where('mutasi_id', $mutasi->id)->get();
        return view('mutasi.show', ['item' => $mutasi, 'dokumen' => $dokumen]);
    }

    public function destroy(MutasiAset $mutasi)
    {
        abort_if($mutasi->status === 'selesai', 422, 'Mutasi yang sudah dilaksanakan tidak dapat dibatalkan.');
        $mutasi->delete();
        return redirect()->route('mutasi.index')->with('success', 'Pengajuan mutasi dibatalkan.');
    }

    public function setujui(Request $request, MutasiAset $mutasi)
    {
        abort_unless($mutasi->status === 'diajukan', 422, 'Status tidak valid.');
        $mutasi->update(['status' => 'disetujui', 'disetujui_oleh' => auth()->id(), 'disetujui_pada' => now(), 'catatan_persetujuan' => $request->input('catatan')]);
        return back()->with('success', "Mutasi {$mutasi->nomor} disetujui. Lakukan serah terima untuk menerbitkan berita acara.");
    }

    public function tolak(Request $request, MutasiAset $mutasi)
    {
        abort_unless($mutasi->status === 'diajukan', 422, 'Status tidak valid.');
        $request->validate(['catatan' => 'required|string|max:255'], ['catatan.required' => 'Alasan penolakan wajib diisi.']);
        $mutasi->update(['status' => 'ditolak', 'disetujui_oleh' => auth()->id(), 'disetujui_pada' => now(), 'catatan_persetujuan' => $request->catatan]);
        return back()->with('success', "Mutasi {$mutasi->nomor} ditolak.");
    }

    /** Serah terima: aset dipindah & BA mutasi diterbitkan. */
    public function laksanakan(Request $request, MutasiAset $mutasi)
    {
        abort_unless($mutasi->status === 'disetujui', 422, 'Mutasi belum disetujui.');
        $data = $request->validate(['penerima' => 'required|string|max:255', 'tanggal_pelaksanaan' => 'nullable|date'],
            ['penerima.required' => 'Isi nama penerima aset.']);
        $ba = $mutasi->laksanakan($request->user(), $data['penerima'], $data['tanggal_pelaksanaan'] ?? null);
        return redirect()->route('berita-acara.show', $ba)->with('success', "Mutasi dilaksanakan dan {$ba->nomor} diterbitkan.");
    }
}
