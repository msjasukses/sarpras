@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Pengajuan ' . $item->nomor : 'Pengajuan Pengadaan Barang')

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('pengadaan.update', $item) : route('pengadaan.store') }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <div class="card mb-3">
        <div class="card-body row g-3">
            <div class="col-md-3">
                <label class="form-label">Tanggal Pengajuan <span class="text-danger">*</span></label>
                <input type="date" name="tanggal" value="{{ old('tanggal', $item->tanggal?->toDateString()) }}" class="form-control" required>
            </div>
            <div class="col-md-5">
                <label class="form-label">Judul / Perihal <span class="text-danger">*</span></label>
                <input name="judul" value="{{ old('judul', $item->judul) }}" class="form-control" required placeholder="Mis. Pengadaan komputer Lab Komputer">
            </div>
            <div class="col-md-4">
                <label class="form-label">Rencana Sumber Dana</label>
                <input name="sumber_dana" value="{{ old('sumber_dana', $item->sumber_dana) }}" class="form-control" list="dana">
                <datalist id="dana"><option>BOS</option><option>BOSDA</option><option>APBD</option><option>APBN</option><option>Komite</option><option>Hibah</option></datalist>
            </div>
            <div class="col-md-4">
                <label class="form-label">Pengaju <span class="text-danger">*</span></label>
                <input name="pengaju" value="{{ old('pengaju', $item->pengaju) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Unit / Bidang</label>
                <input name="unit" value="{{ old('unit', $item->unit) }}" class="form-control" placeholder="Mis. Kurikulum / Lab IPA">
            </div>
            <div class="col-md-4">
                <label class="form-label">Prioritas <span class="text-danger">*</span></label>
                <select name="prioritas" class="form-select">
                    @foreach (\App\Models\Pengadaan::PRIORITAS as $k => $v)<option value="{{ $k }}" @selected(old('prioritas', $item->prioritas) === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Dibutuhkan Tanggal</label>
                <input type="date" name="dibutuhkan_tanggal" value="{{ old('dibutuhkan_tanggal', $item->dibutuhkan_tanggal?->toDateString()) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Rencana Supplier</label>
                <select name="supplier_id" class="form-select">
                    <option value="">- Belum ditentukan -</option>
                    @foreach ($supplier as $s)<option value="{{ $s->id }}" @selected(old('supplier_id', $item->supplier_id) == $s->id)>{{ $s->nama }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label">Alasan / Kebutuhan</label>
                <textarea name="alasan" class="form-control" rows="2">{{ old('alasan', $item->alasan) }}</textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Lampiran <span class="text-muted small">(penawaran, brosur, foto)</span></label>
                <input type="file" name="lampiran[]" multiple accept="image/*,application/pdf" class="form-control">
                <div class="form-text">Foto/PDF, maks. 5 MB per berkas.</div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Daftar Barang yang Diajukan</span>
            <button type="button" class="btn btn-sm btn-outline-primary" id="tambahBaris"><i class="bi bi-plus"></i> Tambah Baris</button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="min-width:1100px">
                <thead><tr><th style="width:150px">Jenis</th><th>Nama Barang</th><th style="width:190px">Kategori / Barang BHP</th><th>Spesifikasi</th><th style="width:90px">Jumlah</th><th style="width:100px">Satuan</th><th style="width:150px">Harga Estimasi</th><th></th></tr></thead>
                <tbody id="daftar">
                @foreach ($rows as $n => $r)
                    <tr class="baris">
                        <td>
                            <select name="items[{{ $n }}][jenis]" class="form-select form-select-sm jenis">
                                @foreach (\App\Models\PengadaanDetail::JENIS as $k => $v)<option value="{{ $k }}" @selected(($r['jenis'] ?? 'inventaris') === $k)>{{ $v }}</option>@endforeach
                            </select>
                        </td>
                        <td><input name="items[{{ $n }}][nama_barang]" value="{{ $r['nama_barang'] ?? '' }}" class="form-control form-control-sm nama" required></td>
                        <td>
                            <select name="items[{{ $n }}][kategori_id]" class="form-select form-select-sm kategori">
                                <option value="">- Kategori -</option>
                                @foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(($r['kategori_id'] ?? '') == $k->id)>{{ $k->nama }}</option>@endforeach
                            </select>
                            <select name="items[{{ $n }}][barang_id]" class="form-select form-select-sm barang">
                                <option value="">- Barang baru -</option>
                                @foreach ($bhp as $b)<option value="{{ $b->id }}" data-nama="{{ $b->nama }}" data-satuan="{{ $b->satuan }}" @selected(($r['barang_id'] ?? '') == $b->id)>{{ $b->nama }} (stok {{ $b->stok }})</option>@endforeach
                            </select>
                        </td>
                        <td><input name="items[{{ $n }}][spesifikasi]" value="{{ $r['spesifikasi'] ?? '' }}" class="form-control form-control-sm"></td>
                        <td><input type="number" min="1" name="items[{{ $n }}][jumlah]" value="{{ $r['jumlah'] ?? 1 }}" class="form-control form-control-sm" required></td>
                        <td><input name="items[{{ $n }}][satuan]" value="{{ $r['satuan'] ?? 'unit' }}" class="form-control form-control-sm satuan" required></td>
                        <td><input type="number" min="0" step="0.01" name="items[{{ $n }}][harga_estimasi]" value="{{ isset($r['harga_estimasi']) ? $r['harga_estimasi'] + 0 : '' }}" class="form-control form-control-sm"></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger hapus"><i class="bi bi-x"></i></button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <button class="btn btn-primary">{{ $item->exists ? 'Simpan Perubahan' : 'Kirim Pengajuan' }}</button>
    <a href="{{ route('pengadaan.index') }}" class="btn btn-light">Batal</a>
</form>
@endsection

@push('scripts')
<script>
    const daftar = document.getElementById('daftar');
    let idx = {{ count($rows) }};
    function atur(tr) {
        const bhp = tr.querySelector('.jenis').value === 'bhp';
        tr.querySelector('.kategori').style.display = bhp ? 'none' : '';
        tr.querySelector('.barang').style.display = bhp ? '' : 'none';
    }
    daftar.querySelectorAll('.baris').forEach(atur);
    daftar.addEventListener('change', e => {
        const tr = e.target.closest('.baris');
        if (e.target.classList.contains('jenis')) atur(tr);
        if (e.target.classList.contains('barang')) {
            const o = e.target.selectedOptions[0];
            if (o.value) { tr.querySelector('.nama').value = o.dataset.nama; tr.querySelector('.satuan').value = o.dataset.satuan; }
        }
    });
    daftar.addEventListener('click', e => {
        const b = e.target.closest('.hapus');
        if (b && daftar.querySelectorAll('.baris').length > 1) b.closest('.baris').remove();
    });
    document.getElementById('tambahBaris').addEventListener('click', () => {
        const tr = daftar.querySelector('.baris').cloneNode(true);
        tr.querySelectorAll('[name]').forEach(el => {
            el.name = el.name.replace(/items\[\d+\]/, `items[${idx}]`);
            if (el.classList.contains('jenis')) el.value = 'inventaris';
            else if (el.name.endsWith('[jumlah]')) el.value = 1;
            else if (el.classList.contains('satuan')) el.value = 'unit';
            else el.value = '';
        });
        daftar.appendChild(tr); atur(tr); idx++;
    });
</script>
@endpush
