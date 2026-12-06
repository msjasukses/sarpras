@extends('layouts.app')
@section('title', 'Mutasi ' . $item->nomor)
@section('actions')
    <a href="{{ route('mutasi.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Kembali</a>
    @if ($item->beritaAcara)
        <a href="{{ route('berita-acara.show', $item->beritaAcara) }}" class="btn btn-primary"><i class="bi bi-file-earmark-check"></i> {{ $item->beritaAcara->nomor }}</a>
    @endif
    @if ($item->status !== 'selesai')
        @include('partials.delete', ['action' => route('mutasi.destroy', $item), 'label' => 'Batalkan', 'confirm' => 'Batalkan pengajuan mutasi ini?'])
    @endif
@endsection

@section('content')
@php $inv = $item->inventaris; $w = \App\Models\MutasiAset::WARNA[$item->status]; @endphp
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-3 align-items-start mb-3">
                    @if ($inv)@include('inventaris._ikon', ['aset' => $inv, 'ukuran' => 56])@endif
                    <div class="flex-grow-1">
                        <h5 class="mb-0">{{ $inv?->nama }}</h5>
                        <div class="small text-muted"><span class="font-monospace">{{ $inv?->kode }}</span> · {{ $item->jumlah }} {{ $inv?->satuan }} · {{ \App\Models\MutasiAset::JENIS[$item->jenis] }}</div>
                        <span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis mt-1">{{ \App\Models\MutasiAset::STATUS[$item->status] }}</span>
                    </div>
                    <span class="font-monospace small text-muted">{{ $item->nomor }}</span>
                </div>
                <div class="d-flex align-items-center gap-3 p-3 bg-body-tertiary rounded-3 mb-3">
                    <div class="text-center flex-fill"><div class="small text-muted">Dari</div><div class="fw-semibold">{{ $item->asal }}</div></div>
                    <i class="bi bi-arrow-right fs-3 text-primary"></i>
                    <div class="text-center flex-fill"><div class="small text-muted">Ke</div><div class="fw-semibold">{{ $item->tujuan }}</div></div>
                </div>
                <table class="table table-sm mb-0">
                    <tr><th style="width:30%">Alasan</th><td>{{ $item->alasan }}</td></tr>
                    <tr><th>Pengaju</th><td>{{ $item->pengaju }} · {{ tgl($item->tanggal, 'd M Y') }}</td></tr>
                    @if ($item->disetujui_pada)
                        <tr><th>{{ $item->status === 'ditolak' ? 'Ditolak' : 'Disetujui' }}</th><td>{{ $item->penyetuju?->name }} · {{ tgl($item->disetujui_pada, 'd M Y H.i') }}
                            @if ($item->catatan_persetujuan)<div class="text-muted">“{{ $item->catatan_persetujuan }}”</div>@endif</td></tr>
                    @endif
                    @if ($item->status === 'selesai')
                        <tr><th>Serah Terima</th><td>{{ tgl($item->tanggal_pelaksanaan, 'd M Y') }} · diterima {{ $item->penerima }}</td></tr>
                        <tr><th>Aset Hasil</th><td>@if ($item->asetHasil)<a href="{{ route('inventaris.show', $item->asetHasil) }}">{{ $item->asetHasil->kode }}</a>{{ $item->asetHasil->trashed() ? ' (diarsipkan, keluar unit)' : '' }}@endif</td></tr>
                    @endif
                </table>
            </div>
        </div>
        @include('dokumentasi._galeri', ['dokumen' => $dokumen, 'judulKartu' => 'Foto Aset', 'tautan' => array_filter(['mutasi_id' => $item->id, 'inventaris_id' => $item->inventaris_id])])
    </div>
    <div class="col-lg-4">
        @if ($item->status === 'diajukan')
            <div class="card border-warning">
                <div class="card-header bg-warning-subtle fw-semibold">Persetujuan Kepala Sekolah</div>
                <div class="card-body">
                    @if (auth()->user()->bisaMenyetujui())
                        <form method="POST" id="setuju" action="{{ route('mutasi.setujui', $item) }}">@csrf</form>
                        <form method="POST" id="tolak" action="{{ route('mutasi.tolak', $item) }}">@csrf</form>
                        <textarea name="catatan" form="setuju" class="form-control form-control-sm mb-2" rows="2" placeholder="Catatan (wajib bila ditolak)" oninput="document.getElementById('cTolak').value = this.value"></textarea>
                        <input type="hidden" name="catatan" form="tolak" id="cTolak">
                        <div class="d-flex gap-2">
                            <button form="setuju" class="btn btn-success btn-sm flex-fill"><i class="bi bi-check-lg"></i> Setujui</button>
                            <button form="tolak" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-lg"></i> Tolak</button>
                        </div>
                    @else
                        <div class="small text-muted">Menunggu persetujuan Kepala Sekolah / admin.</div>
                    @endif
                </div>
            </div>
        @elseif ($item->status === 'disetujui')
            <div class="card border-primary" id="serahTerima">
                <div class="card-header bg-primary-subtle fw-semibold"><i class="bi bi-box-arrow-right"></i> Serah Terima Aset</div>
                <form method="POST" action="{{ route('mutasi.laksanakan', $item) }}" class="card-body" data-confirm="Laksanakan mutasi sekarang? Lokasi aset diperbarui dan berita acara diterbitkan.">@csrf
                    <label class="form-label small">Nama Penerima <span class="text-danger">*</span></label>
                    <input name="penerima" class="form-control form-control-sm mb-2" required placeholder="{{ $item->jenis === 'antar_unit' ? 'Perwakilan unit tujuan' : 'Penanggung jawab ruang tujuan' }}" value="{{ $item->ruanganTujuan?->penanggung_jawab }}">
                    <label class="form-label small">Tanggal Serah Terima</label>
                    <input type="date" name="tanggal_pelaksanaan" value="{{ today()->toDateString() }}" class="form-control form-control-sm mb-3">
                    <button class="btn btn-primary w-100">Laksanakan &amp; Terbitkan BA</button>
                </form>
            </div>
        @elseif ($item->beritaAcara)
            <div class="card border-success">
                <div class="card-body text-center">
                    <img src="{{ $item->beritaAcara->qr }}" width="110" height="110" alt="QR BA">
                    <div class="fw-semibold mt-2">{{ $item->beritaAcara->nomor }}</div>
                    <div class="small text-success"><i class="bi bi-patch-check-fill"></i> Ditandatangani digital</div>
                    <a href="{{ route('berita-acara.cetak', $item->beritaAcara) }}" target="_blank" class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-printer"></i> Cetak BA</a>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
