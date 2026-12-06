@php $c = \App\Models\Inventaris::WARNA_KONDISI[$kondisi] ?? 'secondary'; @endphp
<span class="pill bg-{{ $c }}-subtle text-{{ $c }}-emphasis"><i class="bi bi-circle-fill" style="font-size:.4rem"></i>{{ \App\Models\Inventaris::KONDISI[$kondisi] ?? $kondisi }}</span>
