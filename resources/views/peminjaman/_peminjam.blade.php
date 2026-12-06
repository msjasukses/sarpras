{{-- Avatar + nama peminjam. Param: $p --}}
<div class="d-flex gap-2 align-items-center">
    <span class="avatar" style="background:{{ $p->warna_avatar }}">{{ $p->inisial }}</span>
    <div class="lh-sm">
        <div class="fw-semibold">{{ $p->peminjam }}</div>
        <div class="text-muted" style="font-size:.75rem">{{ $p->kategori_label }}{{ $p->unit ? ' · ' . $p->unit : '' }}</div>
    </div>
</div>
