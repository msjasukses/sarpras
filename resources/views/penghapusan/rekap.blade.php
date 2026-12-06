@extends($cetak ? 'layouts.print' : 'layouts.app')
@section('title', $cetak ? 'Rekap Penghapusan & Mutasi Aset' : 'Penghapusan & Mutasi Aset')
@unless ($cetak) @include('penghapusan._header') @endunless

@section('content')
@unless ($cetak)
    @include('penghapusan._statistik')
    @include('penghapusan._tabs')
    <form class="card mb-3">
        <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
            <span class="fw-semibold me-2">Rekap &amp; Laporan Mutasi</span>
            <input type="date" name="dari" value="{{ $dari->toDateString() }}" class="form-control form-control-sm w-auto">
            <span class="small text-muted">s.d.</span>
            <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" class="form-control form-control-sm w-auto">
            <button class="btn btn-primary btn-sm">Terapkan</button>
            <div class="ms-auto d-flex gap-2">
                <a href="{{ request()->fullUrlWithQuery(['cetak' => 1]) }}" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> Cetak / PDF</a>
                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-filetype-csv"></i> Excel (CSV)</a>
                <a href="{{ route('laporan.mutasi', ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]) }}" class="btn btn-outline-secondary btn-sm" title="Semua perubahan aset termasuk pindah lokasi cepat">Riwayat aset lengkap</a>
            </div>
        </div>
    </form>
@endunless
<p class="{{ $cetak ? 'text-center' : 'small text-muted' }} mb-3">Periode: <b>{{ tgl($dari, 'd F Y') }}</b> s.d. <b>{{ tgl($sampai, 'd F Y') }}</b></p>

<div class="row g-2 mb-3 text-center">
    @foreach ([
        ['Aset Dihapus', $ringkas['hapus_jumlah'] . ' pengajuan', angka($ringkas['hapus_unit']) . ' unit', 'danger'],
        ['Nilai Buku Dihapus', rupiah($ringkas['hapus_nilai']), '', 'warning'],
        ['Mutasi Selesai', $ringkas['mutasi_jumlah'] . ' mutasi', angka($ringkas['mutasi_unit']) . ' unit · ' . $ringkas['mutasi_keluar'] . ' keluar', 'primary'],
        ['Berita Acara', $ringkas['ba'] . ' dokumen', 'diterbitkan', 'success'],
    ] as [$l, $v, $s, $w])
        <div class="col-6 col-md-3"><div class="{{ $cetak ? 'border rounded p-2' : 'card card-body py-2' }} h-100">
            <div class="small text-muted">{{ $l }}</div><div class="fw-bold text-{{ $w }}">{{ $v }}</div><div class="small text-muted">{{ $s }}</div>
        </div></div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="{{ $cetak ? '' : 'card card-body' }} h-100">
            <div class="fw-bold mb-1">A. Penghapusan per Alasan</div>
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Alasan</th><th class="text-end">Pengajuan</th><th class="text-end">Unit</th><th class="text-end">Nilai Buku</th></tr></thead>
                <tbody>@forelse ($perAlasan as $r)<tr><td>{{ $r['label'] }}</td><td class="text-end">{{ $r['jumlah'] }}</td><td class="text-end">{{ $r['unit'] }}</td><td class="text-end">{{ rupiah($r['nilai']) }}</td></tr>
                @empty<tr><td colspan="4" class="text-center text-muted">-</td></tr>@endforelse</tbody>
            </table>
        </div>
    </div>
    <div class="col-md-6">
        <div class="{{ $cetak ? '' : 'card card-body' }} h-100">
            <div class="fw-bold mb-1">B. Penghapusan per Kategori</div>
            <table class="table table-bordered table-sm mb-2">
                <thead><tr><th>Kategori</th><th class="text-end">Unit</th><th class="text-end">Nilai Buku</th></tr></thead>
                <tbody>@forelse ($perKategori as $k => $r)<tr><td>{{ $k }}</td><td class="text-end">{{ $r['unit'] }}</td><td class="text-end">{{ rupiah($r['nilai']) }}</td></tr>
                @empty<tr><td colspan="3" class="text-center text-muted">-</td></tr>@endforelse</tbody>
            </table>
            <div class="fw-bold mb-1">C. Ruangan Penerima Mutasi</div>
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Ruangan Tujuan</th><th class="text-end">Unit Masuk</th></tr></thead>
                <tbody>@forelse ($perRuangan as $r)<tr><td>{{ $r['nama'] }}</td><td class="text-end">{{ $r['masuk'] }}</td></tr>
                @empty<tr><td colspan="2" class="text-center text-muted">-</td></tr>@endforelse</tbody>
            </table>
        </div>
    </div>
</div>

<div class="{{ $cetak ? '' : 'card card-body' }} mb-3">
    <div class="fw-bold mb-1">D. Daftar Aset yang Dihapuskan</div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>No</th><th>No. Pengajuan</th><th>Tgl Disetujui</th><th>Kode</th><th>Nama Aset</th><th class="text-end">Jml</th><th>Alasan</th><th>Tindak Lanjut</th><th class="text-end">Nilai Buku</th><th>No. BA</th></tr></thead>
            <tbody>
            @forelse ($hapus as $p)
                <tr>
                    <td>{{ $loop->iteration }}</td><td class="text-nowrap">{{ $p->nomor }}</td><td class="text-nowrap">{{ tgl($p->disetujui_pada, 'd M Y') }}</td>
                    <td class="text-nowrap">{{ $p->inventaris?->kode }}</td><td>{{ $p->inventaris?->nama }}</td><td class="text-end">{{ $p->jumlah }}</td>
                    <td>{{ $p->alasan_label }}</td><td>{{ $p->metode_label }}</td><td class="text-end text-nowrap">{{ rupiah($p->nilai_buku) }}</td>
                    <td class="text-nowrap">@if ($p->beritaAcara && ! $cetak)<a href="{{ route('berita-acara.show', $p->beritaAcara) }}">{{ $p->beritaAcara->nomor }}</a>@else{{ $p->beritaAcara?->nomor }}@endif</td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-muted">Tidak ada penghapusan pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="{{ $cetak ? '' : 'card card-body' }}">
    <div class="fw-bold mb-1">E. Daftar Mutasi Aset</div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0">
            <thead><tr><th>No</th><th>No. Mutasi</th><th>Tgl Pelaksanaan</th><th>Nama Aset</th><th class="text-end">Jml</th><th>Dari</th><th>Ke</th><th>Penerima</th><th>No. BA</th></tr></thead>
            <tbody>
            @forelse ($mutasi as $m)
                <tr>
                    <td>{{ $loop->iteration }}</td><td class="text-nowrap">{{ $m->nomor }}</td><td class="text-nowrap">{{ tgl($m->tanggal_pelaksanaan, 'd M Y') }}</td>
                    <td>{{ $m->inventaris?->nama }}</td><td class="text-end">{{ $m->jumlah }}</td><td>{{ $m->asal }}</td><td>{{ $m->tujuan }}</td><td>{{ $m->penerima }}</td>
                    <td class="text-nowrap">@if ($m->beritaAcara && ! $cetak)<a href="{{ route('berita-acara.show', $m->beritaAcara) }}">{{ $m->beritaAcara->nomor }}</a>@else{{ $m->beritaAcara?->nomor }}@endif</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted">Tidak ada mutasi pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
