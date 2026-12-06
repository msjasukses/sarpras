<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    public function index(Request $request)
    {
        $items = Kategori::withCount('inventaris')
            ->withSum('inventaris as total_unit', 'jumlah')
            ->withSum(['inventaris as unit_baik' => fn ($q) => $q->where('kondisi', 'baik')], 'jumlah')
            ->withSum(['inventaris as unit_rusak' => fn ($q) => $q->where('kondisi', '!=', 'baik')], 'jumlah')
            ->when($request->golongan, fn ($q, $v) => $q->where('golongan', $v))
            ->orderBy('golongan')->orderBy('nama')->get();

        // Nilai aset per kategori (harga x jumlah)
        $nilai = \App\Models\Inventaris::selectRaw('kategori_id, SUM(harga * jumlah) as nilai')->groupBy('kategori_id')->pluck('nilai', 'kategori_id');
        $perGolongan = $items->groupBy(fn ($k) => $k->golongan ?: '-');

        return view('kategori.index', compact('items', 'nilai', 'perGolongan'));
    }

    public function create()
    {
        return view('kategori.form', ['item' => new Kategori(['golongan' => 'B', 'ikon' => 'bi-box-seam', 'warna' => 'primary'])]);
    }

    public function store(Request $request)
    {
        Kategori::create($this->validated($request));
        return redirect()->route('kategori.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Kategori $kategori)
    {
        return view('kategori.form', ['item' => $kategori]);
    }

    public function update(Request $request, Kategori $kategori)
    {
        $kategori->update($this->validated($request, $kategori));
        return redirect()->route('kategori.index')->with('success', 'Kategori berhasil diperbarui. Kode aset yang sudah ada tidak berubah.');
    }

    public function destroy(Kategori $kategori)
    {
        if ($kategori->inventaris()->exists()) {
            return back()->with('error', 'Kategori masih digunakan oleh data inventaris.');
        }
        $kategori->delete();
        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    private function validated(Request $request, ?Kategori $item = null): array
    {
        $data = $request->validate([
            'kode' => ['nullable', 'alpha_num', 'max:10', Rule::unique('kategori')->ignore($item?->id)],
            'nama' => ['required', 'string', 'max:255', Rule::unique('kategori')->ignore($item?->id)],
            'golongan' => ['nullable', Rule::in(array_keys(Kategori::GOLONGAN))],
            'umur_ekonomis' => 'nullable|integer|min:0|max:50',
            'ikon' => ['nullable', Rule::in(array_keys(Kategori::IKON))],
            'warna' => ['nullable', Rule::in(array_keys(Kategori::WARNA))],
            'keterangan' => 'nullable|string',
        ], ['kode.alpha_num' => 'Kode hanya huruf/angka tanpa spasi, mis. ELK.']);
        $data['kode'] = $data['kode'] ? strtoupper($data['kode']) : null;
        return $data;
    }
}
