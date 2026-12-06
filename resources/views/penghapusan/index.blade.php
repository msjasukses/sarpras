@extends('layouts.app')
@section('title', 'Penghapusan & Mutasi Aset')
@include('penghapusan._header')

@section('content')
@include('penghapusan._statistik')
<div class="row g-3">
    <div class="col-xl-8 col-xxl-9">
        @include('penghapusan._tabs')
        <div class="card">
            <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center py-3">
                <span class="fw-semibold">Pengajuan Penghapusan Aset</span>
                <div class="btn-group btn-group-sm ms-2">
                    @foreach (['' => 'Semua'] + \App\Models\Penghapusan::STATUS as $k => $v)
                        <a href="{{ route('penghapusan.index', array_filter(['status' => $k, 'q' => request('q')])) }}" class="btn btn-outline-secondary {{ request('status', '') === $k ? 'active' : '' }}">{{ $v }}</a>
                    @endforeach
                </div>
                <span class="small text-muted ms-auto">menunggu persetujuan Kepala Sekolah</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-hps">
                    <thead><tr><th class="ps-3">No. Pengajuan</th><th>Aset</th><th>Alasan Penghapusan</th><th>Pengaju</th><th>Tgl Pengajuan</th><th>Nilai Buku</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($items as $p)
                        @php $w = \App\Models\Penghapusan::WARNA[$p->status]; @endphp
                        <tr>
                            <td class="ps-3"><span class="no-dok bg-danger-subtle text-danger-emphasis">{{ $p->nomor }}</span></td>
                            <td style="min-width:160px">
                                <a href="{{ route('penghapusan.show', $p) }}" class="fw-semibold text-decoration-none text-body">{{ $p->inventaris?->nama ?? '(aset dihapus)' }}</a>
                                <div class="small text-muted">{{ $p->inventaris?->kode }} · {{ $p->inventaris?->ruangan?->nama ?? '-' }}</div>
                                <div class="small text-muted">{{ $p->jumlah }} {{ $p->inventaris?->satuan }}</div>
                            </td>
                            <td class="small" style="min-width:120px" title="{{ $p->keterangan }}">{{ \Illuminate\Support\Str::limit($p->alasan_label, 32) }}</td>
                            <td class="small">{{ $p->pengaju }}</td>
                            <td class="small text-nowrap">{{ tgl($p->tanggal, 'd M Y') }}</td>
                            <td class="text-nowrap">{{ rupiah($p->nilai_buku) }}</td>
                            <td><span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis"><i class="bi bi-circle-fill" style="font-size:.4rem"></i>{{ $p->status_label }}</span></td>
                            <td class="text-end pe-3 text-nowrap">
                                @if ($p->status === 'diajukan' && auth()->user()->bisaMenyetujui())
                                    <a href="{{ route('penghapusan.persetujuan') }}#hps{{ $p->id }}" class="btn btn-sm btn-outline-success"><i class="bi bi-check-lg"></i> Setujui</a>
                                @elseif ($p->beritaAcara)
                                    <a href="{{ route('berita-acara.show', $p->beritaAcara) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-text"></i> BA</a>
                                @else
                                    <a href="{{ route('penghapusan.show', $p) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">Belum ada pengajuan penghapusan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <span class="small text-muted">@if ($items->total()){{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} pengajuan penghapusan @endif</span>
                {{ $items->onEachSide(1)->links() }}
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-xxl-3">@include('penghapusan._sidebar')</div>
</div>
@endsection
