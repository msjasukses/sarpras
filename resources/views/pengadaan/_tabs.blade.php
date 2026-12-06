@php
    $tab = [
        ['pengadaan.index', 'Pengajuan', 'pengadaan.index'],
        ['pengadaan.persetujuan', 'Persetujuan', 'pengadaan.persetujuan'],
        ['penerimaan.index', 'Penerimaan', 'penerimaan.*'],
        ['supplier.index', 'Supplier', 'supplier.*'],
        ['dokumentasi.index', 'Dokumentasi', 'dokumentasi.*'],
    ];
@endphp
<ul class="nav nav-fill tab-pgd mb-3 flex-nowrap overflow-auto">
    @foreach ($tab as [$route, $label, $pola])
        <li class="nav-item">
            <a class="nav-link text-nowrap {{ request()->routeIs($pola) ? 'active' : '' }}" href="{{ route($route) }}">
                {{ $label }}
                @if ($route === 'pengadaan.persetujuan' && ($jumlahMenungguPengadaan ?? 0))<span class="badge rounded-pill text-bg-warning">{{ $jumlahMenungguPengadaan }}</span>@endif
            </a>
        </li>
    @endforeach
</ul>
