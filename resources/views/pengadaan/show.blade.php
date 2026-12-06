@extends('layouts.app')
@section('title', 'Pengajuan ' . $item->nomor)
@section('actions')
    <a href="{{ route('pengadaan.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Daftar</a>
    <a href="{{ route('pengadaan.cetak', $item) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak Pengajuan</a>
    @if ($item->status === 'diajukan')
        <a href="{{ route('pengadaan.edit', $item) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Ubah</a>
    @endif
    @if (in_array($item->status, ['diajukan', 'ditolak']))
        @include('partials.delete', ['action' => route('pengadaan.destroy', $item), 'label' => 'Hapus'])
    @endif
    @if ($item->bisaDiterima())
        <a href="{{ route('pengadaan.terima', $item) }}" class="btn btn-success"><i class="bi bi-box-arrow-in-down"></i> Catat Penerimaan</a>
    @endif
@endsection

@section('content')
@php $wp = \App\Models\Pengadaan::WARNA_PRIORITAS[$item->prioritas] ?? 'secondary'; @endphp
<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 justify-content-between mb-2">
                    <h5 class="mb-0">{{ $item->judul }}</h5>
                    <div class="d-flex gap-1">
                        <span class="pill bg-{{ $wp }}-subtle text-{{ $wp }}-emphasis">Prioritas {{ \App\Models\Pengadaan::PRIORITAS[$item->prioritas] ?? '-' }}</span>
                        @include('pengadaan._status', ['status' => $item->status])
                    </div>
                </div>
                <table class="table table-sm mb-0">
                    <tr><th style="width:30%">Tanggal Pengajuan</th><td>{{ tgl($item->tanggal) }}</td></tr>
                    <tr><th>Dibutuhkan</th><td>{{ $item->dibutuhkan_tanggal ? tgl($item->dibutuhkan_tanggal) : '-' }}</td></tr>
                    <tr><th>Pengaju</th><td>{{ $item->pengaju }} {{ $item->unit ? '· ' . $item->unit : '' }}</td></tr>
                    <tr><th>Sumber Dana</th><td>{{ $item->sumber_dana ?: '-' }}</td></tr>
                    <tr><th>Rencana Supplier</th><td>@if ($item->supplier)<a href="{{ route('supplier.show', $item->supplier) }}">{{ $item->supplier->nama }}</a>@else - @endif</td></tr>
                    <tr><th>Alasan / Kebutuhan</th><td style="white-space:pre-line">{{ $item->alasan ?: '-' }}</td></tr>
                    @if ($item->disetujui_pada)
                        <tr><th>{{ $item->status === 'ditolak' ? 'Ditolak' : 'Disetujui' }}</th><td>{{ $item->penyetuju?->name }} · {{ tgl($item->disetujui_pada, 'd M Y H:i') }} @if ($item->catatan_persetujuan)<div class="text-muted">“{{ $item->catatan_persetujuan }}”</div>@endif</td></tr>
                    @endif
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        @if ($item->status === 'diajukan')
            <div class="card border-warning h-100">
                <div class="card-header bg-warning-subtle fw-semibold">Persetujuan</div>
                <div class="card-body">
                    @if (auth()->user()->bisaMenyetujui())
                        <form method="POST" action="{{ route('pengadaan.setujui', $item) }}" id="formSetuju">@csrf</form>
                        <form method="POST" action="{{ route('pengadaan.tolak', $item) }}" id="formTolak">@csrf</form>
                        <textarea name="catatan" form="formSetuju" class="form-control mb-2" rows="3" placeholder="Catatan (wajib bila ditolak)" oninput="document.getElementById('catatanTolak').value = this.value"></textarea>
                        <input type="hidden" name="catatan" form="formTolak" id="catatanTolak">
                        <div class="d-flex gap-2">
                            <button form="formSetuju" class="btn btn-success flex-fill"><i class="bi bi-check-lg"></i> Setujui</button>
                            <button form="formTolak" class="btn btn-outline-danger flex-fill"><i class="bi bi-x-lg"></i> Tolak</button>
                        </div>
                    @else
                        <div class="small text-muted">Menunggu persetujuan admin sarpras.</div>
                    @endif
                </div>
            </div>
        @else
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Total estimasi</div><div class="fs-5 fw-bold">{{ rupiah($item->total_estimasi) }}</div>
                <div class="text-muted small mt-2">Realisasi diterima</div>
                <div class="fs-5 fw-bold">{{ rupiah($item->penerimaan->sum(fn ($p) => $p->nilai)) }}</div>
            </div></div>
        @endif
    </div>
</div>

<div class="card mb-3">
    <div class="card-header bg-white fw-semibold">Rincian Barang</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>No</th><th>Jenis</th><th>Nama Barang</th><th>Spesifikasi</th><th class="text-end">Diajukan</th><th class="text-end">Diterima</th><th class="text-end">Harga Est.</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
            @foreach ($item->detail as $d)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="small">{{ \App\Models\PengadaanDetail::JENIS[$d->jenis] }}<div class="text-muted">{{ $d->kategori?->nama ?? $d->barang?->kode }}</div></td>
                    <td>{{ $d->nama_barang }}</td>
                    <td class="small">{{ $d->spesifikasi }}</td>
                    <td class="text-end">{{ $d->jumlah }} {{ $d->satuan }}</td>
                    <td class="text-end {{ $d->sisa ? 'text-warning' : 'text-success' }} fw-semibold">{{ $d->jumlah_diterima }}</td>
                    <td class="text-end">{{ rupiah($d->harga_estimasi) }}</td>
                    <td class="text-end">{{ rupiah($d->jumlah * $d->harga_estimasi) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot class="fw-bold"><tr><td colspan="7" class="text-end">Total Estimasi</td><td class="text-end">{{ rupiah($item->total_estimasi) }}</td></tr></tfoot>
        </table>
    </div>
</div>

@if ($item->penerimaan->count())
    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Riwayat Penerimaan</div>
        <ul class="list-group list-group-flush">
            @foreach ($item->penerimaan as $pn)
                <li class="list-group-item">
                    <a href="{{ route('penerimaan.show', $pn) }}" class="fw-semibold">{{ $pn->nomor }}</a> · {{ tgl($pn->tanggal) }} · {{ $pn->nama_pemasok }}
                    <div class="small text-muted">{{ $pn->ringkasan }} · {{ rupiah($pn->nilai) }} · {{ $pn->dokumentasi->count() }} berkas</div>
                </li>
            @endforeach
        </ul>
    </div>
@endif

@include('dokumentasi._galeri', [
    'dokumen' => $item->dokumentasi, 'judulKartu' => 'Lampiran & Dokumentasi Pengadaan',
    'tautan' => ['pengadaan_id' => $item->id], 'jenisDefault' => 'penawaran',
])
@endsection
