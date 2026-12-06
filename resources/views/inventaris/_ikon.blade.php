{{-- Thumbnail aset: foto bila ada, jika tidak ikon kategori berwarna. Param: $aset, $ukuran (px) --}}
@php $u = $ukuran ?? 40; $k = $aset->kategori; @endphp
@if ($aset->foto)
    <img src="{{ $aset->foto_url }}" alt="" class="flex-shrink-0 object-fit-cover" style="width:{{ $u }}px;height:{{ $u }}px;border-radius:{{ $u > 48 ? 14 : 10 }}px">
@else
    <span class="flex-shrink-0 d-inline-flex align-items-center justify-content-center text-bg-{{ $k?->warna_class ?? 'secondary' }}"
          style="width:{{ $u }}px;height:{{ $u }}px;border-radius:{{ $u > 48 ? 14 : 10 }}px;font-size:{{ round($u * .45) }}px">
        <i class="bi {{ $k?->ikon_class ?? 'bi-box-seam' }}"></i>
    </span>
@endif
