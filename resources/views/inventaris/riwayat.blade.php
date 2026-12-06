@extends('layouts.app')
@section('title', 'Riwayat Perubahan Aset')
@section('actions')
    <a href="{{ route('laporan.mutasi', request()->only('jenis', 'ruangan_id', 'dari', 'sampai') + ['cetak' => 1]) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak</a>
    <a href="{{ route('laporan.mutasi', request()->only('jenis', 'ruangan_id', 'dari', 'sampai') + ['export' => 'csv']) }}" class="btn btn-outline-secondary"><i class="bi bi-download"></i> Export</a>
@endsection

@section('content')
@php
    $gaya = [
        'pencatatan' => ['secondary', 'bi-plus-circle'], 'pengadaan' => ['info', 'bi-cart-check'], 'pindah' => ['warning', 'bi-arrow-left-right'],
        'kondisi' => ['primary', 'bi-heart-pulse'], 'pecah' => ['warning', 'bi-scissors'], 'koreksi' => ['dark', 'bi-pencil'], 'mutasi' => ['info', 'bi-file-earmark-arrow-up'], 'penghapusan' => ['danger', 'bi-trash3'],
    ];
@endphp
<div class="row g-2 mb-3">
    @foreach (\App\Models\RiwayatInventaris::JENIS as $k => $v)
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('inventaris.riwayat', ['jenis' => $k]) }}" class="card card-body py-2 text-decoration-none text-body {{ request('jenis') === $k ? 'border border-primary' : '' }}">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-{{ $gaya[$k][0] }}-subtle text-{{ $gaya[$k][0] }}-emphasis" style="width:30px;height:30px"><i class="bi {{ $gaya[$k][1] }}"></i></span>
                    <div class="lh-sm"><div class="fw-bold">{{ $ringkas[$k] ?? 0 }}</div><div class="small text-muted" style="font-size:.72rem">{{ $v }}</div></div>
                </div>
            </a>
        </div>
    @endforeach
    <div class="col-12 small text-muted">Angka di atas: 30 hari terakhir.</div>
</div>

<form class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
        <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="max-width:200px" placeholder="Nama / kode aset">
        <select name="jenis" class="form-select form-select-sm w-auto">
            <option value="">Semua jenis</option>
            @foreach (\App\Models\RiwayatInventaris::JENIS as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>@endforeach
        </select>
        <select name="kategori_id" class="form-select form-select-sm w-auto">
            <option value="">Semua kategori</option>
            @foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(request('kategori_id') == $k->id)>{{ $k->nama }}</option>@endforeach
        </select>
        <select name="ruangan_id" class="form-select form-select-sm w-auto">
            <option value="">Semua ruangan</option>
            @foreach ($ruangan as $r)<option value="{{ $r->id }}" @selected(request('ruangan_id') == $r->id)>{{ $r->nama }}</option>@endforeach
        </select>
        <input type="date" name="dari" value="{{ request('dari') }}" class="form-control form-control-sm w-auto" title="Dari">
        <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control form-control-sm w-auto" title="Sampai">
        <button class="btn btn-primary btn-sm">Terapkan</button>
        <a href="{{ route('inventaris.riwayat') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
    </div>
</form>

<div class="card">
    <div class="card-body">
        @forelse ($items->groupBy(fn ($r) => $r->tanggal->toDateString()) as $tanggal => $grup)
            <div class="small fw-semibold text-muted text-uppercase mb-2 {{ $loop->first ? '' : 'mt-3' }}">{{ tgl($tanggal, 'l, d F Y') }}</div>
            @foreach ($grup as $r)
                @php [$w, $ikon] = $gaya[$r->jenis] ?? ['secondary', 'bi-dot']; @endphp
                <div class="d-flex gap-3 py-2 border-bottom">
                    <span class="flex-shrink-0 rounded-circle d-inline-flex align-items-center justify-content-center bg-{{ $w }}-subtle text-{{ $w }}-emphasis" style="width:34px;height:34px"><i class="bi {{ $ikon }}"></i></span>
                    @if ($r->inventaris) @include('inventaris._ikon', ['aset' => $r->inventaris, 'ukuran' => 34]) @endif
                    <div class="flex-grow-1 small">
                        <div>
                            @if ($r->inventaris)
                                <a href="{{ route('inventaris.show', $r->inventaris) }}" class="fw-semibold text-decoration-none">{{ $r->inventaris->nama }}</a>
                                <span class="font-monospace text-muted">{{ $r->inventaris->kode }}</span>
                            @else
                                <span class="text-muted">(aset dihapus)</span>
                            @endif
                            · <span class="fw-medium text-{{ $w }}-emphasis">{{ $r->jenis_label }}</span>
                        </div>
                        <div class="text-body-secondary">
                            @if ($r->jenis === 'pindah' || $r->jenis === 'pecah')
                                {{ $r->ruanganAsal?->nama ?? 'tanpa ruang' }} → {{ $r->ruanganTujuan?->nama ?? 'tanpa ruang' }} ·
                            @endif
                            @if ($r->kondisi_asal && $r->kondisi_asal !== $r->kondisi_tujuan)
                                Kondisi {{ \App\Models\Inventaris::KONDISI[$r->kondisi_asal] ?? '' }} → {{ \App\Models\Inventaris::KONDISI[$r->kondisi_tujuan] ?? '' }} ·
                            @endif
                            {{ $r->keterangan }}
                        </div>
                    </div>
                    <div class="text-end small text-muted text-nowrap">
                        {{ $r->user?->name ?? '-' }}<br>{{ $r->created_at->format('H:i') }}
                    </div>
                </div>
            @endforeach
        @empty
            <div class="text-center text-muted py-5">Belum ada riwayat perubahan.</div>
        @endforelse
    </div>
    <div class="card-footer bg-white">{{ $items->links() }}</div>
</div>
@endsection
