<?php

namespace App\Http\Controllers;

use App\Models\Dokumentasi;
use App\Models\Inventaris;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Galeri foto & dokumen aset: foto barang, kondisi, BAST, faktur, penawaran harga. */
class DokumentasiController extends Controller
{
    public function index(Request $request)
    {
        $items = Dokumentasi::with(['inventaris', 'pengadaan', 'penerimaan', 'user'])
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($request->tipe === 'foto', fn ($q) => $q->where('mime', 'like', 'image/%'))
            ->when($request->tipe === 'dokumen', fn ($q) => $q->where('mime', 'not like', 'image/%'))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('judul', 'like', "%$s%")->orWhere('nama_asli', 'like', "%$s%")
                ->orWhereHas('inventaris', fn ($i) => $i->where('nama', 'like', "%$s%")->orWhere('kode', 'like', "%$s%"))
                ->orWhereHas('pengadaan', fn ($p) => $p->where('nomor', 'like', "%$s%"))))
            ->when($request->inventaris_id, fn ($q, $v) => $q->where('inventaris_id', $v))
            ->latest('id')->paginate(24)->withQueryString();

        $hitung = Dokumentasi::selectRaw('jenis, COUNT(*) as total')->groupBy('jenis')->pluck('total', 'jenis');

        return view('dokumentasi.index', [
            'items' => $items, 'hitung' => $hitung,
            'inventaris' => Inventaris::orderBy('nama')->get(['id', 'kode', 'nama']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'berkas' => 'required|array|min:1|max:10',
            'berkas.*' => Dokumentasi::ATURAN_FILE,
            'jenis' => ['required', Rule::in(array_keys(Dokumentasi::JENIS))],
            'judul' => 'nullable|string|max:255',
            'inventaris_id' => 'nullable|exists:inventaris,id',
            'pengadaan_id' => 'nullable|exists:pengadaan,id',
            'penerimaan_id' => 'nullable|exists:penerimaan,id',
            'pemeliharaan_id' => 'nullable|exists:pemeliharaan,id',
        ], ['berkas.required' => 'Pilih minimal satu berkas.', 'berkas.*.mimes' => 'Berkas harus foto (jpg/png/webp) atau PDF.', 'berkas.*.max' => 'Ukuran maksimal 5 MB per berkas.']);

        foreach ($request->file('berkas') as $file) {
            Dokumentasi::simpan($file, collect($data)->except('berkas')->all());
        }
        return back()->with('success', count($request->file('berkas')) . ' berkas dokumentasi diunggah.');
    }

    public function file(Dokumentasi $dokumentasi)
    {
        abort_unless(Storage::disk('local')->exists($dokumentasi->file), 404);
        return Storage::disk('local')->response($dokumentasi->file, $dokumentasi->nama_asli);
    }

    public function destroy(Dokumentasi $dokumentasi)
    {
        $dokumentasi->delete(); // berkas ikut dihapus lewat event model
        return back()->with('success', 'Berkas dokumentasi dihapus.');
    }
}
