{{-- Avatar inisial user. Param: $u, $ukuran --}}
@php $s = $ukuran ?? 38; @endphp
<span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-semibold flex-shrink-0 {{ $u->aktif ? '' : 'opacity-50' }}"
      style="width:{{ $s }}px;height:{{ $s }}px;background:{{ $u->warna_avatar }};font-size:{{ round($s * .36) }}px">{{ $u->inisial }}</span>
