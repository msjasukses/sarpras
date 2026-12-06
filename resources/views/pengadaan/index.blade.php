@extends('layouts.app')
@section('title', 'Pengadaan & Penerimaan Aset')
@include('pengadaan._header')

@section('content')
@include('pengadaan._tabs')
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center py-3">
                <span class="fw-semibold">Daftar Pengajuan Kebutuhan</span>
                <span class="small text-muted">· {{ $aktif }} pengajuan aktif</span>
                <div class="dropdown ms-auto">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-funnel"></i> {{ request('status') ? \App\Models\Pengadaan::STATUS_SINGKAT[request('status')] : 'Filter Status' }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('pengadaan.index', request()->except('status', 'page')) }}">Semua status</a></li>
                        @foreach (\App\Models\Pengadaan::STATUS as $k => $v)
                            <li><a class="dropdown-item {{ request('status') === $k ? 'active' : '' }}" href="{{ route('pengadaan.index', ['status' => $k] + request()->except('status', 'page')) }}">{{ $v }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-pgd">
                    <thead><tr><th class="ps-3">No. Pengajuan</th><th>Nama Aset</th><th>Qty</th><th>Pengaju</th><th>Est. Harga</th><th class="d-none d-xxl-table-cell">Tgl Pengajuan</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($items as $p)
                        <tr>
                            <td class="ps-3"><span class="no-dok">{{ $p->nomor }}</span><div class="small text-muted mt-1 d-xxl-none">{{ tgl($p->tanggal, 'd M Y') }}</div></td>
                            <td style="min-width:160px">
                                <a href="{{ route('pengadaan.show', $p) }}" class="fw-semibold text-decoration-none text-body">{{ $p->ringkasan_barang }}</a>
                                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($p->alasan ?: $p->judul, 50) }}</div>
                                @if (in_array($p->prioritas, ['tinggi', 'mendesak']))
                                    <span class="pill bg-{{ \App\Models\Pengadaan::WARNA_PRIORITAS[$p->prioritas] }}-subtle text-{{ \App\Models\Pengadaan::WARNA_PRIORITAS[$p->prioritas] }}-emphasis mt-1">{{ \App\Models\Pengadaan::PRIORITAS[$p->prioritas] }}</span>
                                @endif
                            </td>
                            <td class="fw-semibold text-nowrap">{{ $p->ringkasan_qty }}</td>
                            <td class="small">{{ $p->pengaju }}@if ($p->unit)<div class="text-muted">({{ $p->unit }})</div>@endif</td>
                            <td class="fw-semibold text-nowrap">{{ rupiah($p->total_estimasi) }}</td>
                            <td class="text-nowrap small d-none d-xxl-table-cell">{{ tgl($p->tanggal, 'd M Y') }}</td>
                            <td>@include('pengadaan._status', ['status' => $p->status])</td>
                            <td class="text-end pe-3">
                                @if ($p->bisaDiterima())
                                    <a href="{{ route('pengadaan.terima', $p) }}" class="btn btn-sm btn-outline-success" title="Catat penerimaan"><i class="bi bi-box-arrow-in-down"></i></a>
                                @endif
                                <a href="{{ route('pengadaan.show', $p) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">Belum ada pengajuan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <span class="small text-muted">@if ($items->total()){{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} pengajuan @endif</span>
                {{ $items->onEachSide(1)->links() }}
            </div>
        </div>
    </div>
    <div class="col-xl-4">@include('pengadaan._sidebar')</div>
</div>
@endsection
