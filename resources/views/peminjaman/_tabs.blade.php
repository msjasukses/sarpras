@php
    $tab = [
        ['peminjaman.index', 'Aktif (' . $statPinjam['aktif'] . ')', 'peminjaman.index'],
        ['peminjaman.persetujuan', 'Menunggu (' . $statPinjam['menunggu'] . ')', 'peminjaman.persetujuan'],
        ['peminjaman.riwayat', 'Riwayat', 'peminjaman.riwayat|peminjaman.riwayat-detail'],
        ['peminjaman.booking', 'Booking Ruangan', 'peminjaman.booking'],
    ];
@endphp
<ul class="nav nav-fill tab-pjm mb-3 flex-nowrap overflow-auto">
    @foreach ($tab as [$route, $label, $pola])
        <li class="nav-item"><a class="nav-link text-nowrap {{ request()->routeIs(...explode('|', $pola)) ? 'active' : '' }}" href="{{ route($route) }}">{{ $label }}</a></li>
    @endforeach
</ul>
