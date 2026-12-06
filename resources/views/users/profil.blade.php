@extends('layouts.app')
@section('title', 'Profil Saya')

@section('content')
@php $w = \App\Models\User::WARNA_ROLE[$item->role] ?? 'secondary'; @endphp
<div class="row g-3" style="max-width:1100px">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body d-flex gap-3 align-items-center border-bottom">
                @include('users._avatar', ['u' => $item, 'ukuran' => 60])
                <div>
                    <div class="fw-bold fs-5">{{ $item->name }}</div>
                    <span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis">{{ $item->role_label }}</span>
                    <span class="small text-muted ms-1">Login terakhir {{ $item->terakhir_login_at?->diffForHumans() ?? '-' }}</span>
                </div>
            </div>
            <form method="POST" action="{{ route('profil.update') }}" class="card-body row g-3">@csrf @method('PUT')
                <div class="col-md-7">
                    <label class="form-label">Nama Lengkap</label>
                    <input name="name" value="{{ old('name', $item->name) }}" class="form-control" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label">NIP</label>
                    <input name="nip" value="{{ old('nip', $item->nip) }}" class="form-control">
                </div>
                <div class="col-md-7">
                    <label class="form-label">Email (untuk login)</label>
                    <input type="email" name="email" value="{{ old('email', $item->email) }}" class="form-control" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Telepon / WA</label>
                    <input name="telepon" value="{{ old('telepon', $item->telepon) }}" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Jabatan</label>
                    <input name="jabatan" value="{{ old('jabatan', $item->jabatan) }}" class="form-control">
                </div>
                <div class="col-12"><button class="btn btn-primary">Simpan Profil</button></div>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-key me-1"></i> Ganti Password</div>
            <form method="POST" action="{{ route('profil.password') }}" class="card-body">@csrf @method('PUT')
                <label class="form-label small">Password lama</label>
                <input type="password" name="password_lama" class="form-control mb-2" autocomplete="current-password" required>
                <label class="form-label small">Password baru</label>
                <input type="password" name="password" class="form-control mb-2" autocomplete="new-password" required>
                <label class="form-label small">Ulangi password baru</label>
                <input type="password" name="password_confirmation" class="form-control mb-2" autocomplete="new-password" required>
                <div class="form-text mb-2">Minimal 8 karakter, berisi huruf dan angka.</div>
                <button class="btn btn-outline-primary w-100">Ganti Password</button>
            </form>
        </div>
        <div class="card">
            <div class="card-body small">
                <div class="fw-semibold mb-1">Hak akses Anda</div>
                <div class="text-muted">{{ \App\Models\User::HAK_AKSES[$item->role] ?? '-' }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
