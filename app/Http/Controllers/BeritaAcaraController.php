<?php

namespace App\Http\Controllers;

use App\Models\BeritaAcara;
use Illuminate\Http\Request;

class BeritaAcaraController extends Controller
{
    public function index(Request $request)
    {
        $items = BeritaAcara::with(['penandatangan', 'penghapusan', 'mutasi'])
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nomor', 'like', "%$s%")->orWhere('perihal', 'like', "%$s%")))
            ->when($request->tahun, fn ($q, $v) => $q->whereYear('tanggal', $v))
            ->latest('tanggal')->latest('id')->paginate(15)->withQueryString();
        return view('berita-acara.index', compact('items'));
    }

    public function show(BeritaAcara $beritaAcara)
    {
        return view('berita-acara.show', ['item' => $beritaAcara->load(['penandatangan', 'penghapusan', 'mutasi'])]);
    }

    public function cetak(BeritaAcara $beritaAcara)
    {
        return view('berita-acara.cetak', ['item' => $beritaAcara->load('penandatangan')]);
    }

    /** Halaman publik verifikasi keaslian BA (dibuka dari QR pada dokumen cetak). */
    public function verifikasi(string $kode)
    {
        $item = BeritaAcara::with('penandatangan')->where('kode_verifikasi', $kode)->first();
        return view('berita-acara.verifikasi', compact('item'));
    }
}
