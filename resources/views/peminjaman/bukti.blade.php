@extends('layouts.print')
@section('title', 'Bukti ' . \App\Models\Peminjaman::TIPE[$item->tipe])

@section('content')
<table class="table table-sm table-borderless mb-3">
    <tr><td style="width:22%">Nomor</td><td>: <b>{{ $item->nomor }}</b></td><td style="width:18%">Status</td><td>: {{ $item->status_label }}</td></tr>
    <tr><td>Peminjam</td><td>: {{ $item->peminjam }} ({{ \App\Models\Peminjaman::KATEGORI_PEMINJAM[$item->kategori_peminjam] ?? '' }})</td><td>Kelas / Unit</td><td>: {{ $item->unit ?: '-' }}</td></tr>
    <tr><td>Waktu</td><td>: {{ tgl($item->mulai, 'd M Y H:i') }} s.d. {{ tgl($item->selesai, 'd M Y H:i') }}</td><td>Kontak</td><td>: {{ $item->kontak ?: '-' }}</td></tr>
    <tr><td>Keperluan</td><td colspan="3">: {{ $item->keperluan }}</td></tr>
    @if ($item->tipe === 'ruang')<tr><td>Ruang</td><td colspan="3">: {{ $item->ruangan?->kode }} - {{ $item->ruangan?->nama }}</td></tr>@endif
</table>
@if ($item->tipe === 'barang')
    <table class="table table-bordered table-sm">
        <thead><tr><th>No</th><th>Kode</th><th>Nama Barang</th><th class="text-end">Jumlah</th><th>Kondisi Keluar</th><th>Kondisi Kembali</th></tr></thead>
        <tbody>
        @foreach ($item->detail as $d)
            <tr>
                <td>{{ $loop->iteration }}</td><td>{{ $d->inventaris?->kode }}</td><td>{{ $d->inventaris?->nama }}</td>
                <td class="text-end">{{ $d->jumlah }} {{ $d->inventaris?->satuan }}</td>
                <td>{{ $d->inventaris?->kondisi_label }}</td>
                <td>{{ $d->kondisi_kembali ? \App\Models\Inventaris::KONDISI[$d->kondisi_kembali] : '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
<div class="row ttd text-center">
    <div class="col-4">Peminjam<br><br><br><br>( {{ $item->peminjam }} )</div>
    <div class="col-4">Menyetujui<br><br><br><br>( {{ $item->penyetuju?->name ?? '................................' }} )</div>
</div>
@endsection
