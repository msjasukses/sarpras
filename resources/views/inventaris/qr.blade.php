@extends('layouts.app')
@section('title', 'QR Code & Label Aset')
@section('actions')
    <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalScan"><i class="bi bi-qr-code-scan"></i> Scan QR</button>
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <form class="card h-100">
            <div class="card-body d-flex flex-wrap gap-2 align-items-center">
                <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="max-width:220px" placeholder="Cari nama / kode...">
                <select name="kategori_id" class="form-select form-select-sm w-auto">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(request('kategori_id') == $k->id)>{{ $k->nama }}</option>@endforeach
                </select>
                <select name="ruangan_id" class="form-select form-select-sm w-auto">
                    <option value="">Semua Ruangan</option>
                    @foreach ($ruangan as $r)<option value="{{ $r->id }}" @selected(request('ruangan_id') == $r->id)>{{ $r->nama }}</option>@endforeach
                </select>
                <button class="btn btn-sm btn-secondary">Filter</button>
                <a href="{{ route('inventaris.qr') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body small">
            <div class="fw-semibold mb-1"><i class="bi bi-info-circle"></i> Cara pakai</div>
            Centang aset → pilih ukuran → <b>Cetak Label</b>. Tempel label pada aset; saat dipindai kamera HP akan terbuka halaman info aset.
        </div></div>
    </div>
</div>

<form action="{{ route('inventaris.label') }}" target="_blank" id="formLabel">
    <div class="card">
        <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center py-2">
            <div class="form-check mb-0">
                <input type="checkbox" class="form-check-input" id="semua" onclick="document.querySelectorAll('.pilih').forEach(c => c.checked = this.checked); hitung()">
                <label class="form-check-label small" for="semua">Pilih semua di halaman ini</label>
            </div>
            <span class="small text-muted" id="jumlahPilih">0 dipilih</span>
            <div class="ms-auto d-flex gap-2 align-items-center">
                <select name="ukuran" class="form-select form-select-sm w-auto">
                    <option value="kecil">Label kecil (4 kolom)</option>
                    <option value="sedang" selected>Label sedang (3 kolom)</option>
                    <option value="besar">Label besar (2 kolom)</option>
                </select>
                <button class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Cetak Label Terpilih</button>
                <a target="_blank" href="{{ route('inventaris.label', request()->only('q', 'kategori_id', 'ruangan_id')) }}" class="btn btn-outline-primary btn-sm">Cetak Semua Sesuai Filter</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                @forelse ($items as $i)
                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="card h-100 border text-center p-2 kartu-qr" style="cursor:pointer">
                            <input type="checkbox" name="ids[]" value="{{ $i->id }}" class="form-check-input pilih position-absolute m-2" style="top:0;left:0" onchange="hitung()">
                            <img src="{{ $i->qr }}" alt="QR {{ $i->kode }}" class="w-100 mb-1" style="max-width:120px;margin:auto">
                            <div class="font-monospace small fw-semibold">{{ $i->kode }}</div>
                            <div class="small text-truncate" title="{{ $i->nama }}">{{ $i->nama }}</div>
                            <div class="small text-muted text-truncate">{{ $i->ruangan?->nama ?? '-' }}</div>
                        </label>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">Tidak ada aset.</div>
                @endforelse
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <span class="small text-muted">{{ $items->total() }} aset</span>
            {{ $items->links() }}
        </div>
    </div>
</form>

@include('inventaris._scan_modal')
@endsection

@push('scripts')
<script>
    function hitung() {
        const n = document.querySelectorAll('.pilih:checked').length;
        document.getElementById('jumlahPilih').textContent = n + ' dipilih';
        document.querySelectorAll('.kartu-qr').forEach(k => k.classList.toggle('border-primary', k.querySelector('.pilih').checked));
    }
    document.getElementById('formLabel').addEventListener('submit', e => {
        if (!document.querySelectorAll('.pilih:checked').length) { e.preventDefault(); alert('Centang minimal satu aset.'); }
    });
</script>
@endpush
