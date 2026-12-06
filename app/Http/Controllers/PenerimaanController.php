<?php

namespace App\Http\Controllers;

use App\Models\BarangHabisPakai;
use App\Models\Dokumentasi;
use App\Models\Inventaris;
use App\Models\MutasiStok;
use App\Models\Penerimaan;
use App\Models\Pengadaan;
use App\Models\RiwayatInventaris;
use App\Models\Ruangan;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Pencatatan penerimaan barang dari pengadaan yang sudah disetujui (BAST). */
class PenerimaanController extends Controller
{
    public function index(Request $request)
    {
        $menunggu = Pengadaan::with(['detail', 'supplier'])->whereIn('status', ['disetujui', 'sebagian'])
            ->orderBy('dibutuhkan_tanggal')->orderBy('tanggal')->get();

        $items = Penerimaan::with(['pengadaan', 'supplier', 'detail.pengadaanDetail', 'dokumentasi', 'ruangan'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nomor', 'like', "%$s%")->orWhere('no_faktur', 'like', "%$s%")
                ->orWhereHas('pengadaan', fn ($p) => $p->where('nomor', 'like', "%$s%")->orWhere('judul', 'like', "%$s%"))))
            ->when($request->supplier_id, fn ($q, $v) => $q->where('supplier_id', $v))
            ->latest('tanggal')->latest('id')->paginate(10)->withQueryString();

        return view('penerimaan.index', ['menunggu' => $menunggu, 'items' => $items, 'supplier' => Supplier::orderBy('nama')->get()]);
    }

