@extends('layouts.app')
@php $diriSendiri = $item->exists && $item->is(auth()->user()); @endphp
@section('title', $item->exists ? 'Ubah Akun ' . $item->name : 'Tambah User')
@section('actions')
    <a href="{{ $item->exists ? route('users.show', $item) : route('users.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Kembali</a>
@endsection

@section('content')
<form method="POST" action="{{ $item->exists ? route('users.update', $item) : route('users.store') }}" autocomplete="off">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <div class="row g-3" style="max-width:1100px">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Data Pengguna</div>
                <div class="card-body row g-3">
                    <div class="col-md-7">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input name="name" value="{{ old('name', $item->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">NIP</label>
                        <input name="nip" value="{{ old('nip', $item->nip) }}" class="form-control">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label">Email (untuk login) <span class="text-danger">*</span></label>
                        <input type="email" name="email" value="{{ old('email', $item->email) }}" class="form-control" required autocomplete="off">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Telepon / WA</label>
                        <input name="telepon" value="{{ old('telepon', $item->telepon) }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Jabatan</label>
                        <input name="jabatan" value="{{ old('jabatan', $item->jabatan) }}" class="form-control" list="jabatan" placeholder="Mis. Waka Sarpras">
                        <datalist id="jabatan"><option>Kepala Sekolah</option><option>Waka Sarpras</option><option>Staf Sarpras</option><option>Kepala Tata Usaha</option><option>Kepala Laboratorium</option><option>Bendahara</option></datalist>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">{{ $item->exists ? 'Ganti Password (opsional)' : 'Password Awal' }}</div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Password @unless ($item->exists)<span class="text-danger">*</span>@endunless</label>
                        <div class="input-group">
                            <input type="password" name="password" id="pw" class="form-control" autocomplete="new-password" @required(! $item->exists) placeholder="{{ $item->exists ? 'Kosongkan bila tidak diganti' : '' }}">
                            <button type="button" class="btn btn-outline-secondary" onclick="const p=document.getElementById('pw'),k=document.getElementById('pw2');const t=p.type==='password'?'text':'password';p.type=t;k.type=t" title="Tampilkan"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ulangi Password</label>
                        <input type="password" name="password_confirmation" id="pw2" class="form-control" autocomplete="new-password">
                    </div>
                    <div class="col-12 form-text mt-1">Minimal 8 karakter, berisi huruf dan angka.</div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Role &amp; Status</div>
                <div class="card-body">
                    @if ($diriSendiri)
                        <div class="alert alert-light border small">Anda sedang mengubah akun sendiri. Role dan status tidak dapat diubah agar Anda tidak terkunci.</div>
                    @endif
                    @foreach (\App\Models\User::ROLE as $k => $v)
                        @php $w = \App\Models\User::WARNA_ROLE[$k]; @endphp
                        <label class="d-flex gap-2 border rounded-3 p-2 mb-2 {{ $diriSendiri ? 'opacity-75' : '' }}" style="cursor:pointer">
                            <input type="radio" name="role" value="{{ $k }}" class="form-check-input mt-1" @checked(old('role', $item->role) === $k) @disabled($diriSendiri)>
                            <div>
                                <div class="fw-semibold small text-{{ $w }}-emphasis">{{ $v }}</div>
                                <div class="small text-muted">{{ \App\Models\User::HAK_AKSES[$k] }}</div>
                            </div>
                        </label>
                    @endforeach
                    @if ($diriSendiri)<input type="hidden" name="role" value="{{ $item->role }}">@endif
                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" name="aktif" value="1" id="aktif" @checked(old('aktif', $item->aktif)) @disabled($diriSendiri)>
                        <label class="form-check-label" for="aktif">Akun aktif (bisa login)</label>
                    </div>
                </div>
            </div>
            <button class="btn btn-primary w-100">{{ $item->exists ? 'Simpan Perubahan' : 'Buat Akun' }}</button>
        </div>
    </div>
</form>
@endsection
