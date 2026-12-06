<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $items = Supplier::denganStatistik()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nama', 'like', "%$s%")->orWhere('bidang', 'like', "%$s%")->orWhere('kontak_person', 'like', "%$s%")))
            ->when($request->status === 'aktif', fn ($q) => $q->where('aktif', true))
            ->when($request->status === 'nonaktif', fn ($q) => $q->where('aktif', false))
            ->orderByDesc('aktif')->orderBy('nama')->paginate(12)->withQueryString();

        // Total nilai transaksi per supplier
        $nilai = \App\Models\PenerimaanDetail::join('penerimaan', 'penerimaan.id', '=', 'penerimaan_detail.penerimaan_id')
            ->whereNotNull('penerimaan.supplier_id')
            ->selectRaw('penerimaan.supplier_id, SUM(penerimaan_detail.jumlah * penerimaan_detail.harga_satuan) as nilai')
            ->groupBy('penerimaan.supplier_id')->pluck('nilai', 'supplier_id');

        return view('supplier.index', compact('items', 'nilai'));
    }

    public function create()
    {
        return view('supplier.form', ['item' => new Supplier(['aktif' => true])]);
    }

    public function store(Request $request)
    {
        $s = Supplier::create($this->validated($request));
        return redirect()->route('supplier.show', $s)->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function show(Supplier $supplier)
    {
        $supplier->loadCount('penerimaan')->loadAvg('penerimaan', 'penilaian');
        $penerimaan = $supplier->penerimaan()->with(['pengadaan', 'detail.pengadaanDetail', 'dokumentasi'])->latest('tanggal')->paginate(10);
        $rencana = $supplier->pengadaan()->with('detail')->whereIn('status', ['diajukan', 'disetujui', 'sebagian'])->latest('tanggal')->get();
        return view('supplier.show', ['item' => $supplier, 'penerimaan' => $penerimaan, 'rencana' => $rencana]);
    }

    public function edit(Supplier $supplier)
    {
        return view('supplier.form', ['item' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validated($request));
        return redirect()->route('supplier.show', $supplier)->with('success', 'Data supplier diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->penerimaan()->exists()) {
            $supplier->update(['aktif' => false]);
            return redirect()->route('supplier.index')->with('success', 'Supplier sudah punya riwayat transaksi, jadi dinonaktifkan (tidak dihapus).');
        }
        $supplier->delete();
        return redirect()->route('supplier.index')->with('success', 'Supplier dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'bidang' => 'nullable|string|max:255',
            'kontak_person' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'alamat' => 'nullable|string',
            'npwp' => 'nullable|string|max:30',
            'catatan' => 'nullable|string',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        return $data;
    }
}
