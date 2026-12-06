@extends($cetak ? 'layouts.print' : 'layouts.app')
@section('title', 'Rekapitulasi Sarana & Prasarana Tahun ' . $tahun)
@unless ($cetak)
    @section('actions')
        <a href="{{ route('laporan.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Kembali</a>
        <a href="{{ request()->fullUrlWithQuery(['cetak' => 1]) }}" target="_blank" class="btn btn-primary"><i class="bi bi-printer"></i> Cetak / PDF</a>
    @endsection
@endunless

@section('content')
@unless ($cetak)
    <form class="card card-body mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-auto">Tahun evaluasi</div>
            <div class="col-md-2"><input type="number" name="tahun" value="{{ $tahun }}" class="form-control"></div>
            <div class="col-md-2"><button class="btn btn-secondary w-100">Tampilkan</button></div>
            <div class="col small text-muted">Rekap ini disusun sebagai bahan evaluasi diri dan lampiran akreditasi (standar sarana & prasarana).</div>
        </div>
    </form>
@endunless
<p class="{{ $cetak ? 'text-center' : '' }} mb-3">Kondisi data per {{ tgl(now(), 'd F Y') }}; kegiatan dihitung untuk tahun {{ $tahun }}.</p>

@php $box = $cetak ? '' : 'card card-body mb-3'; @endphp

<div class="{{ $box }}">
    <div class="fw-bold mb-2">I. Ringkasan Kondisi Sarana</div>
    <div class="row text-center g-2">
        <div class="col"><div class="border rounded p-2"><div class="small">Total Unit Aset</div><div class="fs-5 fw-bold">{{ angka($total['unit']) }}</div></div></div>
        <div class="col"><div class="border rounded p-2"><div class="small">Kondisi Baik</div><div class="fs-5 fw-bold">{{ $total['persen'] }}%</div></div></div>
        <div class="col"><div class="border rounded p-2"><div class="small">Rusak Ringan / Berat</div><div class="fs-5 fw-bold">{{ angka($total['rusak_ringan']) }} / {{ angka($total['rusak_berat']) }}</div></div></div>
        <div class="col"><div class="border rounded p-2"><div class="small">Nilai Aset</div><div class="fs-6 fw-bold">{{ rupiah($total['nilai']) }}</div></div></div>
    </div>
</div>

<div class="{{ $box }}">
    <div class="fw-bold mb-1">II. Prasarana (Ruang) menurut Jenis</div>
    <table class="table table-bordered table-sm mb-0" style="max-width:500px">
        <thead><tr><th>Jenis Ruang</th><th class="text-end">Jumlah</th></tr></thead>
        <tbody>@foreach ($ruangPerJenis as $r)<tr><td>{{ $r['label'] }}</td><td class="text-end">{{ $r['jumlah'] }}</td></tr>@endforeach</tbody>
        <tfoot class="fw-bold"><tr><td>Total</td><td class="text-end">{{ $ruangPerJenis->sum('jumlah') }}</td></tr></tfoot>
    </table>
</div>

