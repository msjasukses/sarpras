<?php

namespace App\Http\Controllers;

use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RuanganController extends Controller
{
    public function index(Request $request)
    {
        $items = Ruangan::withCount('inventaris')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nama', 'like', "%$s%")->orWhere('kode', 'like', "%$s%")))
            ->when($request->jenis, fn ($q, $j) => $q->where('jenis', $j))
            ->orderBy('kode')->paginate(15)->withQueryString();
        return view('ruangan.index', compact('items'));
    }

    public function create()
    {
        return view('ruangan.form', ['item' => new Ruangan()]);
    }

    public function store(Request $request)
    {
        Ruangan::create($this->validated($request));
        return redirect()->route('ruangan.index')->with('success', 'Ruangan berhasil ditambahkan.');
    }

    public function edit(Ruangan $ruangan)
    {
        return view('ruangan.form', ['item' => $ruangan]);
    }

    public function update(Request $request, Ruangan $ruangan)
    {
        $ruangan->update($this->validated($request, $ruangan));
        return redirect()->route('ruangan.index')->with('success', 'Ruangan berhasil diperbarui.');
    }

    public function destroy(Ruangan $ruangan)
    {
        $ruangan->delete();
        return back()->with('success', 'Ruangan berhasil dihapus.');
    }

    private function validated(Request $request, ?Ruangan $item = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('ruangan')->ignore($item?->id)],
            'nama' => 'required|string|max:255',
            'jenis' => ['required', Rule::in(array_keys(Ruangan::JENIS))],
            'gedung' => 'nullable|string|max:255',
            'lantai' => 'nullable|string|max:10',
            'penanggung_jawab' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string',
        ]);
    }
}
