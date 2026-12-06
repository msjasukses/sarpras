@extends('layouts.app')
@section('title', 'Perbaikan & Service Aset')
@include('pemeliharaan._header')

@section('content')
@include('pemeliharaan._statistik')
<div class="row g-3">
    <div class="col-xl-8 col-xxl-9">
        @include('pemeliharaan._tabs')
        <form class="card mb-3">
            <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
                <input type="hidden" name="q" value="{{ request('q') }}">
                <select name="tipe" class="form-select form-select-sm w-auto">
                    <option value="">Perbaikan & rutin</option>
                    @foreach (\App\Models\Pemeliharaan::TIPE as $k => $v)<option value="{{ $k }}" @selected(request('tipe') === $k)>{{ $v }}</option>@endforeach
                </select>
                <select name="jenis" class="form-select form-select-sm w-auto">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\Pemeliharaan::JENIS as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>@endforeach
                </select>
                <select name="teknisi_id" class="form-select form-select-sm w-auto">
                    <option value="">Semua teknisi</option>
                    @foreach ($teknisi as $t)<option value="{{ $t->id }}" @selected(request('teknisi_id') == $t->id)>{{ $t->nama }}</option>@endforeach
                </select>
                <input type="date" name="dari" value="{{ request('dari') }}" class="form-control form-control-sm w-auto" title="Selesai dari">
                <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control form-control-sm w-auto" title="Selesai sampai">
                <button class="btn btn-primary btn-sm">Terapkan</button>
                <a href="{{ route('pemeliharaan.riwayat') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>

        <div class="row g-2 mb-3 text-center">
            @foreach ([
                ['Total Selesai', $ringkas['total'], 'dark'], ['Perbaikan', $ringkas['perbaikan'], 'danger'], ['Rutin', $ringkas['rutin'], 'primary'],
                ['Rata-rata Lama', $ringkas['rata_hari'] !== null ? str_replace('.', ',', $ringkas['rata_hari']) . ' hari' : '-', 'warning'], ['Total Biaya', rupiah($ringkas['biaya']), 'success'],
            ] as [$l, $v, $w])
                <div class="col"><div class="card card-body py-2 h-100"><div class="fw-bold text-{{ $w }} {{ $l === 'Total Biaya' ? 'fs-6' : 'fs-5' }}">{{ $v }}</div><div class="small text-muted">{{ $l }}</div></div></div>
            @endforeach
        </div>

        <div class="card">
            <div class="card-header bg-white d-flex align-items-center py-3">
                <span class="fw-semibold">Riwayat Pemeliharaan</span>
                <a href="{{ route('laporan.pemeliharaan', ['dari' => request('dari', now()->startOfYear()->toDateString()), 'sampai' => request('sampai', now()->toDateString()), 'cetak' => 1]) }}" target="_blank" class="btn btn-sm btn-outline-secondary ms-auto"><i class="bi bi-printer"></i> Cetak</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-pml">
                    <thead><tr><th class="ps-3">No.</th><th>Aset / Objek</th><th>Kegiatan</th><th>Tindakan</th><th>Teknisi</th><th>Selesai</th><th class="text-end pe-3">Biaya</th></tr></thead>
                    <tbody>
                    @forelse ($items as $p)
                        <tr>
                            <td class="ps-3"><span class="no-dok bg-success-subtle text-success-emphasis">{{ $p->nomor }}</span><div class="small text-muted mt-1">{{ $p->tipe === 'rutin' ? 'Rutin' : 'Perbaikan' }}</div></td>
                            <td style="min-width:140px"><a href="{{ route('pemeliharaan.show', $p) }}" class="fw-semibold text-decoration-none text-body">{{ $p->objek }}</a><div class="small text-muted">{{ $p->inventaris?->kode ?? $p->jenis_label }}</div></td>
                            <td class="small" style="min-width:140px">{{ \Illuminate\Support\Str::limit($p->uraian, 60) }}</td>
                            <td class="small" style="min-width:140px">{{ \Illuminate\Support\Str::limit($p->tindakan, 60) ?: '-' }}
                                @if ($p->kondisi_setelah)<div>@include('inventaris._kondisi', ['kondisi' => $p->kondisi_setelah])</div>@endif</td>
                            <td class="small">{{ $p->nama_teknisi ?: '-' }}</td>
                            <td class="small text-nowrap">{{ tgl($p->tanggal_selesai, 'd M Y') }}<div class="text-muted">{{ $p->lama_pengerjaan }}</div></td>
                            <td class="text-end pe-3 text-nowrap fw-semibold">{{ rupiah($p->biaya) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Belum ada riwayat yang cocok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <span class="small text-muted">@if ($items->total()){{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} riwayat @endif</span>
                {{ $items->onEachSide(1)->links() }}
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-xxl-3">@include('pemeliharaan._sidebar')</div>
</div>
@endsection
