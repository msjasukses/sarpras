@extends('layouts.app')
@section('title', 'Peminjaman & Penggunaan Aset')
@include('peminjaman._header')

@section('content')
@include('peminjaman._statistik')
<div class="row g-3">
    <div class="col-xl-8 col-xxl-9">
        @include('peminjaman._tabs')
        <form class="card mb-3">
            <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
                <input type="hidden" name="q" value="{{ request('q') }}">
                <select name="tipe" class="form-select form-select-sm w-auto">
                    <option value="">Barang & ruang</option>
                    @foreach (\App\Models\Peminjaman::TIPE as $k => $v)<option value="{{ $k }}" @selected(request('tipe') === $k)>{{ $v }}</option>@endforeach
                </select>
                <select name="status" class="form-select form-select-sm w-auto">
                    <option value="">Semua hasil</option>
                    @foreach (['dikembalikan' => 'Dikembalikan', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                </select>
                <select name="ketepatan" class="form-select form-select-sm w-auto">
                    <option value="">Semua ketepatan</option>
                    <option value="tepat" @selected(request('ketepatan') === 'tepat')>Tepat waktu</option>
                    <option value="terlambat" @selected(request('ketepatan') === 'terlambat')>Terlambat</option>
                </select>
                <select name="kategori_peminjam" class="form-select form-select-sm w-auto">
                    <option value="">Semua peminjam</option>
                    @foreach (\App\Models\Peminjaman::KATEGORI_PEMINJAM as $k => $v)<option value="{{ $k }}" @selected(request('kategori_peminjam') === $k)>{{ $v }}</option>@endforeach
                </select>
                <input type="date" name="dari" value="{{ request('dari') }}" class="form-control form-control-sm w-auto" title="Dari">
                <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control form-control-sm w-auto" title="Sampai">
                <button class="btn btn-primary btn-sm">Terapkan</button>
                <a href="{{ route('peminjaman.riwayat') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>

        <div class="row g-2 mb-3 text-center">
            @foreach ([
                ['Total', $ringkas['total'], 'dark'], ['Dikembalikan', $ringkas['dikembalikan'], 'success'],
                ['Terlambat', $ringkas['terlambat'], 'danger'], ['Tepat Waktu', $ringkas['tepat_persen'] !== null ? $ringkas['tepat_persen'] . '%' : '-', 'primary'],
                ['Ditolak / Batal', $ringkas['ditolak'], 'secondary'],
            ] as [$l, $v, $w])
                <div class="col"><div class="card card-body py-2"><div class="fs-5 fw-bold text-{{ $w }}">{{ $v }}</div><div class="small text-muted">{{ $l }}</div></div></div>
            @endforeach
        </div>

        <div class="card">
            <div class="card-header bg-white d-flex align-items-center py-3">
                <span class="fw-semibold">Riwayat Peminjaman Aset</span>
                <a href="{{ route('laporan.peminjaman', ['dari' => request('dari', now()->startOfYear()->toDateString()), 'sampai' => request('sampai', now()->toDateString()), 'export' => 'csv']) }}" class="btn btn-sm btn-outline-secondary ms-auto"><i class="bi bi-download"></i> Export</a>
                <a href="{{ route('laporan.peminjaman', ['dari' => request('dari', now()->startOfYear()->toDateString()), 'sampai' => request('sampai', now()->toDateString()), 'cetak' => 1]) }}" target="_blank" class="btn btn-sm btn-outline-secondary ms-1"><i class="bi bi-printer"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-pjm">
                    <thead><tr><th class="ps-3">Peminjam</th><th>Aset / Ruang</th><th>Periode</th><th>Dikembalikan</th><th>Hasil</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($items as $p)
                        <tr>
                            <td class="ps-3" style="min-width:170px">@include('peminjaman._peminjam', ['p' => $p])</td>
                            <td class="small" style="min-width:150px">{{ \Illuminate\Support\Str::limit($p->objek, 50) }}<div class="text-muted">{{ \Illuminate\Support\Str::limit($p->keperluan, 40) }}</div></td>
                            <td class="small text-nowrap">{{ tgl($p->mulai, 'd M Y') }}<div class="text-muted">s.d. {{ tgl($p->selesai, 'd M Y H.i') }}</div></td>
                            <td class="small text-nowrap">
                                @if ($p->dikembalikan_pada)
                                    {{ tgl($p->dikembalikan_pada, 'd M Y H.i') }}
                                    <div class="{{ $p->keterlambatan ? 'text-danger' : 'text-success' }}">{{ $p->keterlambatan ? 'Terlambat ' . $p->keterlambatan : 'Tepat waktu' }}</div>
                                @else - @endif
                            </td>
                            <td>
                                @php $w = ['dikembalikan' => 'success', 'ditolak' => 'danger', 'dibatalkan' => 'secondary'][$p->status]; @endphp
                                <span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis">{{ \App\Models\Peminjaman::STATUS[$p->status] }}</span>
                                @if ($p->detail->contains(fn ($d) => $d->kondisi_kembali && $d->kondisi_kembali !== 'baik'))<div class="small text-danger mt-1"><i class="bi bi-exclamation-circle"></i> ada kerusakan</div>@endif
                            </td>
                            <td class="text-end pe-3"><a href="{{ route('peminjaman.show', $p) }}" class="btn btn-sm btn-outline-secondary">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Belum ada riwayat yang cocok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <span class="small text-muted">@if ($items->total()){{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} riwayat @endif</span>
                {{ $items->onEachSide(1)->links() }}
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-xxl-3">
        <div class="card mb-3">
            <div class="card-body">
                <div class="fw-semibold mb-2"><i class="bi bi-person-lines-fill me-1"></i> Detail Riwayat</div>
                <div class="small text-muted mb-2">Lihat seluruh riwayat satu aset, ruang, atau peminjam beserta statistiknya.</div>
                <a href="{{ route('peminjaman.riwayat-detail') }}" class="btn btn-outline-primary w-100">Buka Detail Riwayat</a>
            </div>
        </div>
        @include('peminjaman._sidebar')
    </div>
</div>
@endsection
