@php
    $tab = [
        ['pemeliharaan.index', 'Kerusakan (' . $statPml['kerusakan'] . ')', 'pemeliharaan.index'],
        ['pemeliharaan.jadwal', 'Pemeliharaan Rutin', 'pemeliharaan.jadwal'],
        ['pemeliharaan.perbaikan', 'Perbaikan', 'pemeliharaan.perbaikan'],
        ['teknisi.index', 'Teknisi', 'teknisi.index'],
        ['pemeliharaan.riwayat', 'Riwayat', 'pemeliharaan.riwayat'],
    ];
@endphp
<ul class="nav nav-fill tab-pml mb-3 flex-nowrap overflow-auto">
    @foreach ($tab as [$route, $label, $pola])
        <li class="nav-item"><a class="nav-link text-nowrap {{ request()->routeIs($pola) ? 'active' : '' }}" href="{{ route($route) }}">{{ $label }}</a></li>
    @endforeach
</ul>
