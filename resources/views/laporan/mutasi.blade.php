@extends($cetak ? 'layouts.print' : 'layouts.app')
@section('title', 'Laporan Mutasi Aset')
@include('laporan._toolbar')

@section('content')
@unless ($cetak)
    <form class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="dari" value="{{ $dari }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="sampai" value="{{ $sampai }}" class="form-control"></div>
            <div class="col-md-3">
                <label class="form-label small">Jenis Mutasi</label>
                <select name="jenis" class="form-select"><option value="">Semua</option>
                    @foreach (\App\Models\RiwayatInventaris::JENIS as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Ruangan (asal/tujuan)</label>
                <select name="ruangan_id" class="form-select"><option value="">Semua</option>
                    @foreach ($ruangan as $r)<option value="{{ $r->id }}" @selected(request('ruangan_id') == $r->id)>{{ $r->nama }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-secondary w-100">Terapkan</button></div>
        </div>
    </form>
@endunless
<p class="{{ $cetak ? 'text-center' : '' }} mb-3">Periode: <b>{{ tgl($dari, 'd F Y') }}</b> s.d. <b>{{ tgl($sampai, 'd F Y') }}</b> · {{ $items->count() }} catatan</p>

<div class="{{ $cetak ? '' : 'card' }}">
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>No</th><th>Tanggal</th><th>Kode</th><th>Nama Aset</th><th>Jenis Mutasi</th><th>Asal</th><th>Tujuan</th><th>Kondisi</th><th class="text-end">Jml</th><th>Keterangan</th><th>Petugas</th></tr></thead>
            <tbody>
            @forelse ($items as $r)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-nowrap">{{ tgl($r->tanggal) }}</td>
                    <td class="text-nowrap">{{ $r->inventaris?->kode }}</td>
                    <td>{{ $r->inventaris?->nama }}</td>
                    <td>{{ $r->jenis_label }}</td>
                    <td>{{ $r->ruanganAsal?->nama ?? '-' }}</td>
                    <td>{{ $r->ruanganTujuan?->nama ?? '-' }}</td>
                    <td class="small">
                        @if ($r->kondisi_asal && $r->kondisi_asal !== $r->kondisi_tujuan){{ \App\Models\Inventaris::KONDISI[$r->kondisi_asal] ?? '' }} → @endif
                        {{ \App\Models\Inventaris::KONDISI[$r->kondisi_tujuan] ?? '-' }}
                    </td>
                    <td class="text-end">{{ $r->jumlah }}</td>
                    <td>{{ $r->keterangan }}</td>
                    <td>{{ $r->user?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="text-center text-muted">Tidak ada mutasi pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
