@extends('layouts.app')
@section('title', 'Katalog Data Aset')
@section('actions')
    <form action="{{ route('inventaris.index') }}" class="position-relative">
        @foreach (request()->only('kategori_id', 'ruangan_id', 'kondisi') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <i class="bi bi-search position-absolute text-muted" style="left:.75rem;top:50%;transform:translateY(-50%)"></i>
        <input name="q" value="{{ request('q') }}" class="form-control ps-5" style="width:260px" placeholder="Cari nama, kode, no. seri...">
    </form>
    <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalScan"><i class="bi bi-qr-code-scan"></i> Scan QR</button>
    <a href="{{ route('laporan.inventaris', request()->only('q', 'kategori_id', 'ruangan_id', 'kondisi') + ['export' => 'csv']) }}" class="btn btn-outline-secondary"><i class="bi bi-download"></i> Export</a>
    <a href="{{ route('inventaris.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Aset</a>
@endsection

@push('styles')
<style>
    .stat-card .stat-icon { width: 44px; height: 44px; border-radius: 12px; font-size: 1.25rem; }
    .stat-card .angka { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }
    .katalog th { font-size: .72rem !important; text-transform: uppercase; letter-spacing: .04em; color: #64748b; background: #f8fafc; }
    .katalog tbody tr { cursor: pointer; }
    .katalog td { font-size: .875rem; padding-top: .6rem; padding-bottom: .6rem; }
    .katalog .kolom-nama { min-width: 210px; }
    .katalog tbody tr.terpilih > td { background: #eff6ff; }
    .kode-aset { font-family: ui-monospace, Consolas, monospace; font-size: .72rem; background: #f1f5f9; padding: .2rem .45rem; border-radius: 6px; white-space: nowrap; }
    .panel-aset { position: sticky; top: 76px; }
    .pagination { margin-bottom: 0; --bs-pagination-padding-x: .6rem; --bs-pagination-padding-y: .25rem; --bs-pagination-font-size: .85rem; }
    nav[role=navigation] p.small { display: none; }
</style>
@endpush

@section('content')
@php $persenBaik = $stat['total'] ? round($stat['baik'] / $stat['total'] * 100, 1) : 0; @endphp
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 stat-card"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-box-seam"></i></div>
            <div><div class="angka">{{ angka($stat['total']) }}</div><div class="small text-muted">Total Aset Tercatat</div>
                <div class="small text-success"><i class="bi bi-arrow-up-short"></i>+{{ angka($stat['bulan_ini']) }} bulan ini</div></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 stat-card"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-check2-circle"></i></div>
            <div><div class="angka">{{ angka($stat['baik']) }}</div><div class="small text-muted">Kondisi Baik</div>
                <div class="small text-success">{{ str_replace('.', ',', $persenBaik) }}% dari total</div></div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('inventaris.index', ['kondisi' => 'rusak_ringan']) }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-exclamation-triangle"></i></div>
            <div><div class="angka">{{ angka($stat['ringan'] + $stat['berat']) }}</div><div class="small text-muted">Perlu Perhatian</div>
                <div class="small text-warning-emphasis">{{ angka($stat['ringan']) }} rusak ringan · {{ angka($stat['berat']) }} berat</div></div>
        </div></a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('kategori.index') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-secondary-subtle" style="color:#7c3aed;background:#f3e8ff!important"><i class="bi bi-tags"></i></div>
            <div><div class="angka">{{ $stat['kategori'] }}</div><div class="small text-muted">Kategori Aset</div>
                <div class="small text-muted">{{ $stat['kategori_terpakai'] }} terklasifikasi berisi aset</div></div>
        </div></a>
    </div>
</div>

<form class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
        <input type="hidden" name="q" value="{{ request('q') }}">
        <span class="text-muted small me-1"><i class="bi bi-funnel"></i> Filter:</span>
        <select name="kategori_id" class="form-select form-select-sm w-auto">
            <option value="">Semua Kategori</option>
            @foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(request('kategori_id') == $k->id)>{{ $k->nama }}</option>@endforeach
        </select>
        <select name="ruangan_id" class="form-select form-select-sm w-auto">
            <option value="">Semua Ruangan</option>
            @foreach ($ruangan as $r)<option value="{{ $r->id }}" @selected(request('ruangan_id') == $r->id)>{{ $r->nama }}</option>@endforeach
        </select>
        <select name="kondisi" class="form-select form-select-sm w-auto">
            <option value="">Semua Kondisi</option>
            @foreach (\App\Models\Inventaris::KONDISI as $k => $v)<option value="{{ $k }}" @selected(request('kondisi') === $k)>{{ $v }}</option>@endforeach
        </select>
        <div class="ms-auto d-flex gap-2">
            <button class="btn btn-primary btn-sm px-3">Terapkan</button>
            <a href="{{ route('inventaris.index') }}" class="btn btn-outline-secondary btn-sm px-3">Reset</a>
        </div>
    </div>
</form>

<form id="labelForm" action="{{ route('inventaris.label') }}" target="_blank"></form>
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header bg-white d-flex align-items-center py-3">
                <span class="fw-semibold">Daftar Aset</span>
                <span class="text-muted small ms-2">· {{ angka($items->total()) }} item</span>
                <div class="ms-auto d-flex gap-1">
                    <button form="labelForm" class="btn btn-sm btn-outline-secondary" title="Cetak label QR aset yang dicentang"><i class="bi bi-printer"></i></button>
                    <a href="{{ route('inventaris.qr', request()->only('q', 'kategori_id', 'ruangan_id', 'kondisi')) }}" class="btn btn-sm btn-outline-secondary" title="QR Code & Label"><i class="bi bi-qr-code"></i></a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 katalog">
                    <thead><tr>
                        <th class="ps-3"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.pilih').forEach(c => c.checked = this.checked)"></th>
                        <th>Nama Aset</th><th>Kode</th><th>Kategori</th><th>Lokasi</th><th>Kondisi</th><th class="text-end pe-3">Harga Perolehan</th>
                    </tr></thead>
                    <tbody>
                    @forelse ($items as $i)
                        <tr data-id="{{ $i->id }}" class="{{ $pilih?->id === $i->id ? 'terpilih' : '' }}">
                            <td class="ps-3"><input type="checkbox" class="form-check-input pilih" name="ids[]" value="{{ $i->id }}" form="labelForm"></td>
                            <td class="kolom-nama">
                                <div class="d-flex gap-2 align-items-center">
                                    @include('inventaris._ikon', ['aset' => $i, 'ukuran' => 40])
                                    <div class="lh-sm">
                                        <div class="fw-semibold">{{ $i->nama }}</div>
                                        <div class="small text-muted">{{ $i->nomor_seri ? 'SN: ' . $i->nomor_seri : ($i->merk ?: $i->jumlah . ' ' . $i->satuan) }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="kode-aset">{{ $i->kode }}</span></td>
                            <td>@if ($i->kategori)<span class="pill bg-{{ $i->kategori->warna_class }}-subtle text-{{ $i->kategori->warna_class }}-emphasis">{{ $i->kategori->nama }}</span>@endif</td>
                            <td class="small">{{ $i->ruangan?->nama ?? '-' }}</td>
                            <td>@include('inventaris._kondisi', ['kondisi' => $i->kondisi])</td>
                            <td class="text-end pe-3 text-nowrap fw-medium">{{ rupiah($i->harga) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Tidak ada aset yang cocok dengan filter.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
                <span class="small text-muted">
                    @if ($items->total()) Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ angka($items->total()) }} aset @endif
                </span>
                {{ $items->onEachSide(1)->links() }}
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="panel-aset" id="panelAset">
            @include('inventaris._panel')
        </div>
    </div>
</div>

@include('inventaris._scan_modal')
@endsection

@push('scripts')
<script>
    // Klik baris katalog -> muat panel detail tanpa memuat ulang halaman
    document.querySelectorAll('.katalog tbody tr[data-id]').forEach(tr => {
        tr.addEventListener('click', async e => {
            if (e.target.closest('input, a, button')) return;
            document.querySelectorAll('.katalog tr.terpilih').forEach(x => x.classList.remove('terpilih'));
            tr.classList.add('terpilih');
            const panel = document.getElementById('panelAset');
            panel.style.opacity = .5;
            const res = await fetch(`{{ url('inventaris') }}/${tr.dataset.id}/panel`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (res.ok) {
                panel.innerHTML = await res.text();
                const url = new URL(location); url.searchParams.set('pilih', tr.dataset.id); history.replaceState(null, '', url);
            }
            panel.style.opacity = 1;
            if (window.innerWidth < 1200) panel.scrollIntoView({ behavior: 'smooth' });
        });
    });
</script>
@endpush
