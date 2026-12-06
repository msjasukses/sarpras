<?php

namespace App\Http\Controllers;

use App\Models\BarangHabisPakai;
use App\Models\MutasiStok;
use App\Models\StokOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokOpnameController extends Controller
{
    public function index()
    {
        $items = StokOpname::withCount('detail')
            ->withSum('detail as total_selisih', 'selisih')
            ->latest('tanggal')->latest('id')->paginate(15);
        return view('opname.index', compact('items'));
    }

    public function create()
    {
        return view('opname.form', [
            'item' => new StokOpname(['tanggal' => now(), 'petugas' => auth()->user()->name, 'nomor' => $this->nextNomor()]),
            'barang' => BarangHabisPakai::orderBy('nama')->get(),
            'fisik' => [],
            'ket' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $opname = DB::transaction(function () use ($data, $request) {
            $opname = StokOpname::create($data + ['nomor' => $this->nextNomor(), 'status' => 'draft', 'user_id' => auth()->id()]);
            $this->syncDetail($opname, $request);
            return $opname;
        });

        if ($request->input('aksi') === 'final') {
            return $this->finalize($opname);
        }
        return redirect()->route('opname.show', $opname)->with('success', 'Stok opname disimpan sebagai draft.');
    }

    public function show(StokOpname $opname)
    {
        $opname->load('detail.barang', 'user');
        return view('opname.show', ['item' => $opname]);
    }

    public function edit(StokOpname $opname)
    {
        if ($opname->isFinal()) {
            return redirect()->route('opname.show', $opname)->with('error', 'Stok opname yang sudah final tidak dapat diubah.');
        }
        $opname->load('detail');
        return view('opname.form', [
            'item' => $opname,
            'barang' => BarangHabisPakai::orderBy('nama')->get(),
            'fisik' => $opname->detail->pluck('stok_fisik', 'barang_id')->all(),
            'ket' => $opname->detail->pluck('keterangan', 'barang_id')->all(),
        ]);
    }

    public function update(Request $request, StokOpname $opname)
    {
        if ($opname->isFinal()) {
            return redirect()->route('opname.show', $opname)->with('error', 'Stok opname yang sudah final tidak dapat diubah.');
        }
        DB::transaction(function () use ($opname, $request) {
            $opname->update($this->validated($request));
            $this->syncDetail($opname, $request);
        });

        if ($request->input('aksi') === 'final') {
            return $this->finalize($opname);
        }
        return redirect()->route('opname.show', $opname)->with('success', 'Draft stok opname diperbarui.');
    }

    /** Finalisasi: stok sistem disesuaikan dengan stok fisik hasil opname. */
    public function finalize(StokOpname $opname)
    {
        if ($opname->isFinal()) {
            return redirect()->route('opname.show', $opname);
        }

        DB::transaction(function () use ($opname) {
            foreach ($opname->detail()->get() as $d) {
                $barang = BarangHabisPakai::lockForUpdate()->find($d->barang_id);
                if (! $barang) {
                    continue;
                }
                // Gunakan stok terkini saat finalisasi agar selisih akurat
                $selisih = $d->stok_fisik - $barang->stok;
                $d->update(['stok_sistem' => $barang->stok, 'selisih' => $selisih]);

                if ($selisih !== 0) {
                    $barang->update(['stok' => $d->stok_fisik]);
                    MutasiStok::create([
                        'barang_id' => $barang->id, 'tanggal' => $opname->tanggal, 'jenis' => 'penyesuaian',
                        'jumlah' => $selisih, 'stok_akhir' => $d->stok_fisik,
                        'keterangan' => 'Penyesuaian stok opname ' . $opname->nomor . ($d->keterangan ? ' - ' . $d->keterangan : ''),
                        'stok_opname_id' => $opname->id, 'user_id' => auth()->id(),
                    ]);
                }
            }
            $opname->update(['status' => 'final']);
        });

        return redirect()->route('opname.show', $opname)->with('success', 'Stok opname telah difinalisasi dan stok barang disesuaikan.');
    }

    public function destroy(StokOpname $opname)
    {
        if ($opname->isFinal()) {
            return back()->with('error', 'Stok opname yang sudah final tidak dapat dihapus.');
        }
        $opname->delete();
        return redirect()->route('opname.index')->with('success', 'Draft stok opname dihapus.');
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'fisik' => 'required|array',
            'fisik.*' => 'nullable|integer|min:0',
            'ket.*' => 'nullable|string|max:255',
        ]);
        return $request->validate([
            'tanggal' => 'required|date',
            'petugas' => 'required|string|max:255',
            'catatan' => 'nullable|string',
        ]);
    }

    /** Simpan detail; barang dengan stok fisik kosong tidak ikut dihitung. */
    private function syncDetail(StokOpname $opname, Request $request): void
    {
        $opname->detail()->delete();
        $ket = $request->input('ket', []);
        $barang = BarangHabisPakai::whereIn('id', array_keys($request->input('fisik', [])))->get()->keyBy('id');

        foreach ($request->input('fisik', []) as $barangId => $fisik) {
            if ($fisik === null || $fisik === '' || ! isset($barang[$barangId])) {
                continue;
            }
            $sistem = $barang[$barangId]->stok;
            $opname->detail()->create([
                'barang_id' => $barangId,
                'stok_sistem' => $sistem,
                'stok_fisik' => (int) $fisik,
                'selisih' => (int) $fisik - $sistem,
                'keterangan' => $ket[$barangId] ?? null,
            ]);
        }
    }

    private function nextNomor(): string
    {
        $prefix = 'SO-' . now()->format('Ym') . '-';
        $last = StokOpname::where('nomor', 'like', $prefix . '%')->orderByDesc('nomor')->value('nomor');
        $n = $last ? ((int) substr($last, -4)) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }
}
