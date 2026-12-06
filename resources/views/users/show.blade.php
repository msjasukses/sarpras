@extends('layouts.app')
@php $w = \App\Models\User::WARNA_ROLE[$item->role] ?? 'secondary'; $diriSendiri = $item->is(auth()->user()); @endphp
@section('title', 'Detail Pengguna')
@section('actions')
    <a href="{{ route('users.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Manajemen User</a>
    <a href="{{ route('users.edit', $item) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Ubah</a>
    @unless ($diriSendiri)
        <form method="POST" action="{{ route('users.aktif', $item) }}" data-confirm="{{ $item->aktif ? 'Nonaktifkan akun ini? Ia tidak akan bisa login.' : 'Aktifkan kembali akun ini?' }}">@csrf
            <button class="btn btn-outline-{{ $item->aktif ? 'warning' : 'success' }}"><i class="bi bi-{{ $item->aktif ? 'person-slash' : 'person-check' }}"></i> {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
        </form>
        @include('partials.delete', ['action' => route('users.destroy', $item), 'label' => 'Hapus',
            'confirm' => 'Hapus akun ' . $item->name . '? Bila ia sudah pernah mencatat data, akun hanya dinonaktifkan.'])
    @endunless
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body text-center">
                @include('users._avatar', ['u' => $item, 'ukuran' => 72])
                <h5 class="mt-2 mb-0">{{ $item->name }}</h5>
                <div class="small text-muted">{{ $item->email }}</div>
                <div class="mt-2 d-flex gap-1 justify-content-center">
                    <span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis">{{ $item->role_label }}</span>
                    <span class="pill bg-{{ $item->aktif ? 'success' : 'secondary' }}-subtle text-{{ $item->aktif ? 'success' : 'secondary' }}-emphasis">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
            </div>
            <table class="table table-sm mb-0 small">
                <tr><th class="ps-3" style="width:40%">Jabatan</th><td>{{ $item->jabatan ?: '-' }}</td></tr>
                <tr><th class="ps-3">NIP</th><td>{{ $item->nip ?: '-' }}</td></tr>
                <tr><th class="ps-3">Telepon</th><td>{{ $item->telepon ?: '-' }}</td></tr>
                <tr><th class="ps-3">Login terakhir</th><td>{{ $item->terakhir_login_at ? tgl($item->terakhir_login_at, 'd M Y H.i') : 'Belum pernah' }}</td></tr>
                <tr><th class="ps-3">Dibuat</th><td>{{ tgl($item->created_at, 'd M Y') }}</td></tr>
            </table>
        </div>

        @unless ($diriSendiri)
            <div class="card">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-key me-1"></i> Reset Password</div>
                <form method="POST" action="{{ route('users.password', $item) }}" class="card-body" autocomplete="off">@csrf @method('PUT')
                    <input type="password" name="password" class="form-control form-control-sm mb-2" placeholder="Password baru" autocomplete="new-password" required>
                    <input type="password" name="password_confirmation" class="form-control form-control-sm mb-2" placeholder="Ulangi password baru" autocomplete="new-password" required>
                    <button class="btn btn-sm btn-outline-primary w-100">Ganti Password</button>
                    <div class="form-text">Untuk pengguna yang lupa password. Minimal 8 karakter, huruf &amp; angka.</div>
                </form>
            </div>
        @else
            <a href="{{ route('profil.edit') }}" class="btn btn-outline-primary w-100">Ganti password saya</a>
        @endunless
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Hak Akses</div>
            <div class="card-body small">{{ \App\Models\User::HAK_AKSES[$item->role] ?? '-' }}</div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-white fw-semibold">Data yang Dicatat</div>
                    <ul class="list-group list-group-flush small">
                        @forelse ($aktivitas as $a)
                            <li class="list-group-item d-flex justify-content-between"><span>{{ $a['label'] }}</span><span class="fw-semibold">{{ angka($a['jumlah']) }}</span></li>
                        @empty
                            <li class="list-group-item text-muted">Belum ada data yang dicatat.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-white fw-semibold">Persetujuan yang Diberikan</div>
                    <ul class="list-group list-group-flush small">
                        @forelse ($persetujuan as $label => $n)
                            <li class="list-group-item d-flex justify-content-between"><span>{{ $label }}</span><span class="fw-semibold">{{ angka($n) }}</span></li>
                        @empty
                            <li class="list-group-item text-muted">Belum pernah memberi persetujuan.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">Perubahan Aset Terakhir oleh {{ $item->name }}</div>
            <ul class="list-group list-group-flush small">
                @forelse ($terakhir as $r)
                    <li class="list-group-item d-flex gap-2">
                        <span class="text-muted text-nowrap">{{ tgl($r->created_at, 'd M Y H.i') }}</span>
                        <span class="fw-semibold">{{ $r->jenis_label }}</span>
                        <span class="text-truncate">@if ($r->inventaris)<a href="{{ route('inventaris.show', $r->inventaris) }}">{{ $r->inventaris->kode }}</a> {{ $r->inventaris->nama }}@endif</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Belum ada.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
