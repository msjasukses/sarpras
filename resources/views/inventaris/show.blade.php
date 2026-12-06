@extends('layouts.app')
@section('title', 'Detail & Spesifikasi Aset')
@section('actions')
    <a href="{{ route('inventaris.index', $item->trashed() ? [] : ['pilih' => $item->id]) }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Katalog</a>
    @unless ($item->trashed())
        <a href="{{ route('inventaris.label', ['ids' => [$item->id]]) }}" target="_blank" class="btn btn-outline-dark"><i class="bi bi-printer"></i> Print Label</a>
        <a href="{{ route('inventaris.mutasi', $item) }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left-right"></i> Pindah / Ubah Kondisi</a>
        <a href="{{ route('peminjaman.create', ['tipe' => 'barang', 'inventaris_id' => $item->id]) }}" class="btn btn-outline-primary"><i class="bi bi-arrow-repeat"></i> Pinjamkan</a>
        <a href="{{ route('pemeliharaan.create', ['inventaris_id' => $item->id]) }}" class="btn btn-outline-danger"><i class="bi bi-tools"></i> Pemeliharaan</a>
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Lainnya</button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('mutasi.create', ['inventaris_id' => $item->id]) }}"><i class="bi bi-file-earmark-arrow-up me-1"></i> Ajukan mutasi resmi (dengan BA)</a></li>
                <li><a class="dropdown-item text-danger" href="{{ route('penghapusan.create', ['inventaris_id' => $item->id]) }}"><i class="bi bi-trash3 me-1"></i> Ajukan penghapusan aset</a></li>
            </ul>
        </div>
        <a href="{{ route('inventaris.edit', $item) }}" class="btn btn-primary"><i class="bi bi-pencil"></i> Ubah</a>
    @endunless
@endsection

@section('content')
@if ($item->trashed())
    <div class="alert alert-secondary d-flex align-items-center gap-2">
        <i class="bi bi-archive fs-4"></i>
        <div>Aset ini sudah <b>dikeluarkan dari inventaris</b> pada {{ tgl($item->deleted_at, 'd F Y') }} (dihapuskan atau dimutasi keluar). Data ditampilkan sebagai arsip.
            @php $hps = \App\Models\Penghapusan::where('aset_dihapus_id', $item->id)->with('beritaAcara')->first(); @endphp
            @if ($hps?->beritaAcara) Lihat <a href="{{ route('berita-acara.show', $hps->beritaAcara) }}">{{ $hps->beritaAcara->nomor }}</a>.@endif
        </div>
    </div>
