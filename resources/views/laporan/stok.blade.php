@extends($cetak ? 'layouts.print' : 'layouts.app')
@section('title', 'Laporan Stok Barang Habis Pakai')
@include('laporan._toolbar')

@section('content')
@unless ($cetak)
    <form class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label small">Dari</label><input type="date" name="dari" value="{{ $dari }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label small">Sampai</label><input type="date" name="sampai" value="{{ $sampai }}" class="form-control"></div>
            <div class="col-md-4"><button class="btn btn-secondary w-100">Terapkan</button></div>
        </div>
    </form>
@endunless
<p class="{{ $cetak ? 'text-center' : '' }} mb-3">Periode: <b>{{ tgl($dari, 'd F Y') }}</b> s.d. <b>{{ tgl($sampai, 'd F Y') }}</b></p>

<div class="{{ $cetak ? '' : 'card mb-3' }}">
    @unless ($cetak)<div class="card-header bg-white fw-semibold">Rekap Mutasi Stok</div>@endunless
    @if ($cetak)<div class="fw-bold mb-1">A. Rekap Mutasi Stok</div>@endif
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-{{ $cetak ? 3 : 0 }}">
            <thead><tr><th>No</th><th>Kode</th><th>Nama Barang</th><th>Satuan</th><th class="text-end">Stok Awal</th><th class="text-end">Masuk</th><th class="text-end">Keluar</th><th class="text-end">Penyesuaian Opname</th><th class="text-end">Stok Akhir</th><th class="text-end">Stok Min.</th><th class="text-end">Nilai Persediaan</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr class="{{ $r->akhir <= $r->minimum && ! $cetak ? 'table-danger' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $r->kode }}</td>
                    <td>{{ $r->nama }}</td>
                    <td>{{ $r->satuan }}</td>
                    <td class="text-end">{{ angka($r->awal) }}</td>
                    <td class="text-end">{{ angka($r->masuk) }}</td>
                    <td class="text-end">{{ angka($r->keluar) }}</td>
                    <td class="text-end">{{ $r->penyesuaian > 0 ? '+' : '' }}{{ angka($r->penyesuaian) }}</td>
                    <td class="text-end fw-semibold">{{ angka($r->akhir) }}</td>
                    <td class="text-end">{{ angka($r->minimum) }}</td>
                    <td class="text-end">{{ rupiah($r->nilai) }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="text-center text-muted">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
            <tfoot class="fw-bold">
                <tr>
                    <td colspan="5" class="text-end">Total</td>
                    <td class="text-end">{{ angka($rows->sum('masuk')) }}</td>
                    <td class="text-end">{{ angka($rows->sum('keluar')) }}</td>
                    <td class="text-end">{{ angka($rows->sum('penyesuaian')) }}</td>
                    <td colspan="2"></td>
                    <td class="text-end">{{ rupiah($rows->sum('nilai')) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="{{ $cetak ? '' : 'card' }}">
    @unless ($cetak)<div class="card-header bg-white fw-semibold">Kegiatan Stok Opname pada Periode Ini</div>@endunless
    @if ($cetak)<div class="fw-bold mb-1">B. Kegiatan Stok Opname</div>@endif
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>No</th><th>Nomor</th><th>Tanggal</th><th>Petugas</th><th class="text-end">Item Dihitung</th><th class="text-end">Total Selisih</th><th>Catatan</th></tr></thead>
            <tbody>
            @forelse ($opname as $o)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>@if ($cetak){{ $o->nomor }}@else<a href="{{ route('laporan.opname', $o) }}">{{ $o->nomor }}</a>@endif</td>
                    <td>{{ tgl($o->tanggal) }}</td>
                    <td>{{ $o->petugas }}</td>
                    <td class="text-end">{{ $o->detail_count }}</td>
                    <td class="text-end">{{ angka($o->total_selisih) }}</td>
                    <td>{{ $o->catatan }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">Tidak ada stok opname final pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
