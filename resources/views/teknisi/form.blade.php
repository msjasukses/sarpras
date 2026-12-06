@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Teknisi' : 'Tambah Teknisi')

@section('content')
<div class="card" style="max-width:820px">
    <div class="card-body">
        <form method="POST" action="{{ $item->exists ? route('teknisi.update', $item) : route('teknisi.store') }}">
            @csrf
            @if ($item->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Teknisi <span class="text-danger">*</span></label>
                    <input name="nama" value="{{ old('nama', $item->nama) }}" class="form-control" required placeholder="Mis. Pak Hartono">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Keahlian</label>
                    <input name="keahlian" value="{{ old('keahlian', $item->keahlian) }}" class="form-control" list="keahlian" placeholder="Mis. Teknisi Elektronik">
                    <datalist id="keahlian"><option>Teknisi Elektronik</option><option>Teknisi IT/Komputer</option><option>Teknisi Sipil/Bangunan</option><option>Teknisi Listrik</option><option>Teknisi AC & Pendingin</option><option>Teknisi Mebel/Kayu</option><option>Teknisi Laboratorium</option></datalist>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jenis <span class="text-danger">*</span></label>
                    <select name="jenis" class="form-select" onchange="document.getElementById('kolPerusahaan').classList.toggle('d-none', this.value !== 'vendor')">
                        @foreach (\App\Models\Teknisi::JENIS as $k => $v)<option value="{{ $k }}" @selected(old('jenis', $item->jenis) === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-8 {{ old('jenis', $item->jenis) === 'vendor' ? '' : 'd-none' }}" id="kolPerusahaan">
                    <label class="form-label">Nama Perusahaan / Vendor</label>
                    <input name="perusahaan" value="{{ old('perusahaan', $item->perusahaan) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Telepon / WA</label>
                    <input name="telepon" value="{{ old('telepon', $item->telepon) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{{ old('email', $item->email) }}" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Catatan</label>
                    <textarea name="catatan" class="form-control" rows="2">{{ old('catatan', $item->catatan) }}</textarea>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="aktif" value="1" id="aktif" @checked(old('aktif', $item->aktif))>
                        <label class="form-check-label" for="aktif">Teknisi aktif (bisa ditugaskan)</label>
                    </div>
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary">Simpan</button>
                <a href="{{ $item->exists ? route('teknisi.show', $item) : route('teknisi.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
