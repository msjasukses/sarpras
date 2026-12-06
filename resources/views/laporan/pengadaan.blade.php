@extends($cetak ? 'layouts.print' : 'layouts.app')
@section('title', 'Laporan Pengadaan Barang')
@include('laporan._toolbar')

@section('content')
@unless ($cetak)
    <form class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label small">Dari</label><input type="date" name="dari" value="{{ $dari }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label small">Sampai</label><input type="date" name="sampai" value="{{ $sampai }}" class="form-control"></div>
            <div class="col-md-4">
                <label class="form-label small">Status</label>
                <select name="status" class="form-select"><option value="">Semua</option>
                    @foreach (\App\Models\Pengadaan::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-secondary w-100">Terapkan</button></div>
        </div>
    </form>
@endunless
<p class="{{ $cetak ? 'text-center' : '' }} mb-3">Periode: <b>{{ tgl($dari, 'd F Y') }}</b> s.d. <b>{{ tgl($sampai, 'd F Y') }}</b></p>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="fw-bold mb-1">A. Rekap per Status</div>
        <table class="table table-bordered table-sm">
            <thead><tr><th>Status</th><th class="text-end">Jumlah</th><th class="text-end">Estimasi</th><th class="text-end">Realisasi</th></tr></thead>
            <tbody>@foreach ($rekap as $r)<tr><td>{{ $r['label'] }}</td><td class="text-end">{{ $r['jumlah'] }}</td><td class="text-end">{{ rupiah($r['estimasi']) }}</td><td class="text-end">{{ rupiah($r['realisasi']) }}</td></tr>@endforeach</tbody>
            <tfoot class="fw-bold"><tr><td>Total</td><td class="text-end">{{ $rekap->sum('jumlah') }}</td><td class="text-end">{{ rupiah($rekap->sum('estimasi')) }}</td><td class="text-end">{{ rupiah($rekap->sum('realisasi')) }}</td></tr></tfoot>
        </table>
    </div>
    <div class="col-md-6">
        <div class="fw-bold mb-1">B. Rekap per Sumber Dana (tidak termasuk ditolak)</div>
        <table class="table table-bordered table-sm">
            <thead><tr><th>Sumber Dana</th><th class="text-end">Pengajuan</th><th class="text-end">Estimasi</th><th class="text-end">Realisasi</th></tr></thead>
            <tbody>
            @forelse ($perDana as $dana => $r)<tr><td>{{ $dana }}</td><td class="text-end">{{ $r['jumlah'] }}</td><td class="text-end">{{ rupiah($r['estimasi']) }}</td><td class="text-end">{{ rupiah($r['realisasi']) }}</td></tr>
            @empty<tr><td colspan="4" class="text-center text-muted">-</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="fw-bold mb-1">C. Rincian Pengajuan</div>
<div class="table-responsive">
    <table class="table table-bordered table-sm {{ $cetak ? '' : 'bg-white' }}">
        <thead><tr><th>No</th><th>Nomor</th><th>Tanggal</th><th>Perihal</th><th>Pengaju</th><th>Barang</th><th>Sumber Dana</th><th class="text-end">Estimasi</th><th class="text-end">Realisasi</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($items as $p)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td class="text-nowrap">{{ $p->nomor }}</td>
                <td class="text-nowrap">{{ tgl($p->tanggal) }}</td>
                <td>{{ $p->judul }}</td>
                <td>{{ $p->pengaju }}</td>
                <td class="small">@foreach ($p->detail as $d){{ $d->nama_barang }} ({{ $d->jumlah_diterima }}/{{ $d->jumlah }} {{ $d->satuan }})@if (! $loop->last), @endif @endforeach</td>
                <td>{{ $p->sumber_dana }}</td>
                <td class="text-end text-nowrap">{{ rupiah($p->total_estimasi) }}</td>
                <td class="text-end text-nowrap">{{ rupiah($p->realisasi) }}</td>
                <td>{{ $p->status_label }}</td>
            </tr>
        @empty
            <tr><td colspan="10" class="text-center text-muted">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
