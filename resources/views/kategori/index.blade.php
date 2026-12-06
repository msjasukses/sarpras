@extends('layouts.app')
@section('title', 'Kategori & Klasifikasi Aset')
@section('actions')
    <a href="{{ route('kategori.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Kategori</a>
@endsection

@section('content')
<div class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center small">
        <span class="text-muted me-1"><i class="bi bi-diagram-3"></i> Golongan (KIB):</span>
        <a href="{{ route('kategori.index') }}" class="btn btn-sm {{ request('golongan') ? 'btn-outline-secondary' : 'btn-dark' }}">Semua</a>
        @foreach (\App\Models\Kategori::GOLONGAN as $g => $namaGol)
            <a href="{{ route('kategori.index', ['golongan' => $g]) }}" class="btn btn-sm {{ request('golongan') === $g ? 'btn-dark' : 'btn-outline-secondary' }}" title="{{ $namaGol }}">KIB {{ $g }}</a>
        @endforeach
    </div>
</div>

@forelse ($perGolongan as $gol => $daftar)
    <h6 class="text-muted text-uppercase small fw-semibold mt-2 mb-2">{{ \App\Models\Kategori::GOLONGAN[$gol] ?? 'Belum diklasifikasikan' }}</h6>
    <div class="row g-3 mb-3">
        @foreach ($daftar as $k)
            @php $unit = (int) $k->total_unit; $persen = $unit ? round($k->unit_baik / $unit * 100) : 0; @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex gap-3 align-items-start">
                            <span class="d-inline-flex align-items-center justify-content-center text-bg-{{ $k->warna_class }} flex-shrink-0" style="width:48px;height:48px;border-radius:12px;font-size:1.3rem"><i class="bi {{ $k->ikon_class }}"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('inventaris.index', ['kategori_id' => $k->id]) }}" class="fw-semibold text-decoration-none text-body">{{ $k->nama }}</a>
                                    @if ($k->kode)<span class="font-monospace small bg-body-tertiary px-2 rounded">{{ $k->kode }}</span>@endif
                                </div>
                                <div class="small text-muted">{{ $k->inventaris_count }} jenis · {{ angka($unit) }} unit · {{ rupiah($nilai[$k->id] ?? 0) }}</div>
                            </div>
                        </div>
                        <div class="progress mt-3" style="height:6px" title="{{ $persen }}% kondisi baik">
                            <div class="progress-bar bg-success" style="width:{{ $persen }}%"></div>
                            <div class="progress-bar bg-warning" style="width:{{ $unit ? 100 - $persen : 0 }}%"></div>
                        </div>
                        <div class="d-flex justify-content-between small mt-1">
                            <span class="text-muted">{{ $unit ? $persen . '% baik · ' . angka($k->unit_rusak) . ' perlu perhatian' : 'Belum ada aset' }}</span>
                        </div>
                        @if ($k->keterangan)<div class="small text-muted mt-2">{{ $k->keterangan }}</div>@endif
                    </div>
                    <div class="card-footer bg-white d-flex gap-2 justify-content-end">
                        <a href="{{ route('inventaris.create', ['kategori_id' => $k->id]) }}" class="btn btn-sm btn-outline-primary me-auto"><i class="bi bi-plus"></i> Aset</a>
                        <a href="{{ route('kategori.edit', $k) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('kategori.destroy', $k)])
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@empty
    <div class="card card-body text-center text-muted py-5">Belum ada kategori.</div>
@endforelse
@endsection
