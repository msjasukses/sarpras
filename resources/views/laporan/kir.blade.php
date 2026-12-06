@extends($cetak ? 'layouts.print' : 'layouts.app')
@section('title', 'Kartu Inventaris Ruangan (KIR)')
@include('laporan._toolbar')

@section('content')
@unless ($cetak)
    <form class="card card-body mb-3">
        <div class="row g-2">
            <div class="col-md-6">
                <select name="ruangan_id" class="form-select">
                    <option value="">Semua ruangan (satu halaman per ruang saat dicetak)</option>
                    @foreach ($semuaRuangan as $r)<option value="{{ $r->id }}" @selected(request('ruangan_id') == $r->id)>{{ $r->kode }} - {{ $r->nama }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-secondary w-100">Tampilkan</button></div>
        </div>
    </form>
@endunless

@foreach ($data as $r)
    <div class="{{ $cetak ? '' : 'card mb-3' }}" style="{{ $cetak && ! $loop->last ? 'page-break-after: always' : '' }}">
        <div class="{{ $cetak ? 'mb-2' : 'card-header bg-white' }}">
            <table class="table table-sm table-borderless mb-0 {{ $cetak ? '' : 'small' }}" style="max-width:700px">
                <tr><td style="width:30%">Nama Ruang</td><td>: <b>{{ $r->kode }} - {{ $r->nama }}</b></td></tr>
                <tr><td>Jenis / Gedung</td><td>: {{ $r->jenis_label }} · {{ $r->gedung ?: '-' }} {{ $r->lantai ? 'Lt. ' . $r->lantai : '' }}</td></tr>
                <tr><td>Penanggung Jawab</td><td>: {{ $r->penanggung_jawab ?: '-' }}</td></tr>
            </table>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead>
                    <tr><th rowspan="2">No</th><th rowspan="2">Kode</th><th rowspan="2">Nama Barang</th><th rowspan="2">Merk / Tipe</th><th rowspan="2">Tahun</th><th rowspan="2" class="text-end">Jumlah</th><th colspan="3" class="text-center">Kondisi</th><th rowspan="2">Keterangan</th></tr>
                    <tr><th class="text-center">B</th><th class="text-center">RR</th><th class="text-center">RB</th></tr>
                </thead>
                <tbody>
                @forelse ($r->inventaris as $i)
                    <tr>
                        <td>{{ $loop->iteration }}</td><td class="text-nowrap">{{ $i->kode }}</td><td>{{ $i->nama }}</td><td>{{ $i->merk }}</td><td>{{ $i->tahun_perolehan }}</td>
                        <td class="text-end">{{ $i->jumlah }} {{ $i->satuan }}</td>
                        <td class="text-center">{{ $i->kondisi === 'baik' ? $i->jumlah : '' }}</td>
                        <td class="text-center">{{ $i->kondisi === 'rusak_ringan' ? $i->jumlah : '' }}</td>
                        <td class="text-center">{{ $i->kondisi === 'rusak_berat' ? $i->jumlah : '' }}</td>
                        <td>{{ $i->keterangan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted">Belum ada barang di ruang ini.</td></tr>
                @endforelse
                </tbody>
                @if ($r->inventaris->count())
                    <tfoot class="fw-bold"><tr>
                        <td colspan="5" class="text-end">Jumlah</td>
                        <td class="text-end">{{ $r->inventaris->sum('jumlah') }}</td>
                        <td class="text-center">{{ $r->inventaris->where('kondisi', 'baik')->sum('jumlah') }}</td>
                        <td class="text-center">{{ $r->inventaris->where('kondisi', 'rusak_ringan')->sum('jumlah') }}</td>
                        <td class="text-center">{{ $r->inventaris->where('kondisi', 'rusak_berat')->sum('jumlah') }}</td>
                        <td></td>
                    </tr></tfoot>
                @endif
            </table>
        </div>
        @if ($cetak)
            <div class="small mt-1">B = Baik, RR = Rusak Ringan, RB = Rusak Berat. Tidak dibenarkan memindahkan barang tanpa sepengetahuan penanggung jawab ruangan.</div>
            <div class="row mt-4 text-center small">
                <div class="col-4">Penanggung Jawab Ruang<br><br><br><br>( {{ $r->penanggung_jawab ?: '................................' }} )</div>
            </div>
        @endif
    </div>
@endforeach
@endsection
