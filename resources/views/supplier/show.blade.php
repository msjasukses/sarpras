@extends('layouts.app')
@section('title', $item->nama)
@section('actions')
    <a href="{{ route('supplier.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Supplier</a>
    <a href="{{ route('supplier.edit', $item) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Ubah</a>
    @include('partials.delete', ['action' => route('supplier.destroy', $item), 'label' => $item->penerimaan_count ? 'Nonaktifkan' : 'Hapus', 'confirm' => $item->penerimaan_count ? 'Supplier punya riwayat transaksi dan akan dinonaktifkan. Lanjutkan?' : 'Hapus supplier ini?'])
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <div>
                        <div class="text-muted small">{{ $item->bidang ?: '-' }}</div>
                        @if ($item->aktif)<span class="pill bg-success-subtle text-success-emphasis">Aktif</span>@else<span class="pill bg-secondary-subtle text-secondary-emphasis">Nonaktif</span>@endif
                    </div>
                    <div class="text-end">
                        <div class="fs-4 fw-bold text-success">{{ $item->rating ? str_replace('.', ',', $item->rating) : '-' }} <i class="bi bi-star-fill fs-6"></i></div>
                        <div class="small text-muted">{{ $item->penerimaan_count }} transaksi</div>
                    </div>
                </div>
                <table class="table table-sm mb-0">
                    <tr><th style="width:35%">Kontak</th><td>{{ $item->kontak_person ?: '-' }}</td></tr>
                    <tr><th>Telepon</th><td>{{ $item->telepon ?: '-' }}</td></tr>
                    <tr><th>Email</th><td>{{ $item->email ?: '-' }}</td></tr>
                    <tr><th>Alamat</th><td>{{ $item->alamat ?: '-' }}</td></tr>
                    <tr><th>NPWP</th><td>{{ $item->npwp ?: '-' }}</td></tr>
                    <tr><th>Catatan</th><td>{{ $item->catatan ?: '-' }}</td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Pengadaan Berjalan (rencana supplier ini)</div>
            <ul class="list-group list-group-flush">
                @forelse ($rencana as $p)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div><a href="{{ route('pengadaan.show', $p) }}" class="fw-semibold">{{ $p->nomor }}</a> · {{ $p->ringkasan_barang }}<div class="small text-muted">{{ rupiah($p->total_estimasi) }}</div></div>
                        @include('pengadaan._status', ['status' => $p->status])
                    </li>
                @empty
                    <li class="list-group-item text-muted small">Tidak ada pengadaan berjalan.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Riwayat Transaksi (Penerimaan)</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>No. BAST</th><th>Tanggal</th><th>Pengadaan</th><th>Barang</th><th class="text-end">Nilai</th><th>Penilaian</th></tr></thead>
            <tbody>
            @forelse ($penerimaan as $pn)
                <tr>
                    <td><a href="{{ route('penerimaan.show', $pn) }}">{{ $pn->nomor }}</a></td>
                    <td class="text-nowrap">{{ tgl($pn->tanggal) }}</td>
                    <td>{{ $pn->pengadaan?->nomor }}</td>
                    <td class="small">{{ $pn->ringkasan }}</td>
                    <td class="text-end text-nowrap">{{ rupiah($pn->nilai) }}</td>
                    <td class="bintang text-nowrap">@if ($pn->penilaian)@for ($i = 1; $i <= 5; $i++)<i class="bi bi-star{{ $i <= $pn->penilaian ? '-fill' : '' }}"></i>@endfor @else <span class="text-muted">-</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $penerimaan->links() }}</div>
</div>
@endsection

@push('styles')<style>.bintang { color: #16a34a; }</style>@endpush
