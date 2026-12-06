@extends('layouts.app')
@section('title', 'Penghapusan ' . $item->nomor)
@section('actions')
    <a href="{{ route('penghapusan.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Kembali</a>
    @if ($item->beritaAcara)
        <a href="{{ route('berita-acara.show', $item->beritaAcara) }}" class="btn btn-primary"><i class="bi bi-file-earmark-check"></i> {{ $item->beritaAcara->nomor }}</a>
    @endif
    @if ($item->status !== 'disetujui')
        @include('partials.delete', ['action' => route('penghapusan.destroy', $item), 'label' => 'Batalkan Pengajuan', 'confirm' => 'Batalkan pengajuan penghapusan ini?'])
    @endif
@endsection

@section('content')
@php $inv = $item->inventaris; $w = \App\Models\Penghapusan::WARNA[$item->status]; @endphp
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-3 align-items-start mb-3">
                    @if ($inv)@include('inventaris._ikon', ['aset' => $inv, 'ukuran' => 56])@endif
                    <div class="flex-grow-1">
                        <h5 class="mb-0">{{ $inv?->nama ?? '(aset tidak ditemukan)' }}</h5>
                        <div class="small text-muted"><span class="font-monospace">{{ $inv?->kode }}</span> · {{ $inv?->kategori?->nama }} · {{ $inv?->ruangan?->nama ?? '-' }}</div>
                        <div class="mt-1 d-flex gap-1">
                            <span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis">{{ $item->status_label }}</span>
                            @if ($inv)@include('inventaris._kondisi', ['kondisi' => $inv->kondisi])@endif
                            @if ($inv?->trashed())<span class="pill bg-secondary-subtle text-secondary-emphasis">Diarsipkan</span>@endif
                        </div>
                    </div>
                    <span class="font-monospace small text-muted">{{ $item->nomor }}</span>
                </div>
                @include('penghapusan._pertimbangan', ['p' => $item, 't' => $pertimbangan])
                <table class="table table-sm mt-3 mb-0">
                    <tr><th style="width:30%">Jumlah Dihapus</th><td>{{ $item->jumlah }} {{ $inv?->satuan }} @if ($item->asetDihapus && $item->asetDihapus->kode !== $inv?->kode)<span class="text-muted">(dipisah sebagai {{ $item->asetDihapus->kode }})</span>@endif</td></tr>
                    <tr><th>Alasan</th><td>{{ $item->alasan_label }}</td></tr>
                    <tr><th>Keterangan</th><td style="white-space:pre-line">{{ $item->keterangan ?: '-' }}</td></tr>
                    <tr><th>Tindak Lanjut</th><td>{{ $item->metode_label }}</td></tr>
                    <tr><th>Pengaju</th><td>{{ $item->pengaju }} · {{ tgl($item->tanggal, 'd M Y') }}</td></tr>
                    @if ($item->disetujui_pada)
                        <tr><th>{{ $item->status === 'ditolak' ? 'Ditolak' : 'Disetujui' }}</th><td>{{ $item->penyetuju?->name }} · {{ tgl($item->disetujui_pada, 'd M Y H.i') }}
                            @if ($item->catatan_persetujuan)<div class="text-muted">“{{ $item->catatan_persetujuan }}”</div>@endif</td></tr>
                    @endif
                </table>
            </div>
        </div>
        @include('dokumentasi._galeri', ['dokumen' => $item->dokumentasi, 'judulKartu' => 'Foto Bukti Kondisi'])
    </div>
    <div class="col-lg-4">
        @if ($item->status === 'diajukan')
            <div class="card border-warning">
                <div class="card-header bg-warning-subtle fw-semibold">Persetujuan Kepala Sekolah</div>
                <div class="card-body">
                    @if (auth()->user()->bisaMenyetujui())
                        @include('penghapusan._form_setuju', ['p' => $item])
                    @else
                        <div class="small text-muted">Menunggu persetujuan Kepala Sekolah / admin.</div>
                    @endif
                </div>
            </div>
        @elseif ($item->beritaAcara)
            <div class="card border-success">
                <div class="card-body text-center">
                    <img src="{{ $item->beritaAcara->qr }}" width="110" height="110" alt="QR BA">
                    <div class="fw-semibold mt-2">{{ $item->beritaAcara->nomor }}</div>
                    <div class="small text-success"><i class="bi bi-patch-check-fill"></i> Ditandatangani digital oleh {{ $item->beritaAcara->penandatangan?->name }}</div>
                    <a href="{{ route('berita-acara.cetak', $item->beritaAcara) }}" target="_blank" class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-printer"></i> Cetak BA</a>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
