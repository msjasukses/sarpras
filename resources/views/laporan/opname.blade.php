@extends($cetak ? 'layouts.print' : 'layouts.app')
@section('title', 'Berita Acara Stok Opname')
@include('laporan._toolbar')

@section('content')
<table class="table table-sm table-borderless mb-3" style="max-width:600px">
    <tr><td style="width:35%">Nomor</td><td>: <b>{{ $item->nomor }}</b></td></tr>
    <tr><td>Tanggal Opname</td><td>: {{ tgl($item->tanggal, 'd F Y') }}</td></tr>
    <tr><td>Petugas Penghitung</td><td>: {{ $item->petugas }}</td></tr>
    <tr><td>Status</td><td>: {{ $item->isFinal() ? 'Final (stok telah disesuaikan)' : 'Draft' }}</td></tr>
    @if ($item->catatan)<tr><td>Catatan</td><td>: {{ $item->catatan }}</td></tr>@endif
</table>
@include('opname._detail', ['detail' => $item->detail])
@if ($cetak)
    <div class="row ttd">
        <div class="col-4 text-center">Petugas Penghitung<br><br><br><br>( {{ $item->petugas }} )</div>
    </div>
@endif
@endsection