@endif
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                @if ($item->foto)
                    <img src="{{ $item->foto_url }}" class="w-100 rounded-3 mb-3 object-fit-cover" style="max-height:260px" alt="Foto {{ $item->nama }}">
                @endif
                <div class="d-flex gap-3 align-items-center mb-3">
                    @unless ($item->foto) @include('inventaris._ikon', ['aset' => $item, 'ukuran' => 56]) @endunless
                    <div>
                        <h5 class="mb-0">{{ $item->nama }}</h5>
                        <div class="text-muted font-monospace small">{{ $item->kode }}</div>
                        <div class="mt-1 d-flex gap-1 flex-wrap">
                            @include('inventaris._kondisi', ['kondisi' => $item->kondisi])
                            @if ($item->kategori)<span class="pill bg-{{ $item->kategori->warna_class }}-subtle text-{{ $item->kategori->warna_class }}-emphasis">{{ $item->kategori->nama }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-3 align-items-center p-2 rounded-3 bg-body-tertiary">
                    <img src="{{ $item->qr }}" alt="QR {{ $item->kode }}" width="96" height="96" class="bg-white rounded-2 p-1 border">
                    <div class="small">
                        <div class="fw-semibold">QR Code Aset</div>
                        <div class="text-muted">Pindai untuk membuka info aset ini.</div>
                        <div class="text-muted text-break" style="font-size:.7rem">{{ $item->url_scan }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Identitas &amp; Perolehan</div>
            <table class="table table-sm mb-0">
                <tr><th class="ps-3" style="width:42%">Kategori</th><td>{{ $item->kategori?->nama }} <span class="text-muted small">{{ $item->kategori?->golongan ? '· ' . $item->kategori->golongan_label : '' }}</span></td></tr>
                <tr><th class="ps-3">Lokasi / Ruangan</th><td>{{ $item->ruangan?->nama ?? 'Belum ditempatkan' }} {{ $item->ruangan?->gedung ? '· ' . $item->ruangan->gedung : '' }}</td></tr>
                <tr><th class="ps-3">Penanggung Jawab</th><td>{{ $item->ruangan?->penanggung_jawab ?: '-' }}</td></tr>
                <tr><th class="ps-3">Tahun Perolehan</th><td>{{ $item->tahun_perolehan ?: '-' }}</td></tr>
                <tr><th class="ps-3">Sumber Dana</th><td>{{ $item->sumber_dana ?: '-' }}</td></tr>
                <tr><th class="ps-3">Jumlah</th><td>{{ angka($item->jumlah) }} {{ $item->satuan }}</td></tr>
                <tr><th class="ps-3">Harga Satuan</th><td>{{ rupiah($item->harga) }}</td></tr>
                <tr><th class="ps-3">Total Nilai</th><td class="fw-semibold">{{ rupiah($item->total_nilai) }}</td></tr>
                <tr><th class="ps-3">Garansi</th><td>
                    @if ($item->garansi_sampai)
                        s.d. {{ tgl($item->garansi_sampai, 'd F Y') }}
                        <span class="pill bg-{{ $item->garansi_aktif ? 'success' : 'danger' }}-subtle text-{{ $item->garansi_aktif ? 'success' : 'danger' }}-emphasis">{{ $item->garansi_aktif ? 'Berlaku' : 'Habis' }}</span>
                    @else - @endif
                </td></tr>
                <tr><th class="ps-3">Keterangan</th><td>{{ $item->keterangan ?: '-' }}</td></tr>
            </table>
        </div>

        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Spesifikasi Teknis</div>
            <table class="table table-sm mb-0">
                <tr><th class="ps-3" style="width:42%">Merk / Tipe</th><td>{{ $item->merk ?: '-' }}</td></tr>
                <tr><th class="ps-3">Nomor Seri</th><td class="font-monospace">{{ $item->nomor_seri ?: '-' }}</td></tr>
                @foreach ($item->spesifikasi_detail ?? [] as $s)
                    <tr><th class="ps-3">{{ $s['nama'] }}</th><td>{{ $s['nilai'] }}</td></tr>
                @endforeach
                @if ($item->spesifikasi)<tr><th class="ps-3">Catatan</th><td style="white-space:pre-line">{{ $item->spesifikasi }}</td></tr>@endif
            </table>
        </div>
    </div>

    <div class="col-lg-7">
        @include('dokumentasi._galeri', [
            'dokumen' => $item->dokumentasi()->latest('id')->get(), 'judulKartu' => 'Foto & Dokumentasi Aset',
            'tautan' => ['inventaris_id' => $item->id], 'jenisDefault' => 'kondisi',
        ])
        <div class="card" id="linimasa">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span><i class="bi bi-clock-history me-1"></i> Riwayat Perubahan Aset</span>
                <span class="small text-muted fw-normal">mutasi, perubahan data, pemeliharaan &amp; peminjaman</span>
            </div>
            <div class="card-body">
                @forelse ($linimasa as $l)
                    <div class="d-flex gap-3 {{ $loop->last ? '' : 'pb-3' }} position-relative">
                        @unless ($loop->last)<div class="position-absolute border-start" style="left:15px;top:32px;bottom:0"></div>@endunless
                        <span class="flex-shrink-0 rounded-circle d-inline-flex align-items-center justify-content-center bg-{{ $l->warna }}-subtle text-{{ $l->warna }}-emphasis" style="width:32px;height:32px"><i class="bi {{ $l->ikon }}"></i></span>
                        <div class="small flex-grow-1">
                            <div class="fw-medium">
                                @if ($l->url)<a href="{{ $l->url }}" class="text-decoration-none">{{ $l->judul }}</a>@else{{ $l->judul }}@endif
                            </div>
                            @if ($l->keterangan)<div class="text-body-secondary">{{ $l->keterangan }}</div>@endif
                            <div class="text-muted">{{ $l->oleh ? $l->oleh . ' · ' : '' }}{{ tgl($l->waktu, 'd M Y H:i') }} · {{ $l->waktu?->diffForHumans() }}</div>
                        </div>
                    </div>
                @empty
                    <div class="text-muted text-center py-4">Belum ada riwayat.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
