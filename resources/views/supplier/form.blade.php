@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Supplier' : 'Tambah Supplier')

@section('content')
<div class="card" style="max-width:860px">
    <div class="card-body">
        <form method="POST" action="{{ $item->exists ? route('supplier.update', $item) : route('supplier.store') }}">
            @csrf
            @if ($item->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-7">
                    <label class="form-label">Nama Supplier <span class="text-danger">*</span></label>
                    <input name="nama" value="{{ old('nama', $item->nama) }}" class="form-control" required placeholder="Mis. PT Sumber Tekno">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Bidang Usaha</label>
                    <input name="bidang" value="{{ old('bidang', $item->bidang) }}" class="form-control" list="bidang" placeholder="Mis. Elektronik & IT">
                    <datalist id="bidang"><option>Elektronik & IT</option><option>Furnitur & Mebel</option><option>ATK & Perlengkapan</option><option>Alat Laboratorium</option><option>Alat Olahraga</option><option>Bahan Bangunan</option><option>Buku & Percetakan</option></datalist>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kontak Person</label>
                    <input name="kontak_person" value="{{ old('kontak_person', $item->kontak_person) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Telepon / WA</label>
                    <input name="telepon" value="{{ old('telepon', $item->telepon) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{{ old('email', $item->email) }}" class="form-control">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="2">{{ old('alamat', $item->alamat) }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">NPWP</label>
                    <input name="npwp" value="{{ old('npwp', $item->npwp) }}" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Catatan</label>
                    <textarea name="catatan" class="form-control" rows="2">{{ old('catatan', $item->catatan) }}</textarea>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="aktif" value="1" id="aktif" @checked(old('aktif', $item->aktif))>
                        <label class="form-check-label" for="aktif">Supplier aktif (muncul di pilihan pengajuan & penerimaan)</label>
                    </div>
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary">Simpan</button>
                <a href="{{ $item->exists ? route('supplier.show', $item) : route('supplier.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
