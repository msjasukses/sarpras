@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Kategori' : 'Tambah Kategori')

@section('content')
<div class="card" style="max-width:760px">
    <div class="card-body">
        <form method="POST" action="{{ $item->exists ? route('kategori.update', $item) : route('kategori.store') }}">
            @csrf
            @if ($item->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                    <input name="nama" value="{{ old('nama', $item->nama) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kode Kategori</label>
                    <input name="kode" value="{{ old('kode', $item->kode) }}" class="form-control font-monospace text-uppercase" maxlength="10" placeholder="Mis. ELK">
                    <div class="form-text">Dipakai di kode aset baru: AST-<b>KODE</b>-0001</div>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Golongan / Klasifikasi (KIB)</label>
                    <select name="golongan" class="form-select">
                        <option value="">- Belum diklasifikasikan -</option>
                        @foreach (\App\Models\Kategori::GOLONGAN as $k => $v)<option value="{{ $k }}" @selected(old('golongan', $item->golongan) === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Umur Ekonomis</label>
                    <div class="input-group">
                        <input type="number" min="0" max="50" name="umur_ekonomis" value="{{ old('umur_ekonomis', $item->umur_ekonomis) }}" class="form-control" placeholder="bawaan">
                        <span class="input-group-text">tahun</span>
                    </div>
                    <div class="form-text">Untuk hitung nilai buku. Kosong = bawaan golongan (B: 5, C: 20, E: 4 th).</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Ikon</label>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach (\App\Models\Kategori::IKON as $ikon => $label)
                            <input type="radio" class="btn-check" name="ikon" id="ikon-{{ $ikon }}" value="{{ $ikon }}" @checked(old('ikon', $item->ikon) === $ikon)>
                            <label class="btn btn-outline-secondary" for="ikon-{{ $ikon }}" title="{{ $label }}"><i class="bi {{ $ikon }}"></i></label>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Warna Label</label>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach (\App\Models\Kategori::WARNA as $w => $label)
                            <input type="radio" class="btn-check" name="warna" id="warna-{{ $w }}" value="{{ $w }}" @checked(old('warna', $item->warna) === $w)>
                            <label class="btn btn-outline-{{ $w }} btn-sm" for="warna-{{ $w }}">{{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2">{{ old('keterangan', $item->keterangan) }}</textarea>
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary">Simpan</button>
                <a href="{{ route('kategori.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