<div class="{{ $box }}">
    <div class="fw-bold mb-1">III. Sarana menurut Kategori dan Kondisi</div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>Kategori</th><th class="text-end">Unit</th><th class="text-end">Baik</th><th class="text-end">Rusak Ringan</th><th class="text-end">Rusak Berat</th><th class="text-end">% Baik</th><th class="text-end">Nilai</th></tr></thead>
            <tbody>
            @foreach ($perKategori as $nama => $r)
                <tr><td>{{ $nama }}</td><td class="text-end">{{ angka($r['unit']) }}</td><td class="text-end">{{ angka($r['baik']) }}</td><td class="text-end">{{ angka($r['rusak_ringan']) }}</td><td class="text-end">{{ angka($r['rusak_berat']) }}</td><td class="text-end">{{ $r['persen'] }}%</td><td class="text-end">{{ rupiah($r['nilai']) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="{{ $box }}">
    <div class="fw-bold mb-1">IV. Kelayakan Sarana per Ruang</div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>Ruang</th><th>Jenis</th><th class="text-end">Unit</th><th class="text-end">Baik</th><th class="text-end">RR</th><th class="text-end">RB</th><th class="text-end">% Baik</th><th>Kategori Kelayakan</th></tr></thead>
            <tbody>
            @foreach ($perRuangan as $r)
                @php $layak = ! $r['unit'] ? '-' : ($r['persen'] >= 80 ? 'Layak' : ($r['persen'] >= 60 ? 'Cukup Layak' : 'Perlu Perbaikan')); @endphp
                <tr>
                    <td>{{ $r['ruang']->kode }} - {{ $r['ruang']->nama }}</td><td>{{ $r['ruang']->jenis_label }}</td>
                    <td class="text-end">{{ angka($r['unit']) }}</td><td class="text-end">{{ angka($r['baik']) }}</td><td class="text-end">{{ angka($r['rusak_ringan']) }}</td><td class="text-end">{{ angka($r['rusak_berat']) }}</td>
                    <td class="text-end">{{ $r['unit'] ? $r['persen'] . '%' : '-' }}</td><td>{{ $layak }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="small text-muted mt-1">Kelayakan: ≥ 80% baik = Layak, 60–79% = Cukup Layak, &lt; 60% = Perlu Perbaikan.</div>
</div>

<div class="{{ $box }}">
    <div class="fw-bold mb-1">V. Pemeliharaan Tahun {{ $tahun }}</div>
    <table class="table table-bordered table-sm mb-0">
        <thead><tr><th>Jenis</th><th class="text-end">Rutin</th><th class="text-end">Perbaikan</th><th class="text-end">Total</th><th class="text-end">Selesai</th><th class="text-end">Biaya</th></tr></thead>
        <tbody>@foreach ($pemeliharaan as $r)<tr><td>{{ $r['label'] }}</td><td class="text-end">{{ $r['rutin'] }}</td><td class="text-end">{{ $r['perbaikan'] }}</td><td class="text-end">{{ $r['total'] }}</td><td class="text-end">{{ $r['selesai'] }}</td><td class="text-end">{{ rupiah($r['biaya']) }}</td></tr>@endforeach</tbody>
        <tfoot class="fw-bold"><tr><td>Total</td><td class="text-end">{{ $pemeliharaan->sum('rutin') }}</td><td class="text-end">{{ $pemeliharaan->sum('perbaikan') }}</td><td class="text-end">{{ $pemeliharaan->sum('total') }}</td><td class="text-end">{{ $pemeliharaan->sum('selesai') }}</td><td class="text-end">{{ rupiah($pemeliharaan->sum('biaya')) }}</td></tr></tfoot>
    </table>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="{{ $box }} h-100">
            <div class="fw-bold mb-1">VI. Pemanfaatan (Peminjaman) {{ $tahun }}</div>
            <table class="table table-bordered table-sm mb-0">
                <tr><td>Total pengajuan</td><td class="text-end">{{ $peminjaman['total'] }}</td></tr>
                <tr><td>Barang / ruang</td><td class="text-end">{{ $peminjaman['barang'] }} / {{ $peminjaman['ruang'] }}</td></tr>
                <tr><td>Disetujui / ditolak</td><td class="text-end">{{ $peminjaman['disetujui'] }} / {{ $peminjaman['ditolak'] }}</td></tr>
                <tr><td>Ketepatan pengembalian</td><td class="text-end">{{ $peminjaman['tepat_waktu'] !== null ? $peminjaman['tepat_waktu'] . '%' : '-' }}</td></tr>
            </table>
        </div>
    </div>
    <div class="col-md-4">
        <div class="{{ $box }} h-100">
            <div class="fw-bold mb-1">VII. Pengadaan {{ $tahun }}</div>
            <table class="table table-bordered table-sm mb-0">
                <tr><td>Pengajuan</td><td class="text-end">{{ $pengadaan['total'] }}</td></tr>
                <tr><td>Disetujui</td><td class="text-end">{{ $pengadaan['disetujui'] }}</td></tr>
                <tr><td>Selesai diterima</td><td class="text-end">{{ $pengadaan['selesai'] }}</td></tr>
                <tr><td>Nilai estimasi</td><td class="text-end">{{ rupiah($pengadaan['estimasi']) }}</td></tr>
                <tr><td>Nilai realisasi</td><td class="text-end">{{ rupiah($pengadaan['realisasi']) }}</td></tr>
            </table>
        </div>
    </div>
    <div class="col-md-4">
        <div class="{{ $box }} h-100">
            <div class="fw-bold mb-1">VIII. Persediaan Barang Habis Pakai</div>
            <table class="table table-bordered table-sm mb-0">
                <tr><td>Jenis barang</td><td class="text-end">{{ $persediaan['jenis'] }}</td></tr>
                <tr><td>Stok menipis</td><td class="text-end">{{ $persediaan['menipis'] }}</td></tr>
                <tr><td>Nilai persediaan</td><td class="text-end">{{ rupiah($persediaan['nilai']) }}</td></tr>
                <tr><td>Stok opname {{ $tahun }}</td><td class="text-end">{{ $persediaan['opname'] }} kali</td></tr>
            </table>
        </div>
    </div>
</div>
@if ($cetak)
    <div class="row ttd text-center">
        <div class="col-4">Mengetahui,<br>Kepala Sekolah<br><br><br><br>( ................................ )</div>
    </div>
@endif
@endsection
