@php $w = \App\Models\Pengadaan::WARNA[$status] ?? 'secondary'; @endphp
<span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis" title="{{ \App\Models\Pengadaan::STATUS[$status] ?? $status }}"><i class="bi bi-circle-fill" style="font-size:.4rem"></i>{{ \App\Models\Pengadaan::STATUS_SINGKAT[$status] ?? $status }}</span>
