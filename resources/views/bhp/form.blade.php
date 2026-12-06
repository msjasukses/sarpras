@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Barang Habis Pakai' : 'Tambah Barang Habis Pakai')

@section('content')
<div class="card" style="max-width:800px">
    <div class="card-body">
        <form method="POST" action="{{ $item->exists ? route('bhp.update', $item) : route('bhp.store') }}">
            @csrf
            @if ($item->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode <span class="text-danger">*</span></label>
                    <input name="kode" value="{{ old('kode', $item->kode) }}" class="form-control" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                    <input name="nama" value="{{ old('nama', $item->nama) }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Satuan <span class="text-danger">*</span></label>
                    <input name="satuan" value="{{ old('satuan', $item->satuan) }}" class="form-control" list="satuan" required>
                    <datalist id="satuan"><option>pcs</option><option>rim</option><option>kotak</option><option>botol</option><option>pak</option><option>lusin</option><option>liter</option></datalist>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ $item->exists ? 'Stok Saat Ini' : 'Stok Awal' }}</label>
                    <input type="number" min="0" name="stok" value="{{ old('stok', $item->stok) }}" class="form-control" @disabled($item->exists)>
                    @if ($item->exists)<div class="form-text">Ubah stok lewat transaksi masuk/keluar atau stok opname.</div>@endif
                </div>
                <div class="col-md-3">
                    <label class="form-label">Stok Minimum <span class="text-danger">*</span></label>
                    <input type="number" min="0" name="stok_minimum" value="{{ old('stok_minimum', $item->stok_minimum) }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Harga Satuan (Rp)</label>
                    <input type="number" min="0" step="0.01" name="harga_satuan" value="{{ old('harga_satuan', $item->harga_satuan + 0) }}" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2">{{ old('keterangan', $item->keterangan) }}</textarea>
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary">Simpan</button>
                <a href="{{ route('bhp.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
