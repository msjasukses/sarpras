@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Stok Opname ' . $item->nomor : 'Stok Opname Baru')

@section('content')
<form method="POST" action="{{ $item->exists ? route('opname.update', $item) : route('opname.store') }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <div class="card mb-3">
        <div class="card-body row g-3">
            <div class="col-md-3">
                <label class="form-label">Nomor</label>
                <input class="form-control" value="{{ $item->nomor }}" disabled>
            </div>
            <div class="col-md-3">
                <label class="form-label">Tanggal Opname <span class="text-danger">*</span></label>
                <input type="date" name="tanggal" value="{{ old('tanggal', optional($item->tanggal)->toDateString()) }}" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Petugas Penghitung <span class="text-danger">*</span></label>
                <input name="petugas" value="{{ old('petugas', $item->petugas) }}" class="form-control" required>
            </div>
            <div class="col-12">
                <label class="form-label">Catatan</label>
                <textarea name="catatan" class="form-control" rows="2">{{ old('catatan', $item->catatan) }}</textarea>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Hitungan Fisik</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="isiSama">Isi semua = stok sistem</button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Kode</th><th>Nama Barang</th><th>Satuan</th><th class="text-end">Stok Sistem</th><th style="width:140px">Stok Fisik</th><th class="text-end">Selisih</th><th>Keterangan</th></tr></thead>
                <tbody>
                @foreach ($barang as $b)
                    @php $val = old("fisik.$b->id", $fisik[$b->id] ?? null); @endphp
                    <tr data-sistem="{{ $b->stok }}">
                        <td>{{ $b->kode }}</td>
                        <td>{{ $b->nama }}</td>
                        <td>{{ $b->satuan }}</td>
                        <td class="text-end">{{ angka($b->stok) }}</td>
                        <td><input type="number" min="0" name="fisik[{{ $b->id }}]" value="{{ $val }}" class="form-control form-control-sm fisik"></td>
                        <td class="text-end fw-semibold selisih">-</td>
                        <td><input name="ket[{{ $b->id }}]" value="{{ old("ket.$b->id", $ket[$b->id] ?? '') }}" class="form-control form-control-sm" placeholder="Mis. rusak / hilang"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">
            <div class="small text-muted mb-2">Barang dengan stok fisik kosong tidak ikut dihitung dalam opname ini.</div>
            <button name="aksi" value="draft" class="btn btn-secondary"><i class="bi bi-save"></i> Simpan Draft</button>
            <button name="aksi" value="final" class="btn btn-primary" onclick="return confirm('Finalisasi stok opname? Stok sistem akan disesuaikan dengan stok fisik dan tidak dapat diubah lagi.')"><i class="bi bi-check2-circle"></i> Simpan &amp; Finalisasi</button>
            <a href="{{ route('opname.index') }}" class="btn btn-light">Batal</a>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    function hitung(row) {
        const input = row.querySelector('.fisik'), out = row.querySelector('.selisih');
        if (input.value === '') { out.textContent = '-'; out.className = 'text-end fw-semibold selisih'; return; }
        const s = parseInt(input.value) - parseInt(row.dataset.sistem);
        out.textContent = (s > 0 ? '+' : '') + s;
        out.className = 'text-end fw-semibold selisih ' + (s < 0 ? 'text-danger' : s > 0 ? 'text-success' : '');
    }
    document.querySelectorAll('tr[data-sistem]').forEach(row => {
        hitung(row);
        row.querySelector('.fisik').addEventListener('input', () => hitung(row));
    });
    document.getElementById('isiSama').addEventListener('click', () => {
        document.querySelectorAll('tr[data-sistem]').forEach(row => {
            const i = row.querySelector('.fisik');
            if (i.value === '') i.value = row.dataset.sistem;
            hitung(row);
        });
    });
</script>
@endpush
