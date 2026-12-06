@extends($cetak ? 'layouts.print' : 'layouts.app')
@section('title', 'Laporan Sirkulasi Peminjaman')
@include('laporan._toolbar')

@section('content')
@unless ($cetak)
    <form class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="dari" value="{{ $dari }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="sampai" value="{{ $sampai }}" class="form-control"></div>
            <div class="col-md-3">
                <label class="form-label small">Tipe</label>
                <select name="tipe" class="form-select"><option value="">Barang & ruang</option>
                    @foreach (\App\Models\Peminjaman::TIPE as $k => $v)<option value="{{ $k }}" @selected(request('tipe') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Status</label>
                <select name="status" class="form-select"><option value="">Semua</option>
                    @foreach (\App\Models\Peminjaman::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-secondary w-100">Terapkan</button></div>
        </div>
    </form>
@endunless
<p class="{{ $cetak ? 'text-center' : '' }} mb-3">Periode: <b>{{ tgl($dari, 'd F Y') }}</b> s.d. <b>{{ tgl($sampai, 'd F Y') }}</b></p>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="fw-bold mb-1">A. Ringkasan</div>
        <table class="table table-bordered table-sm">
            <tr><td>Total transaksi</td><td class="text-end fw-bold">{{ $ringkas['total'] }}</td></tr>
            <tr><td>Peminjaman barang / ruang</td><td class="text-end">{{ $ringkas['barang'] }} / {{ $ringkas['ruang'] }}</td></tr>
            @foreach (\App\Models\Peminjaman::STATUS as $k => $v)<tr><td class="ps-3">{{ $v }}</td><td class="text-end">{{ $ringkas['status'][$k] }}</td></tr>@endforeach
            <tr><td>Masih dipinjam & lewat batas</td><td class="text-end text-danger">{{ $ringkas['terlambat_aktif'] }}</td></tr>
            <tr><td>Ketepatan pengembalian</td><td class="text-end">{{ $ringkas['tepat_waktu'] !== null ? $ringkas['tepat_waktu'] . '%' : '-' }}</td></tr>
        </table>
    </div>
    <div class="col-md-6">
        <div class="fw-bold mb-1">B. Barang Paling Sering Dipinjam</div>
        <table class="table table-bordered table-sm mb-2">
            <thead><tr><th>Barang</th><th class="text-end">Kali</th><th class="text-end">Unit</th></tr></thead>
            <tbody>
            @forelse ($topBarang as $b)<tr><td>{{ $b['nama'] }}</td><td class="text-end">{{ $b['kali'] }}</td><td class="text-end">{{ $b['unit'] }}</td></tr>
            @empty<tr><td colspan="3" class="text-muted text-center">-</td></tr>@endforelse
            </tbody>
        </table>
        <div class="fw-bold mb-1">C. Penggunaan Ruang</div>
        <table class="table table-bordered table-sm">
            <thead><tr><th>Ruang</th><th class="text-end">Kali</th><th class="text-end">Total Jam</th></tr></thead>
            <tbody>
            @forelse ($topRuang as $r)<tr><td>{{ $r['nama'] }}</td><td class="text-end">{{ $r['kali'] }}</td><td class="text-end">{{ $r['jam'] }}</td></tr>
            @empty<tr><td colspan="3" class="text-muted text-center">-</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="fw-bold mb-1">D. Rincian Transaksi</div>
<div class="table-responsive">
    <table class="table table-bordered table-sm {{ $cetak ? '' : 'bg-white' }}">
        <thead><tr><th>No</th><th>Nomor</th><th>Peminjam</th><th>Barang / Ruang</th><th>Keperluan</th><th>Mulai</th><th>Batas</th><th>Kembali</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($items as $p)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td class="text-nowrap">{{ $p->nomor }}</td>
                <td>{{ $p->peminjam }}<div class="small text-muted">{{ $p->unit }}</div></td>
                <td>{{ $p->objek }}</td>
                <td>{{ $p->keperluan }}</td>
                <td class="text-nowrap">{{ tgl($p->mulai, 'd/m/y H:i') }}</td>
                <td class="text-nowrap">{{ tgl($p->selesai, 'd/m/y H:i') }}</td>
                <td class="text-nowrap">{{ $p->dikembalikan_pada ? tgl($p->dikembalikan_pada, 'd/m/y H:i') : '-' }}</td>
                <td>{{ $p->status_label }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
