<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif; }
        .card { border-radius: 12px; }
        .card > .card-header:first-child { border-radius: 12px 12px 0 0; }
        .pill { display: inline-flex; align-items: center; gap: .25rem; padding: .2rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 500; white-space: nowrap; }
        .sidebar { width: 250px; height: 100vh; overflow-y: auto; background: #1e293b; position: fixed; top: 0; left: 0; z-index: 1030; transition: transform .2s; }
        .sidebar .brand { color: #fff; font-weight: 700; font-size: 1.15rem; padding: 1rem 1.25rem; border-bottom: 1px solid rgba(255,255,255,.08); }
        .sidebar .nav-link { display: flex; align-items: center; gap: .25rem; width: 100%; text-align: left; color: #cbd5e1; padding: .55rem 1.25rem; border-radius: 0; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,.06); color: #fff; }
        .sidebar .nav-link.active { background: #2563eb; color: #fff; }
        .sidebar .nav-link i { width: 1.4rem; flex-shrink: 0; }
        .sidebar .nav-link:focus-visible { outline: 2px solid #93c5fd; outline-offset: -2px; box-shadow: none; }
        .sidebar .nav-induk.berisi-aktif { color: #fff; font-weight: 600; }
        .sidebar .nav-induk .panah { width: auto; font-size: .75rem; transition: transform .2s; }
        .sidebar .nav-induk:not(.collapsed) .panah { transform: rotate(180deg); }
        .sidebar .nav-induk:not(.collapsed) .badge { display: none; }
        .sidebar .submenu { background: rgba(0,0,0,.18); padding: .25rem 0; }
        .sidebar .submenu .nav-link { padding: .45rem 1rem .45rem 2rem; font-size: .875rem; }
        .main { margin-left: 250px; }
        .card { border: 0; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .stat-icon { width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
        .table th { white-space: nowrap; font-size: .85rem; background: #f8fafc; }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: none; }
            .main { margin-left: 0; }
        }
    </style>
    @stack('styles')
</head>
<body>
@php
    // Item: [route, ikon, label, pola route aktif, jumlah lencana]. Grup: label, icon, items (submenu dropdown).
    $menu = [
        ['dashboard', 'bi-speedometer2', 'Dashboard', 'dashboard'],
        ['label' => 'Inventaris', 'icon' => 'bi-box-seam', 'items' => [
            ['inventaris.index', 'bi-grid', 'Katalog Aset', 'inventaris.index|inventaris.create|inventaris.show|inventaris.edit|inventaris.mutasi'],
            ['kategori.index', 'bi-tags', 'Kategori & Klasifikasi', 'kategori.*'],
            ['inventaris.qr', 'bi-qr-code', 'QR Code & Label', 'inventaris.qr'],
            ['inventaris.riwayat', 'bi-clock-history', 'Riwayat Perubahan', 'inventaris.riwayat'],
            ['ruangan.index', 'bi-door-open', 'Data Ruangan', 'ruangan.*'],
            ['gedung.index', 'bi-buildings', 'Peta 3D Gedung', 'gedung.*'],
        ]],
        ['label' => 'Sirkulasi', 'icon' => 'bi-arrow-repeat', 'items' => [
            ['peminjaman.index', 'bi-arrow-repeat', 'Data Peminjaman Aset', 'peminjaman.index|peminjaman.create|peminjaman.edit|peminjaman.kembali'],
            ['peminjaman.persetujuan', 'bi-check2-square', 'Persetujuan Peminjaman', 'peminjaman.persetujuan', $jumlahMenungguPeminjaman ?? 0],
            ['peminjaman.riwayat', 'bi-clock-history', 'Riwayat Peminjaman', 'peminjaman.riwayat'],
            ['peminjaman.riwayat-detail', 'bi-person-lines-fill', 'Detail Riwayat', 'peminjaman.riwayat-detail|peminjaman.show'],
            ['peminjaman.booking', 'bi-calendar-week', 'Jadwal & Booking Ruang', 'peminjaman.booking|peminjaman.jadwal'],
        ]],
        ['label' => 'Barang Habis Pakai', 'icon' => 'bi-basket', 'items' => [
            ['bhp.index', 'bi-basket', 'Data Barang & Stok', 'bhp.*'],
            ['opname.index', 'bi-clipboard-check', 'Stok Opname', 'opname.*'],
        ]],
        ['label' => 'Pemeliharaan', 'icon' => 'bi-tools', 'items' => [
            ['pemeliharaan.index', 'bi-exclamation-octagon', 'Pencatatan Kerusakan', 'pemeliharaan.index|pemeliharaan.create|pemeliharaan.show|pemeliharaan.edit', $jumlahKerusakanBaru ?? 0],
            ['pemeliharaan.jadwal', 'bi-calendar-check', 'Jadwal Pemeliharaan Rutin', 'pemeliharaan.jadwal'],
            ['pemeliharaan.perbaikan', 'bi-tools', 'Manajemen Perbaikan', 'pemeliharaan.perbaikan'],
            ['teknisi.index', 'bi-person-gear', 'Manajemen Teknisi', 'teknisi.*'],
            ['pemeliharaan.riwayat', 'bi-clock-history', 'Riwayat Pemeliharaan', 'pemeliharaan.riwayat'],
        ]],
        ['label' => 'Pengadaan', 'icon' => 'bi-cart-check', 'items' => [
            ['pengadaan.index', 'bi-journal-plus', 'Pengajuan Kebutuhan', 'pengadaan.index|pengadaan.create|pengadaan.show|pengadaan.edit'],
            ['pengadaan.persetujuan', 'bi-check2-square', 'Persetujuan Pengadaan', 'pengadaan.persetujuan', $jumlahMenungguPengadaan ?? 0],
            ['penerimaan.index', 'bi-box-arrow-in-down', 'Pencatatan Penerimaan', 'penerimaan.*|pengadaan.terima'],
            ['supplier.index', 'bi-truck', 'Manajemen Supplier', 'supplier.*'],
            ['dokumentasi.index', 'bi-images', 'Foto & Dokumentasi', 'dokumentasi.*'],
        ]],
        ['label' => 'Penghapusan / Mutasi', 'icon' => 'bi-arrow-left-right', 'items' => [
            ['penghapusan.index', 'bi-trash3', 'Pengajuan Penghapusan', 'penghapusan.index|penghapusan.create|penghapusan.show'],
            ['penghapusan.persetujuan', 'bi-patch-check', 'Persetujuan Penghapusan', 'penghapusan.persetujuan', $jumlahMenungguPenghapusan ?? 0],
            ['mutasi.index', 'bi-arrow-left-right', 'Mutasi & Perpindahan', 'mutasi.*'],
            ['berita-acara.index', 'bi-file-earmark-check', 'Berita Acara Digital', 'berita-acara.*'],
            ['penghapusan.rekap', 'bi-bar-chart-line', 'Rekap & Laporan Mutasi', 'penghapusan.rekap'],
        ]],
        ['laporan.index', 'bi-file-earmark-bar-graph', 'Info Laporan', 'laporan.*'],
        ['label' => 'Pengaturan', 'icon' => 'bi-gear', 'items' => [
            ...(auth()->user()->isAdmin() ? [['users.index', 'bi-people', 'Manajemen User', 'users.*']] : []),
            ['profil.edit', 'bi-person-circle', 'Profil Saya', 'profil.*'],
        ]],
    ];
    $menuAktif = fn (array $m) => request()->routeIs(...explode('|', $m[3]));
@endphp
<nav class="sidebar d-flex flex-column" id="sidebar">
    <div class="brand"><i class="bi bi-building-gear me-2"></i>SARPRAS</div>
    <ul class="nav flex-column flex-nowrap py-2" id="menuSamping">
        @foreach ($menu as $i => $m)
            @if (isset($m['items']))
                @php
                    $terbuka = collect($m['items'])->contains($menuAktif);
                    $lencana = collect($m['items'])->sum(fn ($item) => $item[4] ?? 0);
                @endphp
                <li class="nav-item">
                    <button type="button" class="nav-link nav-induk {{ $terbuka ? 'berisi-aktif' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#submenu-{{ $i }}" aria-expanded="{{ $terbuka ? 'true' : 'false' }}" aria-controls="submenu-{{ $i }}">
                        <i class="bi {{ $m['icon'] }}"></i><span class="flex-grow-1">{{ $m['label'] }}</span>
                        @if ($lencana)<span class="badge rounded-pill text-bg-warning">{{ $lencana }}</span>@endif
                        <i class="bi bi-chevron-down panah"></i>
                    </button>
                    <div class="collapse {{ $terbuka ? 'show' : '' }}" id="submenu-{{ $i }}" data-bs-parent="#menuSamping">
                        <ul class="nav flex-column submenu">
                            @foreach ($m['items'] as $item)
                                <li class="nav-item">@include('layouts._menu-item', ['m' => $item])</li>
                            @endforeach
                        </ul>
                    </div>
                </li>
            @else
                <li class="nav-item">@include('layouts._menu-item')</li>
            @endif
        @endforeach
    </ul>
</nav>

<div class="main">
    <header class="navbar navbar-light bg-white border-bottom px-3 sticky-top">
        <button class="btn btn-outline-secondary d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('show')"><i class="bi bi-list"></i></button>
        <span class="fw-semibold d-none d-sm-inline">{{ config('app.name') }}</span>
        <div class="dropdown ms-auto">
            <a href="#" class="text-decoration-none text-dark dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}
                <span class="badge text-bg-{{ \App\Models\User::WARNA_ROLE[auth()->user()->role] ?? 'secondary' }}">{{ auth()->user()->role_label }}</span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('profil.edit') }}"><i class="bi bi-person me-1"></i>Profil &amp; Password</a></li>
                @if (auth()->user()->isAdmin())<li><a class="dropdown-item" href="{{ route('users.index') }}"><i class="bi bi-people me-1"></i>Manajemen User</a></li>@endif
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="dropdown-item"><i class="bi bi-box-arrow-right me-1"></i>Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    <main class="p-3 p-md-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h4 class="mb-0">@yield('title')</h4>
            <div class="d-flex flex-wrap gap-2">@yield('actions')</div>
        </div>
        @include('partials.alerts')
        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('submit', function (e) {
        const msg = e.target.dataset.confirm;
        if (msg && !confirm(msg)) e.preventDefault();
    });
</script>
@stack('scripts')
</body>
</html>
