@extends('layouts.app')
@section('title', 'Pengadaan & Penerimaan Aset')
@include('pengadaan._header', ['cariPlaceholder' => 'Cari supplier...'])

@section('content')
@include('pengadaan._tabs')
<div class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
        <span class="fw-semibold">Manajemen Supplier</span>
        <span class="small text-muted">· {{ $items->total() }} supplier</span>
        <div class="btn-group btn-group-sm ms-auto">
            @foreach (['' => 'Semua', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $k => $v)
                <a href="{{ route('supplier.index', array_filter(['status' => $k, 'q' => request('q')])) }}" class="btn btn-outline-secondary {{ request('status', '') === $k ? 'active' : '' }}">{{ $v }}</a>
            @endforeach
        </div>
        <a href="{{ route('supplier.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Supplier</a>
    </div>
</div>

<div class="row g-3">
    @forelse ($items as $s)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 {{ $s->aktif ? '' : 'opacity-75' }}">
                <div class="card-body">
                    <div class="d-flex gap-3 align-items-start">
                        <span class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary-emphasis fw-bold flex-shrink-0" style="width:46px;height:46px;border-radius:12px">
                            {{ strtoupper(mb_substr(preg_replace('/^(PT|CV|UD|TB|TK)\.?\s+/i', '', $s->nama), 0, 2)) }}
                        </span>
                        <div class="flex-grow-1 min-w-0">
                            <a href="{{ route('supplier.show', $s) }}" class="fw-semibold text-decoration-none text-body">{{ $s->nama }}</a>
                            @unless ($s->aktif)<span class="pill bg-secondary-subtle text-secondary-emphasis ms-1">Nonaktif</span>@endunless
                            <div class="small text-muted">{{ $s->bidang ?: '-' }}</div>
                        </div>
                        @if ($s->rating)<span class="bintang text-nowrap"><i class="bi bi-star-fill"></i> {{ str_replace('.', ',', $s->rating) }}</span>@endif
                    </div>
                    <div class="small mt-3">
                        @if ($s->kontak_person)<div><i class="bi bi-person text-muted"></i> {{ $s->kontak_person }}</div>@endif
                        @if ($s->telepon)<div><i class="bi bi-telephone text-muted"></i> {{ $s->telepon }}</div>@endif
                        @if ($s->email)<div class="text-truncate"><i class="bi bi-envelope text-muted"></i> {{ $s->email }}</div>@endif
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between small text-muted">
                    <span>{{ $s->penerimaan_count }} transaksi</span>
                    <span>{{ rupiah($nilai[$s->id] ?? 0) }}</span>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card card-body text-center text-muted py-5">Belum ada supplier.</div></div>
    @endforelse
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
