@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Ruangan' : 'Tambah Ruangan')

@section('content')
<div class="card" style="max-width:800px">
    <div class="card-body">
        <form method="POST" action="{{ $item->exists ? route('ruangan.update', $item) : route('ruangan.store') }}">
            @csrf
            @if ($item->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode <span class="text-danger">*</span></label>
                    <input name="kode" value="{{ old('kode', $item->kode) }}" class="form-control" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Nama Ruangan <span class="text-danger">*</span></label>
                    <input name="nama" value="{{ old('nama', $item->nama) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jenis <span class="text-danger">*</span></label>
                    <select name="jenis" class="form-select">
                        @foreach (\App\Models\Ruangan::JENIS as $k => $v)
                            <option value="{{ $k }}" @selected(old('jenis', $item->jenis ?? 'kelas') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Gedung</label>
                    <input name="gedung" value="{{ old('gedung', $item->gedung) }}" class="form-control" list="daftarGedung">
                    <datalist id="daftarGedung">@foreach (\App\Models\Gedung::orderBy('nama')->pluck('nama') as $n)<option value="{{ $n }}">@endforeach</datalist>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Lantai</label>
                    <input name="lantai" value="{{ old('lantai', $item->lantai) }}" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Penanggung Jawab</label>
                    <input name="penanggung_jawab" value="{{ old('penanggung_jawab', $item->penanggung_jawab) }}" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2">{{ old('keterangan', $item->keterangan) }}</textarea>
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary">Simpan</button>
                <a href="{{ route('ruangan.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
