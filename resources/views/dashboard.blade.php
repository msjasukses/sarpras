@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php $kondisi = $inventaris['kondisi']; $st = $pemeliharaan['status']; @endphp
@php
    $aksi = array_filter([
        [$tindakan['peminjaman_menunggu'], 'peminjaman menunggu persetujuan', route('peminjaman.persetujuan'), 'warning'],
        [$tindakan['peminjaman_terlambat'], 'peminjaman terlambat dikembalikan', route('peminjaman.index', ['status' => 'terlambat']), 'danger'],
        [$tindakan['pengadaan_menunggu'], 'pengadaan menunggu persetujuan', route('pengadaan.index', ['status' => 'diajukan']), 'warning'],
        [$tindakan['pengadaan_diterima'], 'pengadaan disetujui, menunggu barang diterima', route('pengadaan.index', ['status' => 'disetujui']), 'info'],
        [$tindakan['servis_terlambat'], 'jadwal servis terlewat', route('pemeliharaan.jadwal'), 'danger'],
        [$tindakan['penghapusan_menunggu'], 'penghapusan aset menunggu persetujuan', route('penghapusan.persetujuan'), 'warning'],
        [$tindakan['mutasi_menunggu'], 'mutasi aset belum selesai', route('mutasi.index'), 'info'],
    ], fn ($a) => $a[0] > 0);
@endphp
@if ($aksi)
    <div class="card mb-3 border-warning">
        <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
            <span class="fw-semibold me-2"><i class="bi bi-bell"></i> Perlu tindakan:</span>
            @foreach ($aksi as [$n, $label, $url, $warna])
                <a href="{{ $url }}" class="btn btn-sm btn-outline-{{ $warna }}"><b>{{ $n }}</b> {{ $label }}</a>
            @endforeach
        </div>
    </div>
@endif
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-box-seam"></i></div>
            <div><div class="text-muted small">Inventaris</div><div class="fs-4 fw-bold">{{ angka($inventaris['unit']) }} <small class="fs-6 fw-normal">unit</small></div><div class="small text-muted">{{ $inventaris['jenis'] }} jenis barang</div></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></div>
            <div><div class="text-muted small">Nilai Aset</div><div class="fs-5 fw-bold">{{ rupiah($inventaris['nilai']) }}</div></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-basket"></i></div>
            <div><div class="text-muted small">Barang Habis Pakai</div><div class="fs-4 fw-bold">{{ $bhp['jenis'] }} <small class="fs-6 fw-normal">jenis</small></div><div class="small text-danger">{{ $bhp['menipis']->count() }} stok menipis</div></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-tools"></i></div>
            <div><div class="text-muted small">Pemeliharaan Aktif</div><div class="fs-4 fw-bold">{{ ($st['dilaporkan'] ?? 0) + ($st['dijadwalkan'] ?? 0) + ($st['proses'] ?? 0) }}</div><div class="small text-muted">Biaya {{ now()->year }}: {{ rupiah($pemeliharaan['biaya_tahun_ini']) }}</div></div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Kondisi Inventaris</div>
            <div class="card-body">
                @php $total = max(1, $inventaris['unit']); @endphp
                @foreach (\App\Models\Inventaris::KONDISI as $k => $label)
                    @php $v = (int) ($kondisi[$k] ?? 0); $color = ['baik' => 'success', 'rusak_ringan' => 'warning', 'rusak_berat' => 'danger'][$k]; @endphp
                    <div class="d-flex justify-content-between small"><span>{{ $label }}</span><span>{{ angka($v) }} unit</span></div>
                    <div class="progress mb-3" style="height:8px"><div class="progress-bar bg-{{ $color }}" style="width: {{ $v / $total * 100 }}%"></div></div>
                @endforeach
                <a href="{{ route('laporan.inventaris') }}" class="small">Lihat laporan inventaris &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span>Stok Menipis</span>
                <a href="{{ route('bhp.index', ['menipis' => 1]) }}" class="small">Semua</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($bhp['menipis']->take(6) as $b)
                    <li class="list-group-item d-flex justify-content-between">
                        <a href="{{ route('bhp.show', $b) }}" class="text-decoration-none">{{ $b->nama }}</a>
                        <span class="badge text-bg-danger">{{ $b->stok }} / min {{ $b->stok_minimum }} {{ $b->satuan }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Semua stok aman.</li>
                @endforelse
            </ul>
            <div class="card-footer bg-white small text-muted">
                Opname terakhir:
                @if ($bhp['opname_terakhir'])
                    <a href="{{ route('opname.show', $bhp['opname_terakhir']) }}">{{ $bhp['opname_terakhir']->nomor }}</a> ({{ tgl($bhp['opname_terakhir']->tanggal) }})
                @else
                    belum ada
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span>Pemeliharaan Terbaru</span>
                <a href="{{ route('pemeliharaan.index') }}" class="small">Semua</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($pemeliharaan['terbaru'] as $p)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('pemeliharaan.show', $p) }}" class="text-decoration-none">{{ $p->objek }}</a>
                            @include('pemeliharaan._status', ['status' => $p->status])
                        </div>
                        <div class="small text-muted">{{ $p->jenis_label }} · {{ tgl($p->tanggal) }}</div>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Belum ada data.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="row g-3 mt-0">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span><i class="bi bi-calendar-day me-1"></i> Penggunaan Barang & Ruang Hari Ini <span class="badge text-bg-primary">{{ $tindakan['peminjaman_aktif'] }} dipinjam</span></span>
                <a href="{{ route('peminjaman.booking') }}" class="small">Jadwal</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($penggunaanHariIni as $p)
                    <li class="list-group-item d-flex justify-content-between">
                        <div><a href="{{ route('peminjaman.show', $p) }}" class="text-decoration-none">{{ \Illuminate\Support\Str::limit($p->objek, 45) }}</a>
                            <div class="small text-muted">{{ $p->peminjam }} · {{ $p->mulai->format('H:i') }}–{{ $p->selesai->format('H:i') }}</div></div>
                        <span class="badge text-bg-{{ $p->status_warna }} align-self-start">{{ $p->status_label }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Tidak ada jadwal penggunaan hari ini.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span><i class="bi bi-calendar-check me-1"></i> Jadwal Servis 14 Hari ke Depan</span>
                <a href="{{ route('pemeliharaan.jadwal') }}" class="small">Semua</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($jadwalServis as $p)
                    <li class="list-group-item d-flex justify-content-between">
                        <div><a href="{{ route('pemeliharaan.show', $p) }}" class="text-decoration-none">{{ $p->objek }}</a>
                            <div class="small text-muted">{{ $p->jenis_label }} · {{ \Illuminate\Support\Str::limit($p->uraian, 40) }}</div></div>
                        <span class="badge text-bg-{{ $p->terlambat ? 'danger' : 'secondary' }} align-self-start">{{ tgl($p->tanggal) }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Tidak ada jadwal servis dalam 14 hari.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
