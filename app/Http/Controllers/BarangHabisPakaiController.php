<?php

namespace App\Http\Controllers;

use App\Models\BarangHabisPakai;
use App\Models\MutasiStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BarangHabisPakaiController extends Controller
{
    public function index(Request $request)
    {
        $items = BarangHabisPakai::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nama', 'like', "%$s%")->orWhere('kode', 'like', "%$s%")))
            ->when($request->boolean('menipis'), fn ($q) => $q->whereColumn('stok', '<=', 'stok_minimum'))
            ->orderBy('kode')->paginate(15)->withQueryString();
        return view('bhp.index', compact('items'));
    }

    public function create()
    {
        $last = BarangHabisPakai::where('kode', 'like', 'BHP-%')->orderByDesc('kode')->value('kode');
        $n = $last ? ((int) substr($last, 4)) + 1 : 1;
        $item = new BarangHabisPakai(['kode' => 'BHP-' . str_pad($n, 3, '0', STR_PAD_LEFT), 'satuan' => 'pcs', 'stok' => 0, 'stok_minimum' => 0]);
        return view('bhp.form', compact('item'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['stok'] = (int) ($request->validate(['stok' => 'nullable|integer|min:0'])['stok'] ?? 0);

        DB::transaction(function () use ($data) {
            $barang = BarangHabisPakai::create($data);
            if ($barang->stok > 0) {
                MutasiStok::create([
                    'barang_id' => $barang->id, 'tanggal' => now()->toDateString(), 'jenis' => 'masuk',
                    'jumlah' => $barang->stok, 'stok_akhir' => $barang->stok, 'keterangan' => 'Saldo awal',
                    'user_id' => auth()->id(),
                ]);
            }
        });

        return redirect()->route('bhp.index')->with('success', 'Barang habis pakai berhasil ditambahkan.');
    }

    public function show(BarangHabisPakai $bhp)
    {
        $mutasi = $bhp->mutasi()->with('user')->latest('tanggal')->latest('id')->paginate(20);
        return view('bhp.show', ['item' => $bhp, 'mutasi' => $mutasi]);
    }

    public function edit(BarangHabisPakai $bhp)
    {
        return view('bhp.form', ['item' => $bhp]);
    }

    public function update(Request $request, BarangHabisPakai $bhp)
    {
        // Stok tidak diubah dari sini; gunakan transaksi masuk/keluar atau stok opname.
        $bhp->update($this->validated($request, $bhp));
        return redirect()->route('bhp.index')->with('success', 'Barang habis pakai berhasil diperbarui.');
    }

    public function destroy(BarangHabisPakai $bhp)
    {
        $bhp->delete();
        return redirect()->route('bhp.index')->with('success', 'Barang habis pakai berhasil dihapus.');
    }

    /** Form transaksi barang masuk / keluar */
    public function mutasiForm(Request $request)
    {
        $jenis = $request->query('jenis') === 'keluar' ? 'keluar' : 'masuk';
        return view('bhp.mutasi', [
            'jenis' => $jenis,
            'barang' => BarangHabisPakai::orderBy('nama')->get(),
            'selected' => $request->query('barang_id'),
        ]);
    }

    public function mutasiStore(Request $request)
    {
        $data = $request->validate([
            'barang_id' => 'required|exists:barang_habis_pakai,id',
            'jenis' => 'required|in:masuk,keluar',
            'tanggal' => 'required|date',
            'jumlah' => 'required|integer|min:1',
            'keterangan' => 'nullable|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($data) {
                $barang = BarangHabisPakai::lockForUpdate()->findOrFail($data['barang_id']);
                $delta = $data['jenis'] === 'masuk' ? $data['jumlah'] : -$data['jumlah'];
                if ($barang->stok + $delta < 0) {
                    throw new \RuntimeException("Stok {$barang->nama} tidak mencukupi (tersedia {$barang->stok} {$barang->satuan}).");
                }
                $barang->increment('stok', $delta);
                MutasiStok::create([
                    'barang_id' => $barang->id, 'tanggal' => $data['tanggal'], 'jenis' => $data['jenis'],
                    'jumlah' => $delta, 'stok_akhir' => $barang->stok, 'keterangan' => $data['keterangan'] ?? null,
                    'user_id' => auth()->id(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('bhp.show', $data['barang_id'])->with('success', 'Transaksi barang ' . $data['jenis'] . ' berhasil dicatat.');
    }

    private function validated(Request $request, ?BarangHabisPakai $item = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:50', Rule::unique('barang_habis_pakai')->ignore($item?->id)],
            'nama' => 'required|string|max:255',
            'satuan' => 'required|string|max:30',
            'stok_minimum' => 'required|integer|min:0',
            'harga_satuan' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);
        $data['harga_satuan'] = $data['harga_satuan'] ?? 0;
        return $data;
    }
}