    public function create(Pengadaan $pengadaan)
    {
        if (! $pengadaan->bisaDiterima()) {
            return redirect()->route('pengadaan.show', $pengadaan)->with('error', 'Pengadaan belum disetujui atau sudah selesai diterima.');
        }
        return view('penerimaan.form', [
            'item' => $pengadaan->load('detail.kategori', 'detail.barang', 'supplier'),
            'ruangan' => Ruangan::orderBy('nama')->get(),
            'supplier' => Supplier::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request, Pengadaan $pengadaan)
    {
        if (! $pengadaan->bisaDiterima()) {
            return redirect()->route('pengadaan.show', $pengadaan)->with('error', 'Pengadaan belum disetujui atau sudah selesai diterima.');
        }
        $header = $request->validate([
            'tanggal' => 'required|date',
            'penerima' => 'required|string|max:255',
            'supplier_id' => 'nullable|exists:supplier,id',
            'pemasok' => 'nullable|string|max:255',
            'no_faktur' => 'nullable|string|max:100',
            'penilaian' => 'nullable|integer|between:1,5',
            'ruangan_id' => 'nullable|exists:ruangan,id',
            'catatan' => 'nullable|string',
            'jumlah' => 'required|array',
            'jumlah.*' => 'nullable|integer|min:0',
            'harga.*' => 'nullable|numeric|min:0',
            'foto' => 'nullable|array|max:10',
            'foto.*' => Dokumentasi::ATURAN_FILE,
            'dokumen' => 'nullable|array|max:5',
            'dokumen.*' => Dokumentasi::ATURAN_FILE,
        ], ['foto.*.mimes' => 'Foto harus jpg/png/webp/pdf.', 'foto.*.max' => 'Ukuran tiap berkas maksimal 5 MB.', 'dokumen.*.max' => 'Ukuran tiap berkas maksimal 5 MB.']);

        $detail = $pengadaan->detail()->with('kategori')->get()->keyBy('id');
        $terima = collect($request->jumlah)->filter(fn ($j, $id) => (int) $j > 0 && isset($detail[$id]));
        if ($terima->isEmpty()) {
            return back()->withInput()->with('error', 'Isi jumlah barang yang diterima minimal satu baris.');
        }
        foreach ($terima as $id => $j) {
            if ($j > $detail[$id]->sisa) {
                return back()->withInput()->with('error', "Jumlah diterima {$detail[$id]->nama_barang} melebihi sisa pesanan ({$detail[$id]->sisa}).");
            }
        }

        $penerimaan = DB::transaction(function () use ($request, $pengadaan, $header, $detail, $terima) {
            $supplier = isset($header['supplier_id']) ? Supplier::find($header['supplier_id']) : null;
            $penerimaan = Penerimaan::create([
                'nomor' => nomor_dokumen(Penerimaan::class, 'BAST'),
                'pengadaan_id' => $pengadaan->id, 'tanggal' => $header['tanggal'], 'penerima' => $header['penerima'],
                'supplier_id' => $supplier?->id, 'pemasok' => $supplier?->nama ?? ($header['pemasok'] ?? null),
                'no_faktur' => $header['no_faktur'] ?? null, 'penilaian' => $header['penilaian'] ?? null,
                'ruangan_id' => $header['ruangan_id'] ?? null, 'catatan' => $header['catatan'] ?? null, 'user_id' => auth()->id(),
            ]);

            // Simpan foto barang & dokumen (faktur/BAST)
            $foto = collect($request->file('foto', []))->map(fn ($f) => Dokumentasi::simpan($f, [
                'jenis' => 'foto_barang', 'penerimaan_id' => $penerimaan->id, 'pengadaan_id' => $pengadaan->id, 'judul' => 'Foto penerimaan ' . $penerimaan->nomor,
            ]));
            foreach ($request->file('dokumen', []) as $f) {
                Dokumentasi::simpan($f, ['jenis' => 'faktur', 'penerimaan_id' => $penerimaan->id, 'pengadaan_id' => $pengadaan->id, 'judul' => 'Dokumen ' . $penerimaan->nomor]);
            }
            $fotoUtama = $foto->first(fn ($d) => $d->is_gambar);

            foreach ($terima as $id => $jumlah) {
                $d = $detail[$id];
                $harga = (float) ($request->input("harga.$id") ?? $d->harga_estimasi);
                $baris = ['pengadaan_detail_id' => $d->id, 'jumlah' => (int) $jumlah, 'harga_satuan' => $harga];

                if ($d->jenis === 'inventaris') {
                    $inv = Inventaris::create([
                        'kode' => Inventaris::nextKode($d->kategori), 'nama' => $d->nama_barang, 'kategori_id' => $d->kategori_id,
                        'ruangan_id' => $header['ruangan_id'] ?? null, 'spesifikasi' => $d->spesifikasi,
                        'tahun_perolehan' => date('Y', strtotime($header['tanggal'])), 'sumber_dana' => $pengadaan->sumber_dana,
                        'harga' => $harga, 'jumlah' => (int) $jumlah, 'satuan' => $d->satuan, 'kondisi' => 'baik',
                        'keterangan' => "Pengadaan {$pengadaan->nomor}" . ($penerimaan->pemasok ? " dari {$penerimaan->pemasok}" : ''),
                    ]);
                    // Foto pertama penerimaan dijadikan foto aset (salinan berkas sendiri)
                    if ($fotoUtama && $request->boolean('jadikan_foto_aset', true)) {
                        $salinan = 'aset/' . uniqid() . '.' . pathinfo($fotoUtama->file, PATHINFO_EXTENSION);
                        Storage::disk('local')->copy($fotoUtama->file, $salinan);
                        $inv->update(['foto' => $salinan]);
                    }
                    $foto->each(fn ($f) => $f->inventaris_id ?: $f->update(['inventaris_id' => $inv->id]));
                    RiwayatInventaris::catat($inv, 'pengadaan', [
                        'tanggal' => $header['tanggal'], 'ruangan_tujuan_id' => $inv->ruangan_id, 'kondisi_tujuan' => 'baik',
                        'keterangan' => "Diterima melalui {$penerimaan->nomor} ({$pengadaan->nomor})",
                    ]);
                    $baris['inventaris_id'] = $inv->id;
                } else {
                    $barang = $d->barang_id ? BarangHabisPakai::lockForUpdate()->find($d->barang_id) : null;
                    if (! $barang) {
                        $barang = BarangHabisPakai::create([
                            'kode' => BarangHabisPakai::nextKode(), 'nama' => $d->nama_barang, 'satuan' => $d->satuan,
                            'stok' => 0, 'stok_minimum' => 0, 'harga_satuan' => $harga, 'keterangan' => $d->spesifikasi,
                        ]);
                        $d->barang_id = $barang->id;
                    }
                    $barang->increment('stok', (int) $jumlah);
                    MutasiStok::create([
                        'barang_id' => $barang->id, 'tanggal' => $header['tanggal'], 'jenis' => 'masuk', 'jumlah' => (int) $jumlah,
                        'stok_akhir' => $barang->stok, 'keterangan' => "Penerimaan {$penerimaan->nomor} ({$pengadaan->nomor})",
                        'user_id' => auth()->id(),
                    ]);
                    $baris['barang_id'] = $barang->id;
                }

                $d->jumlah_diterima += (int) $jumlah;
                $d->save();
                $penerimaan->detail()->create($baris);
            }

            $selesai = $pengadaan->detail()->get()->every(fn ($x) => $x->sisa === 0);
            $pengadaan->update(['status' => $selesai ? 'selesai' : 'sebagian']);
            return $penerimaan;
        });

        return redirect()->route('penerimaan.show', $penerimaan)->with('success', 'Penerimaan barang dicatat. Aset masuk ke inventaris dan barang habis pakai masuk ke stok.');
    }

    public function show(Penerimaan $penerimaan)
    {
        $penerimaan->load(['pengadaan', 'supplier', 'ruangan', 'user', 'dokumentasi', 'detail.pengadaanDetail', 'detail.inventaris', 'detail.barang']);
        return view('penerimaan.show', ['item' => $penerimaan]);
    }

    public function bast(Penerimaan $penerimaan)
    {
        $penerimaan->load(['pengadaan', 'supplier', 'ruangan', 'detail.pengadaanDetail', 'detail.inventaris']);
        return view('penerimaan.bast', ['item' => $penerimaan]);
    }
}
