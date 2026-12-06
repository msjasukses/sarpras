@php
    $tab = [
        ['penghapusan.index', 'Penghapusan (' . $statHps['penghapusan_total'] . ')', 'penghapusan.index|penghapusan.persetujuan'],
        ['mutasi.index', 'Mutasi (' . $statHps['mutasi_total'] . ')', 'mutasi.index'],
        ['berita-acara.index', 'Berita Acara', 'berita-acara.index'],
        ['penghapusan.rekap', 'Rekap Laporan', 'penghapusan.rekap'],
    ];
@endphp
<ul class="nav nav-fill tab-hps mb-3 flex-nowrap overflow-auto">
    @foreach ($tab as [$route, $label, $pola])
        <li class="nav-item"><a class="nav-link text-nowrap {{ request()->routeIs(...explode('|', $pola)) ? 'active' : '' }}" href="{{ route($route) }}">{{ $label }}</a></li>
    @endforeach
</ul>
