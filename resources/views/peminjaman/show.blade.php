@extends('layouts.app')
@section('title', 'Detail Peminjaman ' . $item->nomor)
@section('actions')
    <a href="{{ in_array($item->status, \App\Models\Peminjaman::STATUS_AKTIF) ? route('peminjaman.index') : ($item->status === 'diajukan' ? route('peminjaman.persetujuan') : route('peminjaman.riwayat')) }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Kembali</a>
    <a href="{{ route('peminjaman.bukti', $item) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak Bukti</a>
    @if ($item->status === 'diajukan')
        <a href="{{ route('peminjaman.edit', $item) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Ubah</a>
    @endif
    @if (in_array($item->status, ['diajukan', 'disetujui']))
        <form method="POST" action="{{ route('peminjaman.batalkan', $item) }}" data-confirm="Batalkan peminjaman ini?">@csrf
            <button class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Batalkan</button>
        </form>
    @endif
    @if ($item->status === 'disetujui')
        <form method="POST" action="{{ route('peminjaman.serahkan', $item) }}" data-confirm="Catat serah terima {{ $item->tipe === 'ruang' ? 'ruang' : 'barang' }} sekarang?">@csrf
            <button class="btn btn-primary"><i class="bi bi-box-arrow-right"></i> Serah Terima</button>
        </form>
    @endif
    @if ($item->status === 'dipinjam')
        <a href="{{ route('peminjaman.kembali', $item) }}" class="btn btn-success"><i class="bi bi-box-arrow-in-left"></i> Proses Kembali</a>
    @endif
@endsection

@section('content')
@php
    $langkah = collect([
        ['Diajukan', $item->created_at, 'bi-send', 'secondary', 'oleh ' . ($item->user?->name ?? '-')],
        $item->disetujui_pada
            ? [$item->status === 'ditolak' ? 'Ditolak' : 'Disetujui', $item->disetujui_pada, $item->status === 'ditolak' ? 'bi-x-circle' : 'bi-check2-circle', $item->status === 'ditolak' ? 'danger' : 'success',
               'oleh ' . ($item->penyetuju?->name ?? '-') . ($item->catatan_persetujuan ? ' — “' . $item->catatan_persetujuan . '”' : '')]
            : null,
        $item->dipinjam_pada ? ['Serah terima / mulai dipakai', $item->dipinjam_pada, 'bi-box-arrow-right', 'primary', null] : null,
        $item->dikembalikan_pada ? ['Dikembalikan', $item->dikembalikan_pada, 'bi-box-arrow-in-left', $item->keterlambatan ? 'warning' : 'success',
            ($item->keterlambatan ? 'terlambat ' . $item->keterlambatan : 'tepat waktu') . ($item->catatan_pengembalian ? ' — “' . $item->catatan_pengembalian . '”' : '')] : null,
        $item->status === 'dibatalkan' ? ['Dibatalkan', $item->updated_at, 'bi-slash-circle', 'secondary', null] : null,
    ])->filter();
    $berikut = match ($item->status) {
        'diajukan' => 'Menunggu persetujuan admin', 'disetujui' => 'Menunggu serah terima (' . tgl($item->mulai, 'd M H.i') . ')',
        'dipinjam' => 'Menunggu pengembalian (batas ' . tgl($item->selesai, 'd M H.i') . ')', default => null,
    };
