@php $w = \App\Models\Pemeliharaan::WARNA_STATUS[$status] ?? 'secondary'; @endphp
<span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis" title="{{ \App\Models\Pemeliharaan::STATUS[$status] ?? $status }}"><i class="bi bi-circle-fill" style="font-size:.4rem"></i>{{ \App\Models\Pemeliharaan::STATUS_SINGKAT[$status] ?? $status }}</span>
