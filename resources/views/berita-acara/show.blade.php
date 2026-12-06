@extends('layouts.app')
@section('title', $item->nomor)
@section('actions')
    <a href="{{ route('berita-acara.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Berita Acara</a>
    @if ($item->penghapusan)<a href="{{ route('penghapusan.show', $item->penghapusan) }}" class="btn btn-outline-secondary">Pengajuan {{ $item->penghapusan->nomor }}</a>@endif
    @if ($item->mutasi)<a href="{{ route('mutasi.show', $item->mutasi) }}" class="btn btn-outline-secondary">Mutasi {{ $item->mutasi->nomor }}</a>@endif
    <a href="{{ route('berita-acara.cetak', $item) }}" target="_blank" class="btn btn-primary"><i class="bi bi-printer"></i> Cetak / Simpan PDF</a>
@endsection

@section('content')
<div class="card mx-auto" style="max-width:820px">
    <div class="card-body p-4 p-md-5">
        <div class="text-center border-bottom border-3 border-dark-subtle pb-2 mb-3">
            <div class="fw-bold fs-5 text-uppercase">{{ config('sarpras.nama_sekolah') }}</div>
            @if (config('sarpras.alamat'))<div class="small">{{ config('sarpras.alamat') }}</div>@endif
        </div>
        @include('berita-acara._isi')
    </div>
</div>
@endsection