@endphp
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-3 align-items-center mb-3">
                    <span class="avatar" style="width:52px;height:52px;background:{{ $item->warna_avatar }};font-size:1.1rem">{{ $item->inisial }}</span>
                    <div>
                        <div class="fw-bold fs-5">{{ $item->peminjam }}</div>
                        <div class="small text-muted">{{ $item->kategori_label }}{{ $item->unit ? ' · ' . $item->unit : '' }}{{ $item->kontak ? ' · ' . $item->kontak : '' }}</div>
                    </div>
                    <div class="ms-auto text-end">
                        <span class="badge fs-6 text-bg-{{ $item->status_warna }}">{{ $item->status_label }}</span>
                        <div class="small text-muted font-monospace mt-1">{{ $item->nomor }}</div>
                    </div>
                </div>
                <div class="row g-2 text-center small">
                    <div class="col-6 col-md-3"><div class="bg-body-tertiary rounded-3 p-2"><div class="text-muted">Jenis</div><div class="fw-semibold">{{ $item->tipe === 'ruang' ? 'Booking Ruang' : 'Pinjam Barang' }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="bg-body-tertiary rounded-3 p-2"><div class="text-muted">Mulai</div><div class="fw-semibold">{{ tgl($item->mulai, 'd M Y H.i') }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="bg-body-tertiary rounded-3 p-2"><div class="text-muted">Batas Kembali</div><div class="fw-semibold {{ $item->terlambat ? 'text-danger' : '' }}">{{ tgl($item->selesai, 'd M Y H.i') }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="bg-body-tertiary rounded-3 p-2"><div class="text-muted">Durasi</div><div class="fw-semibold">{{ $item->durasi }}</div></div></div>
                </div>
                <div class="mt-3 small"><span class="text-muted">Keperluan:</span> {{ $item->keperluan }}</div>
                @if ($item->keterlambatan)
                    <div class="alert alert-danger py-2 small mt-2 mb-0"><i class="bi bi-exclamation-triangle"></i> {{ $item->dikembalikan_pada ? 'Dikembalikan terlambat' : 'Sudah melewati batas kembali' }} {{ $item->keterlambatan }}.</div>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">{{ $item->tipe === 'ruang' ? 'Ruangan' : 'Aset yang Dipinjam' }}</div>
            @if ($item->tipe === 'ruang')
                <div class="card-body d-flex gap-3 align-items-center">
                    <span class="avatar" style="width:44px;height:44px;border-radius:12px;background:#7c3aed"><i class="bi bi-door-open fs-5"></i></span>
                    <div>
                        <div class="fw-semibold">{{ $item->ruangan?->nama }}</div>
                        <div class="small text-muted">{{ $item->ruangan?->kode }} · {{ $item->ruangan?->jenis_label }} · PJ: {{ $item->ruangan?->penanggung_jawab ?: '-' }}</div>
                    </div>
                    @if ($item->ruangan)<a href="{{ route('peminjaman.riwayat-detail', ['ruangan_id' => $item->ruangan_id]) }}" class="btn btn-sm btn-outline-secondary ms-auto">Riwayat ruang ini</a>@endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0 tbl-pjm">
                        <thead><tr><th class="ps-3">Aset</th><th>Lokasi Asal</th><th class="text-end">Jumlah</th><th>Kondisi Saat Ini</th><th>Kondisi Kembali</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($item->detail as $d)
                            <tr>
                                <td class="ps-3">
                                    @if ($d->inventaris)
                                        <div class="d-flex gap-2 align-items-center">
                                            @include('inventaris._ikon', ['aset' => $d->inventaris, 'ukuran' => 34])
                                            <div class="lh-sm"><a href="{{ route('inventaris.show', $d->inventaris) }}" class="fw-semibold text-decoration-none">{{ $d->inventaris->nama }}</a><div class="small text-muted font-monospace">{{ $d->inventaris->kode }}</div></div>
                                        </div>
                                    @else <span class="text-muted">(aset dihapus)</span> @endif
                                </td>
                                <td class="small">{{ $d->inventaris?->ruangan?->nama ?? '-' }}</td>
                                <td class="text-end">{{ $d->jumlah }} {{ $d->inventaris?->satuan }}</td>
                                <td>@if ($d->inventaris)@include('inventaris._kondisi', ['kondisi' => $d->inventaris->kondisi])@endif</td>
                                <td>@if ($d->kondisi_kembali)@include('inventaris._kondisi', ['kondisi' => $d->kondisi_kembali])<div class="small text-muted">{{ $d->keterangan }}</div>@else<span class="text-muted small">-</span>@endif</td>
                                <td class="text-end pe-3">@if ($d->inventaris)<a href="{{ route('peminjaman.riwayat-detail', ['inventaris_id' => $d->inventaris_id]) }}" class="btn btn-sm btn-outline-secondary" title="Riwayat peminjaman aset ini"><i class="bi bi-clock-history"></i></a>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @if ($perbaikan->count())
            <div class="card mb-3 border-danger">
                <div class="card-header bg-danger-subtle fw-semibold"><i class="bi bi-tools"></i> Tindak Lanjut Kerusakan</div>
                <ul class="list-group list-group-flush">
                    @foreach ($perbaikan as $pm)
                        <li class="list-group-item small d-flex justify-content-between">
                            <a href="{{ route('pemeliharaan.show', $pm) }}">{{ $pm->nomor }} · {{ $pm->objek }}</a>
                            @include('pemeliharaan._status', ['status' => $pm->status])
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($lainnya->count())
            <div class="card">
                <div class="card-header bg-white d-flex">
                    <span class="fw-semibold">Peminjaman Lain oleh {{ $item->peminjam }}</span>
                    <a href="{{ route('peminjaman.riwayat-detail', ['peminjam' => $item->peminjam]) }}" class="small ms-auto">Semua riwayat &rarr;</a>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach ($lainnya as $l)
                        <a href="{{ route('peminjaman.show', $l) }}" class="list-group-item list-group-item-action small d-flex justify-content-between">
                            <span>{{ tgl($l->mulai, 'd M Y') }} · {{ \Illuminate\Support\Str::limit($l->objek, 50) }}</span>
                            <span class="badge text-bg-{{ $l->status_warna }}">{{ $l->status_label }}</span>
                        </a>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        @if ($item->status === 'diajukan')
            <div class="card mb-3 border-warning">
                <div class="card-header bg-warning-subtle fw-semibold">Persetujuan</div>
                <div class="card-body">
                    <div class="small mb-2 {{ $kendala ? 'text-danger' : 'text-success' }}"><i class="bi bi-{{ $kendala ? 'exclamation-triangle' : 'check-circle' }}"></i> {{ $kendala ?: 'Tersedia, tidak bentrok.' }}</div>
                    @if (auth()->user()->bisaMenyetujui())
                        <form method="POST" action="{{ route('peminjaman.setujui', $item) }}" id="formSetuju">@csrf</form>
                        <form method="POST" action="{{ route('peminjaman.tolak', $item) }}" id="formTolak">@csrf</form>
                        <textarea name="catatan" form="formSetuju" class="form-control mb-2" rows="2" placeholder="Catatan (wajib bila ditolak)" oninput="document.getElementById('catatanTolak').value = this.value"></textarea>
                        <input type="hidden" name="catatan" form="formTolak" id="catatanTolak">
                        <div class="d-flex gap-2">
                            <button form="formSetuju" class="btn btn-success flex-fill" @disabled($kendala)><i class="bi bi-check-lg"></i> Setujui</button>
                            <button form="formTolak" class="btn btn-outline-danger flex-fill"><i class="bi bi-x-lg"></i> Tolak</button>
                        </div>
                    @else
                        <div class="small text-muted">Menunggu persetujuan admin sarpras.</div>
                    @endif
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-clock-history me-1"></i> Riwayat Status</div>
            <div class="card-body">
                @foreach ($langkah as [$judul, $waktu, $ikon, $w, $ket])
                    <div class="d-flex gap-3 pb-3 position-relative">
                        <div class="position-absolute border-start" style="left:15px;top:32px;bottom:0"></div>
                        <span class="flex-shrink-0 rounded-circle d-inline-flex align-items-center justify-content-center bg-{{ $w }}-subtle text-{{ $w }}-emphasis" style="width:32px;height:32px"><i class="bi {{ $ikon }}"></i></span>
                        <div class="small">
                            <div class="fw-semibold">{{ $judul }}</div>
                            <div class="text-muted">{{ tgl($waktu, 'd M Y H.i') }}</div>
                            @if ($ket)<div>{{ $ket }}</div>@endif
                        </div>
                    </div>
                @endforeach
                @if ($berikut)
                    <div class="d-flex gap-3">
                        <span class="flex-shrink-0 rounded-circle d-inline-flex align-items-center justify-content-center border border-2 border-dashed text-muted" style="width:32px;height:32px;border-style:dashed!important"><i class="bi bi-three-dots"></i></span>
                        <div class="small text-muted align-self-center">{{ $berikut }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .avatar { width: 36px; height: 36px; border-radius: 50%; color: #fff; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .tbl-pjm th { font-size: .72rem !important; text-transform: uppercase; letter-spacing: .04em; color: #64748b; background: #f8fafc; }
</style>
@endpush
