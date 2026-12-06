@extends('layouts.app')
@section('title', 'Mutasi Aset: ' . $item->nama)

@section('content')
<div class="card" style="max-width:760px">
    <div class="card-body">
        <div class="alert alert-light border small">
            <b>{{ $item->kode }}</b> · Lokasi sekarang: <b>{{ $item->ruangan?->nama ?? '-' }}</b> ·
            Kondisi: <b>{{ $item->kondisi_label }}</b> · Jumlah: <b>{{ $item->jumlah }} {{ $item->satuan }}</b><br>
            Jika hanya sebagian unit yang dipindah / berubah kondisi, isi jumlahnya. Sistem akan memecah data menjadi aset baru dengan kode sendiri agar lokasi tiap unit tetap terlacak.
        </div>
        <form method="POST" action="{{ route('inventaris.mutasi.store', $item) }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jumlah Unit <span class="text-danger">*</span></label>
                    <input type="number" name="jumlah" min="1" max="{{ $item->jumlah }}" value="{{ old('jumlah', $item->jumlah) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kondisi Baru <span class="text-danger">*</span></label>
                    <select name="kondisi" class="form-select">
                        @foreach (\App\Models\Inventaris::KONDISI as $k => $v)<option value="{{ $k }}" @selected(old('kondisi', $item->kondisi) === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Ruangan Tujuan</label>
                    <select name="ruangan_id" class="form-select">
                        <option value="">- Tanpa ruangan / gudang -</option>
                        @foreach ($ruangan as $r)<option value="{{ $r->id }}" @selected(old('ruangan_id', $item->ruangan_id) == $r->id)>{{ $r->kode }} - {{ $r->nama }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Keterangan</label>
                    <input name="keterangan" value="{{ old('keterangan') }}" class="form-control" placeholder="Mis. dipindah untuk kelas baru">
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary">Simpan Mutasi</button>
                <a href="{{ route('inventaris.show', $item) }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
