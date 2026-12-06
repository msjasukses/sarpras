@extends('layouts.app')
@section('title', 'Info Laporan')

@section('content')
<div class="card mb-3 border-primary">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <i class="bi bi-award text-primary" style="font-size:2.5rem"></i>
        <div class="flex-grow-1">
            <div class="fw-bold">Rekapitulasi Sarpras untuk Evaluasi &amp; Akreditasi</div>
            <div class="small text-muted">Satu dokumen siap cetak: kondisi sarana per kategori &amp; per ruang, prasarana, pemeliharaan, pemanfaatan, pengadaan, dan persediaan.</div>
        </div>
        <form action="{{ route('laporan.akreditasi') }}" class="d-flex gap-2">
            <input type="number" name="tahun" value="{{ now()->year }}" class="form-control" style="width:100px">
            <button class="btn btn-primary text-nowrap"><i class="bi bi-eye"></i> Tampilkan</button>
            <button name="cetak" value="1" formtarget="_blank" class="btn btn-outline-primary"><i class="bi bi-printer"></i></button>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6 col-xl-3">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-grid-3x3 me-1"></i> Kartu Inventaris Ruangan (KIR)</div>
            <form action="{{ route('laporan.kir') }}" class="card-body d-flex flex-column gap-2">
                <select name="ruangan_id" class="form-select">
                    <option value="">Semua ruangan</option>
                    @foreach ($ruangan as $r)<option value="{{ $r->id }}">{{ $r->nama }}</option>@endforeach
                </select>
                <div class="mt-auto d-flex gap-2">
                    <button class="btn btn-dark flex-fill"><i class="bi bi-eye"></i> Tampilkan</button>
                    <button name="cetak" value="1" formtarget="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i></button>
                    <button name="export" value="csv" class="btn btn-outline-success"><i class="bi bi-filetype-csv"></i></button>
                </div>
            </form>
        </div>
    </div>
    @foreach ([
        ['laporan.mutasi', 'bi-arrow-left-right', 'Mutasi / Riwayat Aset', 'Perpindahan lokasi, perubahan kondisi, aset baru dari pengadaan.'],
        ['laporan.peminjaman', 'bi-arrow-repeat', 'Sirkulasi Peminjaman', 'Rekap status, ketepatan kembali, barang & ruang terpopuler.'],
        ['laporan.pengadaan', 'bi-cart-check', 'Pengadaan Barang', 'Pengajuan, persetujuan, estimasi vs realisasi per sumber dana.'],
    ] as [$route, $ikon, $judul, $ket])
        <div class="col-md-6 col-xl-3">
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold"><i class="bi {{ $ikon }} me-1"></i> {{ $judul }}</div>
                <form action="{{ route($route) }}" class="card-body d-flex flex-column gap-2">
                    <div class="small text-muted">{{ $ket }}</div>
                    <div class="d-flex gap-2">
                        <input type="date" name="dari" value="{{ now()->startOfYear()->toDateString() }}" class="form-control form-control-sm">
                        <input type="date" name="sampai" value="{{ now()->endOfYear()->toDateString() }}" class="form-control form-control-sm">
                    </div>
                    <div class="mt-auto d-flex gap-2">
                        <button class="btn btn-dark flex-fill"><i class="bi bi-eye"></i> Tampilkan</button>
                        <button name="cetak" value="1" formtarget="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i></button>
                        <button name="export" value="csv" class="btn btn-outline-success"><i class="bi bi-filetype-csv"></i></button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    {{-- 1. Inventaris --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-primary text-white fw-semibold"><i class="bi bi-box-seam me-1"></i> 1. Laporan Inventaris Barang</div>
            <form action="{{ route('laporan.inventaris') }}" class="card-body d-flex flex-column gap-2">
                <select name="kategori_id" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $k)<option value="{{ $k->id }}">{{ $k->nama }}</option>@endforeach
                </select>
                <select name="ruangan_id" class="form-select">
                    <option value="">Semua ruangan</option>
                    @foreach ($ruangan as $r)<option value="{{ $r->id }}">{{ $r->nama }}</option>@endforeach
                </select>
                <select name="kondisi" class="form-select">
                    <option value="">Semua kondisi</option>
                    @foreach (\App\Models\Inventaris::KONDISI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
                <input type="number" name="tahun" class="form-control" placeholder="Tahun perolehan (opsional)">
                <div class="mt-auto d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-eye"></i> Tampilkan</button>
                    <button name="cetak" value="1" formtarget="_blank" class="btn btn-outline-secondary" title="Cetak"><i class="bi bi-printer"></i></button>
                    <button name="export" value="csv" class="btn btn-outline-success" title="Excel (CSV)"><i class="bi bi-filetype-csv"></i></button>
                </div>
            </form>
        </div>
    </div>

    {{-- 2. Stok & stok opname --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-warning fw-semibold"><i class="bi bi-clipboard-check me-1"></i> 2. Laporan Stok &amp; Stok Opname BHP</div>
            <form action="{{ route('laporan.stok') }}" class="card-body d-flex flex-column gap-2">
                <label class="small text-muted mb-0">Periode mutasi stok</label>
                <div class="d-flex gap-2">
                    <input type="date" name="dari" value="{{ now()->startOfMonth()->toDateString() }}" class="form-control">
                    <input type="date" name="sampai" value="{{ now()->endOfMonth()->toDateString() }}" class="form-control">
                </div>
                <div class="small text-muted">Berisi stok awal, masuk, keluar, penyesuaian opname, stok akhir per barang, serta daftar stok opname pada periode tersebut.</div>
                <div class="mt-auto d-flex gap-2">
                    <button class="btn btn-warning flex-fill"><i class="bi bi-eye"></i> Tampilkan</button>
                    <button name="cetak" value="1" formtarget="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i></button>
                    <button name="export" value="csv" class="btn btn-outline-success"><i class="bi bi-filetype-csv"></i></button>
                </div>
            </form>
            <div class="card-footer bg-white">
                <div class="small text-muted mb-1">Berita acara stok opname (final):</div>
                @forelse ($opname->take(5) as $o)
                    <a href="{{ route('laporan.opname', $o) }}" class="d-block small">{{ $o->nomor }} · {{ tgl($o->tanggal) }}</a>
                @empty
                    <span class="small text-muted">Belum ada.</span>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 3. Pemeliharaan --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-danger text-white fw-semibold"><i class="bi bi-tools me-1"></i> 3. Laporan Pemeliharaan</div>
            <form action="{{ route('laporan.pemeliharaan') }}" class="card-body d-flex flex-column gap-2">
                <label class="small text-muted mb-0">Periode</label>
                <div class="d-flex gap-2">
                    <input type="date" name="dari" value="{{ now()->startOfYear()->toDateString() }}" class="form-control">
                    <input type="date" name="sampai" value="{{ now()->endOfYear()->toDateString() }}" class="form-control">
                </div>
                <select name="jenis" class="form-select">
                    <option value="">Semua jenis (gedung, alat, lab)</option>
                    @foreach (\App\Models\Pemeliharaan::JENIS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Pemeliharaan::STATUS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
                <div class="mt-auto d-flex gap-2">
                    <button class="btn btn-danger flex-fill"><i class="bi bi-eye"></i> Tampilkan</button>
                    <button name="cetak" value="1" formtarget="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i></button>
                    <button name="export" value="csv" class="btn btn-outline-success"><i class="bi bi-filetype-csv"></i></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
