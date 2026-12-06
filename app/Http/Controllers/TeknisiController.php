<?php

namespace App\Http\Controllers;

use App\Models\Pemeliharaan;
use App\Models\Teknisi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeknisiController extends Controller
{
    public function index(Request $request)
    {
        $items = Teknisi::denganBeban()
            ->withSum(['pemeliharaan as total_biaya' => fn ($q) => $q->where('status', 'selesai')], 'biaya')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nama', 'like', "%$s%")->orWhere('keahlian', 'like', "%$s%")->orWhere('perusahaan', 'like', "%$s%")))
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->orderByDesc('aktif')->orderBy('nama')->get();
        return view('teknisi.index', compact('items'));
    }

    public function create()
    {
        return view('teknisi.form', ['item' => new Teknisi(['jenis' => 'internal', 'aktif' => true])]);
    }

    public function store(Request $request)
    {
        $t = Teknisi::create($this->validated($request));
        return redirect()->route('teknisi.show', $t)->with('success', 'Teknisi berhasil ditambahkan.');
    }

    public function show(Teknisi $teknisi)
    {
        $teknisi->loadCount([
            'pemeliharaan as tugas_aktif' => fn ($w) => $w->whereIn('status', Pemeliharaan::STATUS_AKTIF),
            'pemeliharaan as tugas_selesai' => fn ($w) => $w->where('status', 'selesai'),
        ]);
        $aktif = $teknisi->pemeliharaan()->with(['inventaris', 'ruangan'])->whereIn('status', Pemeliharaan::STATUS_AKTIF)->urutPrioritas()->orderBy('tanggal')->get();
        $selesai = $teknisi->pemeliharaan()->with(['inventaris', 'ruangan'])->where('status', 'selesai')->latest('tanggal_selesai')->paginate(10);
        $semuaSelesai = $teknisi->pemeliharaan()->where('status', 'selesai')->get(['tanggal', 'tanggal_selesai', 'biaya']);
        $rataHari = $semuaSelesai->count() ? round($semuaSelesai->avg(fn ($p) => $p->tanggal->diffInDays($p->tanggal_selesai)), 1) : null;

        return view('teknisi.show', ['item' => $teknisi, 'aktif' => $aktif, 'selesai' => $selesai, 'rataHari' => $rataHari, 'totalBiaya' => $semuaSelesai->sum('biaya')]);
    }

    public function edit(Teknisi $teknisi)
    {
        return view('teknisi.form', ['item' => $teknisi]);
    }

    public function update(Request $request, Teknisi $teknisi)
    {
        $teknisi->update($this->validated($request));
        return redirect()->route('teknisi.show', $teknisi)->with('success', 'Data teknisi diperbarui.');
    }

    public function destroy(Teknisi $teknisi)
    {
        if ($teknisi->pemeliharaan()->exists()) {
            $teknisi->update(['aktif' => false]);
            return redirect()->route('teknisi.index')->with('success', 'Teknisi punya riwayat pekerjaan, jadi dinonaktifkan (tidak dihapus).');
        }
        $teknisi->delete();
        return redirect()->route('teknisi.index')->with('success', 'Teknisi dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'keahlian' => 'nullable|string|max:255',
            'jenis' => ['required', Rule::in(array_keys(Teknisi::JENIS))],
            'perusahaan' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'catatan' => 'nullable|string',
        ]);
        $data['aktif'] = $request->boolean('aktif');
        return $data;
    }
}
