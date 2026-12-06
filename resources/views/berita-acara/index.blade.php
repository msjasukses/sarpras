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
                <span class="fw-semibold">Berita Acara Digital</span>
                <div class="btn-group btn-group-sm ms-2">
                    @foreach (['' => 'Semua', 'penghapusan' => 'Penghapusan', 'mutasi' => 'Mutasi'] as $k => $v)
                        <a href="{{ route('berita-acara.index', array_filter(['jenis' => $k, 'q' => request('q')])) }}" class="btn btn-outline-secondary {{ request('jenis', '') === $k ? 'active' : '' }}">{{ $v }}</a>
                    @endforeach
                </div>
                <span class="small text-muted ms-auto">terbit otomatis · bertanda tangan digital · dapat diverifikasi via QR</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-hps">
                    <thead><tr><th class="ps-3">No. BA</th><th>Perihal</th><th>Tanggal</th><th>Ditandatangani</th><th>Verifikasi</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($items as $ba)
                        <tr>
                            <td class="ps-3"><span class="no-dok bg-{{ $ba->jenis === 'penghapusan' ? 'danger' : 'warning' }}-subtle text-{{ $ba->jenis === 'penghapusan' ? 'danger' : 'warning' }}-emphasis">{{ $ba->nomor }}</span>
                                <div class="small text-muted mt-1">{{ $ba->jenis_label }}</div></td>
                            <td style="min-width:180px"><a href="{{ route('berita-acara.show', $ba) }}" class="fw-semibold text-decoration-none text-body">{{ $ba->perihal }}</a>
                                <div class="small text-muted">{{ $ba->data['kode'] ?? '' }}{{ $ba->jenis === 'mutasi' ? ' · ' . ($ba->data['asal'] ?? '') . ' → ' . ($ba->data['tujuan'] ?? '') : '' }}</div></td>
                            <td class="small text-nowrap">{{ tgl($ba->tanggal, 'd M Y') }}</td>
                            <td class="small"><span class="text-success"><i class="bi bi-patch-check-fill"></i></span> {{ $ba->penandatangan?->name }}<div class="text-muted">{{ $ba->ditandatangani_pada?->diffForHumans() }}</div></td>
                            <td class="small font-monospace">{{ $ba->kode_singkat }}</td>
                            <td class="text-end pe-3 text-nowrap">
                                <a href="{{ route('berita-acara.show', $ba) }}" class="btn btn-sm btn-outline-secondary" title="Lihat"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('berita-acara.cetak', $ba) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Cetak / PDF"><i class="bi bi-printer"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Belum ada berita acara. BA terbit otomatis saat penghapusan disetujui atau mutasi dilaksanakan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end py-2">{{ $items->onEachSide(1)->links() }}</div>
        </div>
    </div>
    <div class="col-xl-4 col-xxl-3">@include('penghapusan._sidebar')</div>
</div>
@endsection
