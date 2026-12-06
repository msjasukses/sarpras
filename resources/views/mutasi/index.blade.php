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
                <span class="fw-semibold">Mutasi &amp; Perpindahan Aset</span>
                <div class="btn-group btn-group-sm ms-2">
                    @foreach (['' => 'Semua'] + \App\Models\MutasiAset::STATUS_SINGKAT as $k => $v)
                        <a href="{{ route('mutasi.index', array_filter(['status' => $k, 'q' => request('q'), 'jenis' => request('jenis')])) }}" class="btn btn-outline-secondary {{ request('status', '') === $k ? 'active' : '' }}">{{ $v }}</a>
                    @endforeach
                </div>
                <form class="d-flex">
                    @foreach (request()->only('q', 'status') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                    <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua jenis</option>
                        @foreach (\App\Models\MutasiAset::JENIS as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </form>
                <a href="{{ route('mutasi.create') }}" class="btn btn-sm btn-primary ms-auto"><i class="bi bi-plus-lg"></i> Ajukan Mutasi</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-hps">
                    <thead><tr><th class="ps-3">No. Mutasi</th><th>Aset</th><th>Dari → Ke</th><th>Alasan</th><th>Pengaju</th><th>Tanggal</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($items as $m)
                        @php $w = \App\Models\MutasiAset::WARNA[$m->status]; @endphp
                        <tr>
                            <td class="ps-3"><span class="no-dok bg-warning-subtle text-warning-emphasis">{{ $m->nomor }}</span></td>
                            <td style="min-width:150px"><a href="{{ route('mutasi.show', $m) }}" class="fw-semibold text-decoration-none text-body">{{ $m->inventaris?->nama }}</a>
                                <div class="small text-muted">{{ $m->inventaris?->kode }} · {{ $m->jumlah }} {{ $m->inventaris?->satuan }}</div></td>
                            <td class="small" style="min-width:150px">{{ $m->asal }} <i class="bi bi-arrow-right text-muted"></i> <b>{{ $m->tujuan }}</b>
                                @if ($m->jenis === 'antar_unit')<div><span class="pill bg-danger-subtle text-danger-emphasis">Keluar unit</span></div>@endif</td>
                            <td class="small" style="min-width:130px">{{ \Illuminate\Support\Str::limit($m->alasan, 50) }}</td>
                            <td class="small">{{ $m->pengaju }}</td>
                            <td class="small text-nowrap">{{ tgl($m->tanggal_pelaksanaan ?? $m->tanggal, 'd M Y') }}</td>
                            <td><span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis"><i class="bi bi-circle-fill" style="font-size:.4rem"></i>{{ \App\Models\MutasiAset::STATUS_SINGKAT[$m->status] }}</span></td>
                            <td class="text-end pe-3 text-nowrap">
                                @if ($m->beritaAcara)
                                    <a href="{{ route('berita-acara.show', $m->beritaAcara) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-text"></i> BA</a>
                                @elseif ($m->status === 'disetujui')
                                    <a href="{{ route('mutasi.show', $m) }}#serahTerima" class="btn btn-sm btn-outline-primary">Serah Terima</a>
                                @elseif ($m->status === 'diajukan' && auth()->user()->bisaMenyetujui())
                                    <a href="{{ route('mutasi.show', $m) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-check-lg"></i> Setujui</a>
                                @else
                                    <a href="{{ route('mutasi.show', $m) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">Belum ada mutasi aset.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <span class="small text-muted">@if ($items->total()){{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} mutasi @endif</span>
                {{ $items->onEachSide(1)->links() }}
            </div>
        </div>
        <div class="small text-muted mt-2"><i class="bi bi-info-circle"></i> Perpindahan cepat tanpa persetujuan tetap tersedia lewat tombol <i>Pindah / Ubah Kondisi</i> di Katalog Aset; mutasi di sini menghasilkan berita acara resmi.</div>
    </div>
    <div class="col-xl-4 col-xxl-3">@include('penghapusan._sidebar')</div>
</div>
@endsection
