@extends('layouts.app')
@section('title', 'Pengadaan & Penerimaan Aset')
@include('pengadaan._header', ['cariPlaceholder' => 'Cari aset / nomor / berkas...'])

@section('content')
@include('pengadaan._tabs')

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
                <span class="fw-semibold me-1">Foto &amp; Dokumentasi Aset</span>
                <a href="{{ route('dokumentasi.index', request()->except('jenis', 'page')) }}" class="btn btn-sm {{ request('jenis') ? 'btn-outline-secondary' : 'btn-dark' }}">Semua <span class="opacity-75">{{ $hitung->sum() }}</span></a>
                @foreach (\App\Models\Dokumentasi::JENIS as $k => $v)
                    <a href="{{ route('dokumentasi.index', ['jenis' => $k] + request()->except('jenis', 'page')) }}" class="btn btn-sm {{ request('jenis') === $k ? 'btn-dark' : 'btn-outline-secondary' }}">{{ $v }} <span class="opacity-75">{{ $hitung[$k] ?? 0 }}</span></a>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body py-2 d-flex align-items-center">
                <span class="small text-muted me-2">Tampilkan:</span>
                <div class="btn-group btn-group-sm">
                    @foreach (['' => 'Semua', 'foto' => 'Foto', 'dokumen' => 'Dokumen PDF'] as $k => $v)
                        <a href="{{ route('dokumentasi.index', array_filter(['tipe' => $k] + request()->except('tipe', 'page'))) }}" class="btn btn-outline-secondary {{ request('tipe', '') === $k ? 'active' : '' }}">{{ $v }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-upload me-1"></i> Unggah Dokumentasi</div>
    <form method="POST" action="{{ route('dokumentasi.store') }}" enctype="multipart/form-data" class="card-body row g-2">
        @csrf
        <div class="col-md-4"><input type="file" name="berkas[]" multiple accept="image/*,application/pdf" class="form-control" required></div>
        <div class="col-md-2">
            <select name="jenis" class="form-select">
                @foreach (\App\Models\Dokumentasi::JENIS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="inventaris_id" class="form-select">
                <option value="">- Kaitkan ke aset (opsional) -</option>
                @foreach ($inventaris as $i)<option value="{{ $i->id }}" @selected(request('inventaris_id') == $i->id)>{{ $i->kode }} - {{ $i->nama }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2"><input name="judul" class="form-control" placeholder="Keterangan"></div>
        <div class="col-md-1"><button class="btn btn-primary w-100">Unggah</button></div>
        <div class="col-12 form-text mt-0">Foto (jpg/png/webp) atau PDF, maks. 5 MB per berkas, hingga 10 berkas sekaligus.</div>
    </form>
</div>

<div class="row g-3">
    @forelse ($items as $d)
        <div class="col-6 col-md-4 col-lg-3 col-xxl-2">@include('dokumentasi._item', ['d' => $d])</div>
    @empty
        <div class="col-12"><div class="card card-body text-center text-muted py-5"><i class="bi bi-images fs-1 d-block mb-2"></i>Belum ada dokumentasi.</div></div>
    @endforelse
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
