@extends('layouts.print')
@section('title', 'Berita Acara Serah Terima Barang')

@section('content')
<p class="text-center mb-3">Nomor: <b>{{ $item->nomor }}</b></p>
<p>Pada tanggal <b>{{ tgl($item->tanggal, 'd F Y') }}</b> telah dilakukan serah terima barang hasil pengadaan
    <b>{{ $item->pengadaan?->nomor }}</b> ({{ $item->pengadaan?->judul }}) dari <b>{{ $item->nama_pemasok }}</b>
    {{ $item->no_faktur ? 'dengan faktur/surat jalan nomor ' . $item->no_faktur : '' }} kepada pihak sekolah, dengan rincian:</p>
<table class="table table-bordered table-sm">
    <thead><tr><th>No</th><th>Nama Barang</th><th>Kode Aset</th><th class="text-end">Jumlah</th><th class="text-end">Harga Satuan</th><th class="text-end">Jumlah Harga</th><th>Kondisi</th></tr></thead>
    <tbody>
    @foreach ($item->detail as $d)
        <tr>
            <td>{{ $loop->iteration }}</td><td>{{ $d->pengadaanDetail?->nama_barang }}</td><td>{{ $d->inventaris?->kode ?? '-' }}</td>
            <td class="text-end">{{ $d->jumlah }} {{ $d->pengadaanDetail?->satuan }}</td><td class="text-end">{{ rupiah($d->harga_satuan) }}</td>
            <td class="text-end">{{ rupiah($d->jumlah * $d->harga_satuan) }}</td><td>Baik</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot class="fw-bold"><tr><td colspan="5" class="text-end">Total</td><td class="text-end">{{ rupiah($item->nilai) }}</td><td></td></tr></tfoot>
</table>
<p>Barang ditempatkan di: <b>{{ $item->ruangan?->nama ?? 'Gudang' }}</b>. {{ $item->catatan }}</p>
<div class="row ttd text-center">
    <div class="col-4">Yang Menyerahkan<br>{{ $item->nama_pemasok }}<br><br><br><br>( ................................ )</div>
    <div class="col-4">Yang Menerima<br><br><br><br><br>( {{ $item->penerima }} )</div>
</div>
@endsection
