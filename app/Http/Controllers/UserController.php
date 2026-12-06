<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Manajemen akun pengguna (khusus admin). */
class UserController extends Controller
{
    /** Tabel yang mencatat user_id pembuat data → dipakai untuk hitung aktivitas. */
    private const TABEL_AKTIVITAS = [
        'peminjaman' => 'Peminjaman', 'pemeliharaan' => 'Pemeliharaan', 'pengadaan' => 'Pengadaan', 'penerimaan' => 'Penerimaan',
        'penghapusan' => 'Penghapusan', 'mutasi_aset' => 'Mutasi', 'riwayat_inventaris' => 'Perubahan aset',
        'mutasi_stok' => 'Mutasi stok', 'stok_opname' => 'Stok opname', 'dokumentasi' => 'Dokumentasi',
    ];

    public function index(Request $request)
    {
        $items = User::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")
                ->orWhere('nip', 'like', "%$s%")->orWhere('jabatan', 'like', "%$s%")))
            ->when($request->role, fn ($q, $v) => $q->where('role', $v))
            ->when($request->status === 'aktif', fn ($q) => $q->where('aktif', true))
            ->when($request->status === 'nonaktif', fn ($q) => $q->where('aktif', false))
            ->orderByDesc('aktif')->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'kepsek' THEN 2 ELSE 3 END")->orderBy('name')
            ->paginate(15)->withQueryString();

        $stat = [
            'total' => User::count(),
            'aktif' => User::where('aktif', true)->count(),
            'per_role' => User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role'),
            'login_7hari' => User::where('terakhir_login_at', '>=', now()->subDays(7))->count(),
        ];

        return view('users.index', compact('items', 'stat'));
    }

    public function create()
    {
        return view('users.form', ['item' => new User(['role' => 'petugas', 'aktif' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = User::create($data);
        return redirect()->route('users.show', $user)->with('success', "Akun {$user->name} dibuat. Sampaikan email & password awal kepada yang bersangkutan.");
    }

    public function show(User $user)
    {
        $aktivitas = collect(self::TABEL_AKTIVITAS)->map(fn ($label, $tabel) => [
            'label' => $label, 'jumlah' => DB::table($tabel)->where('user_id', $user->id)->count(),
        ])->filter(fn ($a) => $a['jumlah'] > 0);

        $persetujuan = collect([
            'Peminjaman' => DB::table('peminjaman')->where('disetujui_oleh', $user->id)->count(),
            'Pengadaan' => DB::table('pengadaan')->where('disetujui_oleh', $user->id)->count(),
            'Penghapusan' => DB::table('penghapusan')->where('disetujui_oleh', $user->id)->count(),
            'Mutasi' => DB::table('mutasi_aset')->where('disetujui_oleh', $user->id)->count(),
            'Berita acara ditandatangani' => DB::table('berita_acara')->where('ditandatangani_oleh', $user->id)->count(),
        ])->filter();

        $terakhir = \App\Models\RiwayatInventaris::with('inventaris')->where('user_id', $user->id)->latest('id')->take(8)->get();

        return view('users.show', ['item' => $user, 'aktivitas' => $aktivitas, 'persetujuan' => $persetujuan, 'terakhir' => $terakhir]);
    }

    public function edit(User $user)
    {
        return view('users.form', ['item' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if ($pesan = $this->cekAdminTerakhir($user, $data['role'], $data['aktif'])) {
            return back()->withInput()->with('error', $pesan);
        }
        $user->update($data);
        return redirect()->route('users.show', $user)->with('success', 'Data akun diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }
        if ($pesan = $this->cekAdminTerakhir($user, null, false)) {
            return back()->with('error', $pesan);
        }
        $jejak = collect(array_keys(self::TABEL_AKTIVITAS))->sum(fn ($t) => DB::table($t)->where('user_id', $user->id)->count());
        if ($jejak > 0) {
            $user->update(['aktif' => false]);
            return redirect()->route('users.index')->with('success', "{$user->name} sudah mencatat {$jejak} data, jadi akunnya dinonaktifkan (tidak dihapus) agar jejak pencatatan tetap utuh.");
        }
        $user->delete();
        return redirect()->route('users.index')->with('success', "Akun {$user->name} dihapus.");
    }

    public function toggleAktif(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        if ($user->aktif && ($pesan = $this->cekAdminTerakhir($user, null, false))) {
            return back()->with('error', $pesan);
        }
        $user->update(['aktif' => ! $user->aktif]);
        return back()->with('success', "Akun {$user->name} " . ($user->aktif ? 'diaktifkan kembali.' : 'dinonaktifkan; ia tidak bisa login lagi.'));
    }

    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]],
            ['password.confirmed' => 'Konfirmasi password tidak sama.']);
        $user->update(['password' => $data['password']]);
        return back()->with('success', "Password {$user->name} diganti. Sampaikan password baru secara langsung, jangan lewat grup.");
    }

    /** Cegah sistem kehilangan admin aktif terakhir. */
    private function cekAdminTerakhir(User $user, ?string $roleBaru, bool $aktifBaru): ?string
    {
        if ($user->role !== 'admin' || ! $user->aktif) {
            return null;
        }
        $tetapAdmin = ($roleBaru ?? 'admin') === 'admin' && $aktifBaru;
        $adminLain = User::where('role', 'admin')->where('aktif', true)->where('id', '!=', $user->id)->exists();
        return ! $tetapAdmin && ! $adminLain ? 'Harus ada minimal satu admin aktif. Jadikan user lain admin terlebih dahulu.' : null;
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $diriSendiri = $user && $user->is($request->user());
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLE))],
            'nip' => 'nullable|string|max:30',
            'jabatan' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:50',
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['password.confirmed' => 'Konfirmasi password tidak sama.', 'email.unique' => 'Email ini sudah dipakai akun lain.']);

        $data['aktif'] = $request->boolean('aktif');
        if ($diriSendiri) {
            // Hindari admin mengunci dirinya sendiri
            $data['role'] = $user->role;
            $data['aktif'] = true;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        return $data;
    }
}
