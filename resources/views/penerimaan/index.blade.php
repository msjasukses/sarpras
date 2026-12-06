@extends('layouts.app')
@section('title', 'Pengadaan & Penerimaan Aset')
@include('pengadaan._header', ['cariPlaceholder' => 'Cari BAST / faktur / pengajuan...'])

@section('content')
@include('pengadaan._tabs')
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-header bg-white py-3"><span class="fw-semibold">Menunggu Barang Diterima</span> <span class="small text-muted">· {{ $menunggu->count() }} pengadaan disetujui</span></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-pgd">
                    <thead><tr><th class="ps-3">No. Pengajuan</th><th>Barang</th><th>Progres</th><th>Supplier</th><th>Dibutuhkan</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($menunggu as $p)
                        @php $total = $p->detail->sum('jumlah'); $diterima = $p->detail->sum('jumlah_diterima'); @endphp
                        <tr>
                            <td class="ps-3"><a href="{{ route('pengadaan.show', $p) }}" class="no-dok text-decoration-none">{{ $p->nomor }}</a></td>
                            <td><div class="fw-semibold">{{ $p->ringkasan_barang }}</div><div class="small text-muted">{{ $p->judul }}</div></td>
                            <td style="min-width:120px">
                                <div class="small">{{ $diterima }}/{{ $total }} diterima</div>
                                <div class="progress" style="height:5px"><div class="progress-bar bg-success" style="width:{{ $total ? $diterima / $total * 100 : 0 }}%"></div></div>
                            </td>
                            <td class="small">{{ $p->supplier?->nama ?? '-' }}</td>
                            <td class="small text-nowrap {{ $p->dibutuhkan_tanggal?->isPast() ? 'text-danger' : '' }}">{{ $p->dibutuhkan_tanggal ? tgl($p->dibutuhkan_tanggal, 'd M Y') : '-' }}</td>
                            <td class="text-end pe-3"><a href="{{ route('pengadaan.terima', $p) }}" class="btn btn-sm btn-success text-nowrap"><i class="bi bi-box-arrow-in-down"></i> Catat Terima</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pengadaan yang menunggu barang.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center py-3">
                <span class="fw-semibold">Riwayat Penerimaan (BAST)</span>
                <span class="small text-muted">· {{ $items->total() }} penerimaan</span>
                <form class="ms-auto">
                    <input type="hidden" name="q" value="{{ request('q') }}">
                    <select name="supplier_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua supplier</option>
                        @foreach ($supplier as $s)<option value="{{ $s->id }}" @selected(request('supplier_id') == $s->id)>{{ $s->nama }}</option>@endforeach
                    </select>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-pgd">
                    <thead><tr><th class="ps-3">No. BAST</th><th>Barang Diterima</th><th>Supplier</th><th>Tanggal</th><th>Nilai</th><th>Dokumentasi</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($items as $pn)
                        <tr>
                            <td class="ps-3"><span class="no-dok">{{ $pn->nomor }}</span><div class="small text-muted mt-1">{{ $pn->pengadaan?->nomor }}</div></td>
                            <td class="small" style="min-width:180px">{{ $pn->ringkasan }}<div class="text-muted">{{ $pn->ruangan?->nama ?? 'Gudang' }}{{ $pn->no_faktur ? ' · Faktur ' . $pn->no_faktur : '' }}</div></td>
                            <td class="small">{{ $pn->nama_pemasok }}@if ($pn->penilaian)<div class="bintang">@for ($i = 1; $i <= 5; $i++)<i class="bi bi-star{{ $i <= $pn->penilaian ? '-fill' : '' }}"></i>@endfor</div>@endif</td>
                            <td class="small text-nowrap">{{ tgl($pn->tanggal, 'd M Y') }}</td>
                            <td class="fw-semibold text-nowrap">{{ rupiah($pn->nilai) }}</td>
                            <td>
                                <div class="d-flex gap-1 align-items-center">
                                    @foreach ($pn->dokumentasi->filter->is_gambar->take(2) as $f)<img src="{{ $f->url }}" class="thumb" alt="">@endforeach
                                    @if ($pn->dokumentasi->count() > 2)<span class="small text-muted">+{{ $pn->dokumentasi->count() - 2 }}</span>@endif
                                    @if (! $pn->dokumentasi->count())<span class="small text-muted">-</span>@endif
                                </div>
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                <a href="{{ route('penerimaan.bast', $pn) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak BAST"><i class="bi bi-printer"></i></a>
                                <a href="{{ route('penerimaan.show', $pn) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada penerimaan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end py-2">{{ $items->onEachSide(1)->links() }}</div>
        </div>
    </div>
    <div class="col-xl-4">@include('pengadaan._sidebar')</div>
</div>
@endsection
