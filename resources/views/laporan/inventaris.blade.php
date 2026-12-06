@extends($cetak ? 'layouts.print' : 'layouts.app')
@section('title', 'Laporan Inventaris Barang')
@include('laporan._toolbar')

@section('content')
<p class="{{ $cetak ? 'text-center' : '' }} mb-3">
    @forelse ($filter as $k => $v) <span class="me-3">{{ $k }}: <b>{{ $v }}</b></span> @empty Semua data inventaris @endforelse
    · Per {{ tgl(now(), 'd F Y') }}
</p>

<div class="{{ $cetak ? '' : 'card mb-3' }}">
    @unless ($cetak)<div class="card-header bg-white fw-semibold">Rekapitulasi per Kategori</div>@endunless
    @if ($cetak)<div class="fw-bold mb-1">A. Rekapitulasi per Kategori</div>@endif
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-{{ $cetak ? 3 : 0 }}">
            <thead><tr><th>Kategori</th><th class="text-end">Jenis</th><th class="text-end">Total Unit</th><th class="text-end">Baik</th><th class="text-end">Rusak Ringan</th><th class="text-end">Rusak Berat</th><th class="text-end">Nilai Aset</th></tr></thead>
            <tbody>
            @foreach ($rekapKategori as $nama => $r)
                <tr>
                    <td>{{ $nama }}</td>
                    <td class="text-end">{{ $r['jenis'] }}</td>
                    <td class="text-end">{{ angka($r['unit']) }}</td>
                    <td class="text-end">{{ angka($r['baik']) }}</td>
                    <td class="text-end">{{ angka($r['rusak_ringan']) }}</td>
                    <td class="text-end">{{ angka($r['rusak_berat']) }}</td>
                    <td class="text-end">{{ rupiah($r['nilai']) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot class="fw-bold">
                <tr>
                    <td>Total</td>
                    <td class="text-end">{{ $rekapKategori->sum('jenis') }}</td>
                    <td class="text-end">{{ angka($rekapKategori->sum('unit')) }}</td>
                    <td class="text-end">{{ angka($rekapKategori->sum('baik')) }}</td>
                    <td class="text-end">{{ angka($rekapKategori->sum('rusak_ringan')) }}</td>
                    <td class="text-end">{{ angka($rekapKategori->sum('rusak_berat')) }}</td>
                    <td class="text-end">{{ rupiah($rekapKategori->sum('nilai')) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="{{ $cetak ? '' : 'card' }}">
    @unless ($cetak)<div class="card-header bg-white fw-semibold">Daftar Inventaris ({{ $items->count() }} item)</div>@endunless
    @if ($cetak)<div class="fw-bold mb-1">B. Daftar Inventaris</div>@endif
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>No</th><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Ruangan</th><th>Merk</th><th>Tahun</th><th>Sumber Dana</th><th class="text-end">Jumlah</th><th>Kondisi</th><th class="text-end">Harga Satuan</th><th class="text-end">Total Nilai</th></tr></thead>
            <tbody>
            @forelse ($items as $i)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-nowrap">{{ $i->kode }}</td>
                    <td>{{ $i->nama }}</td>
                    <td>{{ $i->kategori?->nama }}</td>
                    <td>{{ $i->ruangan?->nama ?? '-' }}</td>
                    <td>{{ $i->merk }}</td>
                    <td>{{ $i->tahun_perolehan }}</td>
                    <td>{{ $i->sumber_dana }}</td>
                    <td class="text-end text-nowrap">{{ angka($i->jumlah) }} {{ $i->satuan }}</td>
                    <td>{{ $i->kondisi_label }}</td>
                    <td class="text-end text-nowrap">{{ rupiah($i->harga) }}</td>
                    <td class="text-end text-nowrap">{{ rupiah($i->total_nilai) }}</td>
                </tr>
            @empty
                <tr><td colspan="12" class="text-center text-muted">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
