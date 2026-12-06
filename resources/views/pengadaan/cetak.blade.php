@extends('layouts.print')
@section('title', 'Pengajuan Pengadaan Barang')

@section('content')
<table class="table table-sm table-borderless mb-3">
    <tr><td style="width:20%">Nomor</td><td>: <b>{{ $item->nomor }}</b></td><td style="width:18%">Tanggal</td><td>: {{ tgl($item->tanggal, 'd F Y') }}</td></tr>
    <tr><td>Perihal</td><td>: {{ $item->judul }}</td><td>Sumber Dana</td><td>: {{ $item->sumber_dana ?: '-' }}</td></tr>
    <tr><td>Pengaju</td><td>: {{ $item->pengaju }} {{ $item->unit ? '(' . $item->unit . ')' : '' }}</td><td>Status</td><td>: {{ $item->status_label }}</td></tr>
    @if ($item->alasan)<tr><td>Alasan</td><td colspan="3">: {{ $item->alasan }}</td></tr>@endif
</table>
<table class="table table-bordered table-sm">
    <thead><tr><th>No</th><th>Nama Barang</th><th>Jenis</th><th>Spesifikasi</th><th class="text-end">Jumlah</th><th class="text-end">Harga Estimasi</th><th class="text-end">Subtotal</th></tr></thead>
    <tbody>
    @foreach ($item->detail as $d)
        <tr>
            <td>{{ $loop->iteration }}</td><td>{{ $d->nama_barang }}</td><td>{{ \App\Models\PengadaanDetail::JENIS[$d->jenis] }}</td>
            <td>{{ $d->spesifikasi }}</td><td class="text-end">{{ $d->jumlah }} {{ $d->satuan }}</td>
            <td class="text-end">{{ rupiah($d->harga_estimasi) }}</td><td class="text-end">{{ rupiah($d->jumlah * $d->harga_estimasi) }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot class="fw-bold"><tr><td colspan="6" class="text-end">Total</td><td class="text-end">{{ rupiah($item->total_estimasi) }}</td></tr></tfoot>
</table>
<div class="row ttd text-center">
    <div class="col-4">Pengaju<br><br><br><br>( {{ $item->pengaju }} )</div>
    <div class="col-4">Menyetujui<br><br><br><br>( {{ $item->penyetuju?->name ?? '................................' }} )</div>
</div>
@endsection
