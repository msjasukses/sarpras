@extends('layouts.app')
@section('title', 'Stok Opname ' . $item->nomor)
@section('actions')
    @if ($item->isFinal())
        <a href="{{ route('laporan.opname', [$item, 'cetak' => 1]) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak Berita Acara</a>
        <a href="{{ route('laporan.opname', [$item, 'export' => 'csv']) }}" class="btn btn-outline-success"><i class="bi bi-filetype-csv"></i> Excel (CSV)</a>
    @else
        <a href="{{ route('opname.edit', $item) }}" class="btn btn-secondary"><i class="bi bi-pencil"></i> Lanjutkan Hitung</a>
        <form method="POST" action="{{ route('opname.final', $item) }}" data-confirm="Finalisasi stok opname? Stok sistem akan disesuaikan dengan stok fisik.">
            @csrf <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Finalisasi</button>
        </form>
    @endif
@endsection

@section('content')
<div class="card mb-3">
    <div class="card-body row">
        <div class="col-md-3"><div class="text-muted small">Tanggal</div>{{ tgl($item->tanggal) }}</div>
        <div class="col-md-3"><div class="text-muted small">Petugas</div>{{ $item->petugas }}</div>
        <div class="col-md-3"><div class="text-muted small">Status</div>@if ($item->isFinal())<span class="badge text-bg-success">Final</span>@else<span class="badge text-bg-secondary">Draft</span>@endif</div>
        <div class="col-md-3"><div class="text-muted small">Dibuat oleh</div>{{ $item->user?->name ?? '-' }}</div>
        @if ($item->catatan)<div class="col-12 mt-2"><div class="text-muted small">Catatan</div>{{ $item->catatan }}</div>@endif
    </div>
</div>
@include('opname._detail', ['detail' => $item->detail])
@endsection
