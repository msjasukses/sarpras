{{-- Satu kartu berkas dokumentasi. Param: $d, $kecil --}}
<div class="border rounded-3 overflow-hidden h-100 bg-white position-relative">
    <a href="{{ $d->url }}" target="_blank" class="d-block ratio ratio-4x3 bg-body-tertiary" title="{{ $d->nama_asli }}">
        @if ($d->is_gambar)
            <img src="{{ $d->url }}" alt="{{ $d->judul }}" class="object-fit-cover" loading="lazy">
        @else
            <span class="d-flex align-items-center justify-content-center text-danger fs-1"><i class="bi bi-file-earmark-pdf"></i></span>
        @endif
    </a>
    <div class="p-1 px-2 small lh-sm">
        <div class="text-truncate fw-medium" style="font-size:.75rem">{{ $d->jenis_label }}</div>
        @unless ($kecil ?? false)
            <div class="text-truncate text-muted" style="font-size:.72rem">{{ $d->judul ?: $d->nama_asli }}</div>
            <div class="text-truncate" style="font-size:.72rem">
                @if ($d->inventaris)<a href="{{ route('inventaris.show', $d->inventaris) }}">{{ $d->inventaris->kode }}</a>@endif
                @if ($d->penerimaan)<a href="{{ route('penerimaan.show', $d->penerimaan) }}">{{ $d->penerimaan->nomor }}</a>@elseif ($d->pengadaan)<a href="{{ route('pengadaan.show', $d->pengadaan) }}">{{ $d->pengadaan->nomor }}</a>@endif
            </div>
            <div class="text-muted" style="font-size:.7rem">{{ tgl($d->created_at, 'd M Y') }} · {{ $d->ukuran_label }}</div>
        @endunless
    </div>
    <form method="POST" action="{{ route('dokumentasi.destroy', $d) }}" class="position-absolute top-0 end-0 m-1" data-confirm="Hapus berkas ini?">
        @csrf @method('DELETE')
        <button class="btn btn-sm btn-light py-0 px-1 opacity-75" title="Hapus"><i class="bi bi-trash text-danger"></i></button>
    </form>
</div>
