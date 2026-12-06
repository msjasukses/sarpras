@extends('layouts.app')
@section('title', 'Perbaikan & Service Aset')
@include('pemeliharaan._header')

@section('content')
@include('pemeliharaan._statistik')
@include('pemeliharaan._tabs')
<div class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
        <span class="fw-semibold">Manajemen Teknisi</span>
        <span class="small text-muted">· {{ $items->count() }} teknisi</span>
        <div class="btn-group btn-group-sm ms-auto">
            @foreach (['' => 'Semua'] + \App\Models\Teknisi::JENIS as $k => $v)
                <a href="{{ route('teknisi.index', array_filter(['jenis' => $k, 'q' => request('q')])) }}" class="btn btn-outline-secondary {{ request('jenis', '') === $k ? 'active' : '' }}">{{ $k === 'vendor' ? 'Vendor' : ($k === 'internal' ? 'Internal' : $v) }}</a>
            @endforeach
        </div>
        <a href="{{ route('teknisi.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> Tambah Teknisi</a>
    </div>
</div>

<div class="row g-3">
    @forelse ($items as $t)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 {{ $t->aktif ? '' : 'opacity-75' }}">
                <div class="card-body">
                    <div class="d-flex gap-3 align-items-center">
                        <span class="avatar" style="width:48px;height:48px;background:{{ $t->warna }};font-size:1rem">{{ $t->inisial }}</span>
                        <div class="flex-grow-1 min-w-0">
                            <a href="{{ route('teknisi.show', $t) }}" class="fw-semibold text-decoration-none text-body">{{ $t->nama }}</a>
                            <div class="small text-muted">{{ $t->keahlian ?: '-' }}</div>
                            <div class="small">
                                <span class="pill bg-{{ $t->jenis === 'vendor' ? 'info' : 'primary' }}-subtle text-{{ $t->jenis === 'vendor' ? 'info' : 'primary' }}-emphasis">{{ $t->jenis === 'vendor' ? ($t->perusahaan ?: 'Vendor') : 'Internal' }}</span>
                                @unless ($t->aktif)<span class="pill bg-secondary-subtle text-secondary-emphasis">Nonaktif</span>@endunless
                            </div>
                        </div>
                    </div>
                    <div class="row g-2 text-center mt-3 small">
                        <div class="col-4"><div class="bg-body-tertiary rounded-3 p-2"><div class="fw-bold fs-6 text-warning-emphasis">{{ $t->tugas_proses }}</div><div class="text-muted" style="font-size:.7rem">Dikerjakan</div></div></div>
                        <div class="col-4"><div class="bg-body-tertiary rounded-3 p-2"><div class="fw-bold fs-6">{{ $t->tugas_aktif }}</div><div class="text-muted" style="font-size:.7rem">Tugas Aktif</div></div></div>
                        <div class="col-4"><div class="bg-body-tertiary rounded-3 p-2"><div class="fw-bold fs-6 text-success">{{ $t->tugas_selesai }}</div><div class="text-muted" style="font-size:.7rem">Selesai</div></div></div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between small text-muted">
                    <span>@if ($t->telepon)<i class="bi bi-telephone"></i> {{ $t->telepon }}@else - @endif</span>
                    <span>{{ rupiah($t->total_biaya ?? 0) }}</span>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card card-body text-center text-muted py-5">Belum ada teknisi. <a href="{{ route('teknisi.create') }}">Tambah teknisi pertama</a></div></div>
    @endforelse
</div>
@endsection
