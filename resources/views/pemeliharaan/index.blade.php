@extends('layouts.app')
@section('title', 'Perbaikan & Service Aset')
@include('pemeliharaan._header')

@section('content')
@include('pemeliharaan._statistik')
<div class="row g-3">
    <div class="col-xl-8 col-xxl-9">
        @include('pemeliharaan._tabs')
        <div class="card">
            <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center py-3">
                <span class="fw-semibold">Laporan Kerusakan Aset</span>
                <div class="btn-group btn-group-sm ms-2">
                    @foreach (['' => 'Aktif', 'dilaporkan' => 'Baru', 'proses' => 'Proses', 'selesai' => 'Selesai'] as $k => $v)
                        <a href="{{ route('pemeliharaan.index', array_filter(['status' => $k] + request()->only('q', 'jenis', 'prioritas'))) }}" class="btn btn-outline-secondary {{ request('status', '') === $k ? 'active' : '' }}">{{ $v }}</a>
                    @endforeach
                </div>
                <form class="d-flex gap-1">
                    @foreach (request()->only('q', 'status') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                    <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua jenis</option>
                        @foreach (\App\Models\Pemeliharaan::JENIS as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>@endforeach
                    </select>
                    <select name="prioritas" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua prioritas</option>
                        @foreach (\App\Models\Pemeliharaan::PRIORITAS as $k => $v)<option value="{{ $k }}" @selected(request('prioritas') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </form>
                <span class="small text-muted ms-auto">{{ $items->total() }} laporan</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-pml">
                    <thead><tr><th class="ps-3">No. Laporan</th><th>Aset</th><th>Jenis Kerusakan</th><th>Dilaporkan Oleh</th><th>Tgl Lapor</th><th>Teknisi</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($items as $p)
                        @php $wp = \App\Models\Pemeliharaan::WARNA_PRIORITAS[$p->prioritas] ?? 'secondary'; @endphp
                        <tr>
                            <td class="ps-3">
                                <span class="no-dok bg-{{ $p->status === 'selesai' ? 'success' : 'danger' }}-subtle text-{{ $p->status === 'selesai' ? 'success' : 'danger' }}-emphasis">{{ $p->nomor }}</span>
                                @if (in_array($p->prioritas, ['tinggi', 'darurat']) && $p->status !== 'selesai')<div class="mt-1"><span class="pill bg-{{ $wp }}-subtle text-{{ $wp }}-emphasis">{{ \App\Models\Pemeliharaan::PRIORITAS[$p->prioritas] }}</span></div>@endif
                            </td>
                            <td style="min-width:150px">
                                <a href="{{ route('pemeliharaan.show', $p) }}" class="fw-semibold text-decoration-none text-body">{{ $p->objek }}</a>
                                <div class="small text-muted">{{ $p->inventaris?->kode ?? $p->ruangan?->nama ?? $p->jenis_label }}</div>
                            </td>
                            <td class="small" style="min-width:150px">{{ \Illuminate\Support\Str::limit($p->uraian, 60) }}</td>
                            <td class="small">{{ $p->dilaporkan_oleh ?: ($p->user?->name ?? '-') }}</td>
                            <td class="small text-nowrap">{{ tgl($p->tanggal, 'd M Y') }}<div class="text-muted">{{ $p->created_at->diffForHumans() }}</div></td>
                            <td class="small">
                                @if ($p->nama_teknisi){{ $p->nama_teknisi }}@else<span class="text-muted fst-italic">Belum ditugaskan</span>@endif
                            </td>
                            <td>@include('pemeliharaan._status', ['status' => $p->status])</td>
                            <td class="text-end pe-3 text-nowrap">
                                @if ($p->status !== 'selesai' && ! $p->teknisi_id)
                                    <a href="{{ route('pemeliharaan.show', $p) }}#tindakan" class="btn btn-sm btn-outline-primary" title="Tugaskan teknisi"><i class="bi bi-person-plus"></i></a>
                                @endif
                                <a href="{{ route('pemeliharaan.show', $p) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-emoji-smile fs-1 d-block mb-2"></i>Tidak ada laporan kerusakan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <span class="small text-muted">@if ($items->total()){{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} laporan @endif</span>
                {{ $items->onEachSide(1)->links() }}
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-xxl-3">@include('pemeliharaan._sidebar')</div>
</div>
@endsection
