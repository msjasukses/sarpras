@extends('layouts.app')
@section('title', $jenis === 'masuk' ? 'Catat Barang Masuk' : 'Catat Barang Keluar')

@section('content')
<div class="card" style="max-width:720px">
    <div class="card-body">
        <ul class="nav nav-pills mb-3">
            <li class="nav-item"><a class="nav-link {{ $jenis === 'masuk' ? 'active' : '' }}" href="{{ route('bhp.mutasi', ['jenis' => 'masuk', 'barang_id' => $selected]) }}">Barang Masuk</a></li>
            <li class="nav-item"><a class="nav-link {{ $jenis === 'keluar' ? 'active' : '' }}" href="{{ route('bhp.mutasi', ['jenis' => 'keluar', 'barang_id' => $selected]) }}">Barang Keluar</a></li>
        </ul>
        <form method="POST" action="{{ route('bhp.mutasi.store') }}">
            @csrf
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Barang <span class="text-danger">*</span></label>
                    <select name="barang_id" class="form-select" required>
                        <option value="">- Pilih barang -</option>
                        @foreach ($barang as $b)
                            <option value="{{ $b->id }}" @selected(old('barang_id', $selected) == $b->id)>{{ $b->kode }} - {{ $b->nama }} (stok: {{ $b->stok }} {{ $b->satuan }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                    <input type="number" min="1" name="jumlah" value="{{ old('jumlah') }}" class="form-control" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Keterangan</label>
                    <input name="keterangan" value="{{ old('keterangan') }}" class="form-control" placeholder="{{ $jenis === 'masuk' ? 'Mis. pembelian dari Toko ABC' : 'Mis. dipakai oleh guru / unit' }}">
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-{{ $jenis === 'masuk' ? 'success' : 'warning' }}">Simpan Transaksi</button>
                <a href="{{ route('bhp.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
