@extends($cetak ? 'layouts.print' : 'layouts.app')
@section('title', 'Laporan Pemeliharaan Sarana & Prasarana')
@include('laporan._toolbar')

@section('content')
@unless ($cetak)
    <form class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="dari" value="{{ $dari }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="sampai" value="{{ $sampai }}" class="form-control"></div>
            <div class="col-md-2">
                <label class="form-label small">Jenis</label>
                <select name="jenis" class="form-select"><option value="">Semua</option>
                    @foreach (\App\Models\Pemeliharaan::JENIS as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Tipe</label>
                <select name="tipe" class="form-select"><option value="">Semua</option>
                    @foreach (\App\Models\Pemeliharaan::TIPE as $k => $v)<option value="{{ $k }}" @selected(request('tipe') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Status</label>
                <select name="status" class="form-select"><option value="">Semua</option>
                    @foreach (\App\Models\Pemeliharaan::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-secondary w-100">Terapkan</button></div>
        </div>
    </form>
@endunless
<p class="{{ $cetak ? 'text-center' : '' }} mb-3">
    Periode: <b>{{ tgl($dari, 'd F Y') }}</b> s.d. <b>{{ tgl($sampai, 'd F Y') }}</b>
    @foreach ($filter as $k => $v) · {{ $k }}: <b>{{ $v }}</b> @endforeach
</p>

<div class="{{ $cetak ? '' : 'card mb-3' }}">
    @unless ($cetak)<div class="card-header bg-white fw-semibold">Rekapitulasi per Jenis</div>@endunless
    @if ($cetak)<div class="fw-bold mb-1">A. Rekapitulasi per Jenis Pemeliharaan</div>@endif
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-{{ $cetak ? 3 : 0 }}">
            <thead><tr><th>Jenis</th><th class="text-end">Jumlah Kegiatan</th><th class="text-end">Baru / Dijadwalkan</th><th class="text-end">Dalam Proses</th><th class="text-end">Selesai</th><th class="text-end">Total Biaya</th></tr></thead>
            <tbody>
            @foreach ($rekap as $r)
                <tr>
                    <td>{{ $r['label'] }}</td>
                    <td class="text-end">{{ $r['total'] }}</td>
                    <td class="text-end">{{ $r['dijadwalkan'] }}</td>
                    <td class="text-end">{{ $r['proses'] }}</td>
                    <td class="text-end">{{ $r['selesai'] }}</td>
                    <td class="text-end">{{ rupiah($r['biaya']) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot class="fw-bold">
                <tr>
                    <td>Total</td>
                    <td class="text-end">{{ $rekap->sum('total') }}</td>
                    <td class="text-end">{{ $rekap->sum('dijadwalkan') }}</td>
                    <td class="text-end">{{ $rekap->sum('proses') }}</td>
                    <td class="text-end">{{ $rekap->sum('selesai') }}</td>
                    <td class="text-end">{{ rupiah($rekap->sum('biaya')) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="{{ $cetak ? '' : 'card' }}">
    @unless ($cetak)<div class="card-header bg-white fw-semibold">Rincian Kegiatan ({{ $items->count() }})</div>@endunless
    @if ($cetak)<div class="fw-bold mb-1">B. Rincian Kegiatan Pemeliharaan</div>@endif
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>No</th><th>Nomor</th><th>Tanggal</th><th>Jenis</th><th>Objek</th><th>Uraian</th><th>Tindakan</th><th>Pelaksana</th><th>Status</th><th class="text-end">Biaya</th></tr></thead>
            <tbody>
            @forelse ($items as $i)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-nowrap">{{ $i->nomor }}</td>
                    <td class="text-nowrap">{{ tgl($i->tanggal) }}</td>
                    <td>{{ $i->jenis_label }}</td>
                    <td>{{ $i->objek }}{{ $i->ruangan ? ' (' . $i->ruangan->nama . ')' : '' }}</td>
                    <td>{{ $i->uraian }}</td>
                    <td>{{ $i->tindakan ?: '-' }}</td>
                    <td>{{ $i->pelaksana ?: '-' }}</td>
                    <td>{{ $i->status_label }}{{ $i->tanggal_selesai ? ' (' . tgl($i->tanggal_selesai) . ')' : '' }}</td>
                    <td class="text-end text-nowrap">{{ rupiah($i->biaya) }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-muted">Tidak ada data pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
