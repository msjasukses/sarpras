@extends('layouts.app')
@section('title', 'Manajemen User')
@section('actions')
    <form class="position-relative">
        @foreach (request()->only('role', 'status') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <i class="bi bi-search position-absolute text-muted" style="left:.75rem;top:50%;transform:translateY(-50%)"></i>
        <input name="q" value="{{ request('q') }}" class="form-control ps-5" style="width:240px" placeholder="Cari nama, email, NIP...">
    </form>
    <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> Tambah User</a>
@endsection

@push('styles')
<style>
    .stat-card .stat-icon { width: 44px; height: 44px; border-radius: 12px; font-size: 1.25rem; }
    .stat-card .angka { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }
    .tbl-user th { font-size: .72rem !important; text-transform: uppercase; letter-spacing: .04em; color: #64748b; background: #f8fafc; }
    .tbl-user td { font-size: .86rem; }
</style>
@endpush

@section('content')
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 stat-card"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-primary-subtle text-primary d-flex align-items-center justify-content-center"><i class="bi bi-people"></i></div>
            <div><div class="angka">{{ $stat['total'] }}</div><div class="small text-muted">Total Akun</div><div class="small text-success">{{ $stat['aktif'] }} aktif</div></div>
        </div></div>
    </div>
    @foreach (\App\Models\User::ROLE as $k => $v)
        @php $w = \App\Models\User::WARNA_ROLE[$k]; @endphp
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('users.index', ['role' => $k]) }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
                <div class="stat-icon bg-{{ $w }}-subtle text-{{ $w }} d-flex align-items-center justify-content-center"><i class="bi bi-{{ ['admin' => 'shield-lock', 'kepsek' => 'award', 'petugas' => 'person-badge'][$k] }}"></i></div>
                <div><div class="angka">{{ $stat['per_role'][$k] ?? 0 }}</div><div class="small text-muted">{{ $v }}</div></div>
            </div></a>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-xl-8 col-xxl-9">
        <div class="card">
            <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center py-3">
                <span class="fw-semibold">Daftar Pengguna</span>
                <div class="btn-group btn-group-sm ms-2">
                    @foreach (['' => 'Semua role'] + \App\Models\User::ROLE as $k => $v)
                        <a href="{{ route('users.index', array_filter(['role' => $k] + request()->only('q', 'status'))) }}" class="btn btn-outline-secondary {{ request('role', '') === $k ? 'active' : '' }}">{{ $k === 'petugas' ? 'Petugas' : $v }}</a>
                    @endforeach
                </div>
                <div class="btn-group btn-group-sm">
                    @foreach (['' => 'Semua', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $k => $v)
                        <a href="{{ route('users.index', array_filter(['status' => $k] + request()->only('q', 'role'))) }}" class="btn btn-outline-secondary {{ request('status', '') === $k ? 'active' : '' }}">{{ $v }}</a>
                    @endforeach
                </div>
                <span class="small text-muted ms-auto">{{ $stat['login_7hari'] }} login dalam 7 hari terakhir</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-user">
                    <thead><tr><th class="ps-3">Pengguna</th><th>Role</th><th>Jabatan / NIP</th><th>Kontak</th><th>Login Terakhir</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($items as $u)
                        @php $w = \App\Models\User::WARNA_ROLE[$u->role] ?? 'secondary'; @endphp
                        <tr class="{{ $u->aktif ? '' : 'text-muted' }}">
                            <td class="ps-3" style="min-width:200px">
                                <a href="{{ route('users.show', $u) }}" class="d-flex gap-2 align-items-center text-decoration-none text-body">
                                    @include('users._avatar', ['u' => $u])
                                    <div class="lh-sm">
                                        <div class="fw-semibold">{{ $u->name }} @if ($u->is(auth()->user()))<span class="badge text-bg-light">Anda</span>@endif</div>
                                        <div class="small text-muted">{{ $u->email }}</div>
                                    </div>
                                </a>
                            </td>
                            <td><span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis">{{ $u->role_label }}</span></td>
                            <td class="small">{{ $u->jabatan ?: '-' }}@if ($u->nip)<div class="text-muted">NIP {{ $u->nip }}</div>@endif</td>
                            <td class="small">{{ $u->telepon ?: '-' }}</td>
                            <td class="small text-nowrap">{{ $u->terakhir_login_at ? $u->terakhir_login_at->diffForHumans() : 'Belum pernah' }}</td>
                            <td>
                                @if ($u->aktif)<span class="pill bg-success-subtle text-success-emphasis"><i class="bi bi-circle-fill" style="font-size:.4rem"></i>Aktif</span>
                                @else<span class="pill bg-secondary-subtle text-secondary-emphasis"><i class="bi bi-circle-fill" style="font-size:.4rem"></i>Nonaktif</span>@endif
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-outline-secondary" title="Ubah"><i class="bi bi-pencil"></i></a>
                                @unless ($u->is(auth()->user()))
                                    <form method="POST" action="{{ route('users.aktif', $u) }}" class="d-inline" data-confirm="{{ $u->aktif ? 'Nonaktifkan akun ' . $u->name . '? Ia tidak akan bisa login.' : 'Aktifkan kembali akun ' . $u->name . '?' }}">@csrf
                                        <button class="btn btn-sm btn-outline-{{ $u->aktif ? 'warning' : 'success' }}" title="{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}"><i class="bi bi-{{ $u->aktif ? 'person-slash' : 'person-check' }}"></i></button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Tidak ada pengguna yang cocok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end py-2">{{ $items->links() }}</div>
        </div>
    </div>
    <div class="col-xl-4 col-xxl-3">
        <div class="card">
            <div class="card-body">
                <div class="fw-semibold mb-3"><i class="bi bi-shield-check me-1"></i> Hak Akses per Role</div>
                @foreach (\App\Models\User::HAK_AKSES as $k => $v)
                    @php $w = \App\Models\User::WARNA_ROLE[$k]; @endphp
                    <div class="border-start border-3 border-{{ $w }} ps-2 mb-3">
                        <div class="fw-semibold small text-{{ $w }}-emphasis">{{ \App\Models\User::ROLE[$k] }}</div>
                        <div class="small text-muted">{{ $v }}</div>
                    </div>
                @endforeach
                <div class="small text-muted border-top pt-2">
                    <i class="bi bi-info-circle"></i> Akun nonaktif tidak bisa login dan langsung dikeluarkan bila sedang masuk. Data yang pernah dicatat tetap tersimpan.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
