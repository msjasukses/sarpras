@extends('layouts.app')
@section('title', 'Penerimaan ' . $item->nomor)
@section('actions')
    <a href="{{ route('penerimaan.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Penerimaan</a>
    <a href="{{ route('penerimaan.bast', $item) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak BAST</a>
    @if ($item->pengadaan?->bisaDiterima())
        <a href="{{ route('pengadaan.terima', $item->pengadaan) }}" class="btn btn-success"><i class="bi bi-box-arrow-in-down"></i> Terima Sisa Barang</a>
    @endif
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><th style="width:35%">Pengadaan</th><td><a href="{{ route('pengadaan.show', $item->pengadaan) }}">{{ $item->pengadaan?->nomor }}</a> · {{ $item->pengadaan?->judul }}</td></tr>
                    <tr><th>Tanggal Terima</th><td>{{ tgl($item->tanggal, 'd F Y') }}</td></tr>
                    <tr><th>Penerima</th><td>{{ $item->penerima }}</td></tr>
                    <tr><th>Supplier</th><td>@if ($item->supplier)<a href="{{ route('supplier.show', $item->supplier) }}">{{ $item->supplier->nama }}</a>@else{{ $item->pemasok ?: '-' }}@endif
                        @if ($item->penilaian)<span class="bintang ms-2">@for ($i = 1; $i <= 5; $i++)<i class="bi bi-star{{ $i <= $item->penilaian ? '-fill' : '' }}"></i>@endfor</span>@endif</td></tr>
                    <tr><th>No. Faktur</th><td>{{ $item->no_faktur ?: '-' }}</td></tr>
                    <tr><th>Penempatan</th><td>{{ $item->ruangan?->nama ?? 'Gudang / belum ditempatkan' }}</td></tr>
                    <tr><th>Catatan</th><td>{{ $item->catatan ?: '-' }}</td></tr>
                    <tr><th>Dicatat oleh</th><td>{{ $item->user?->name ?? '-' }} · {{ tgl($item->created_at, 'd M Y H:i') }}</td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <div class="small text-muted">Nilai penerimaan</div>
                <div class="fs-4 fw-bold mb-2">{{ rupiah($item->nilai) }}</div>
                <div class="small text-muted mb-1">Barang</div>
                <ul class="small mb-0 ps-3">
                    @foreach ($item->detail as $d)
                        <li>{{ $d->jumlah }} × {{ $d->pengadaanDetail?->nama_barang }} @ {{ rupiah($d->harga_satuan) }}
                            @if ($d->inventaris) → <a href="{{ route('inventaris.show', $d->inventaris) }}">{{ $d->inventaris->kode }}</a>@endif
                            @if ($d->barang) → <a href="{{ route('bhp.show', $d->barang) }}">stok {{ $d->barang->kode }}</a>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>

@include('dokumentasi._galeri', [
    'dokumen' => $item->dokumentasi, 'judulKartu' => 'Foto & Dokumen Penerimaan',
    'tautan' => ['penerimaan_id' => $item->id, 'pengadaan_id' => $item->pengadaan_id], 'jenisDefault' => 'foto_barang',
])
@endsection
