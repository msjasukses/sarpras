@extends('layouts.app')
@section('title', 'Pengadaan & Penerimaan Aset')
@include('pengadaan._header')

@section('content')
@include('pengadaan._tabs')
<div class="row g-3">
    <div class="col-xl-8">
        <div class="d-flex align-items-center mb-2">
            <span class="fw-semibold">Menunggu Persetujuan</span>
            <span class="small text-muted ms-2">· {{ $menunggu->count() }} pengajuan, diurutkan dari prioritas tertinggi</span>
        </div>
        @unless (auth()->user()->bisaMenyetujui())
            <div class="alert alert-info small py-2">Anda dapat melihat daftar ini, tetapi hanya <b>admin</b> atau <b>Kepala Sekolah</b> yang dapat menyetujui atau menolak.</div>
        @endunless

        @forelse ($menunggu as $p)
            @php $wp = \App\Models\Pengadaan::WARNA_PRIORITAS[$p->prioritas] ?? 'secondary'; @endphp
            <div class="card mb-3 border-start border-4 border-{{ $wp }}">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex gap-2 align-items-center flex-wrap">
                                <span class="no-dok">{{ $p->nomor }}</span>
                                <span class="pill bg-{{ $wp }}-subtle text-{{ $wp }}-emphasis">Prioritas {{ \App\Models\Pengadaan::PRIORITAS[$p->prioritas] }}</span>
                                @if ($p->dibutuhkan_tanggal)<span class="small {{ $p->dibutuhkan_tanggal->isPast() ? 'text-danger' : 'text-muted' }}"><i class="bi bi-calendar-event"></i> Dibutuhkan {{ tgl($p->dibutuhkan_tanggal, 'd M Y') }}</span>@endif
                            </div>
                            <a href="{{ route('pengadaan.show', $p) }}" class="fw-semibold text-decoration-none text-body d-block mt-1">{{ $p->judul }}</a>
                            <div class="small text-muted">{{ $p->pengaju }}{{ $p->unit ? ' · ' . $p->unit : '' }} · diajukan {{ tgl($p->tanggal, 'd M Y') }}{{ $p->sumber_dana ? ' · Dana ' . $p->sumber_dana : '' }}{{ $p->supplier ? ' · Rencana: ' . $p->supplier->nama : '' }}</div>
                            @if ($p->alasan)<div class="small mt-1">“{{ $p->alasan }}”</div>@endif
                        </div>
                        <div class="text-end">
                            <div class="small text-muted">Total estimasi</div>
                            <div class="fs-5 fw-bold">{{ rupiah($p->total_estimasi) }}</div>
                        </div>
                    </div>
                    <table class="table table-sm small mt-2 mb-2">
                        <thead><tr><th>Barang</th><th>Jenis</th><th class="text-end">Qty</th><th class="text-end">Harga Est.</th><th class="text-end">Subtotal</th></tr></thead>
                        <tbody>
                        @foreach ($p->detail as $d)
                            <tr><td>{{ $d->nama_barang }} <span class="text-muted">{{ $d->spesifikasi }}</span></td><td>{{ $d->jenis === 'bhp' ? 'Habis pakai' : ($d->kategori?->nama ?? 'Aset') }}</td>
                                <td class="text-end">{{ $d->jumlah }} {{ $d->satuan }}</td><td class="text-end">{{ rupiah($d->harga_estimasi) }}</td><td class="text-end">{{ rupiah($d->jumlah * $d->harga_estimasi) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                    @if ($p->dokumentasi->count())
                        <div class="d-flex gap-2 flex-wrap mb-2 small">
                            <span class="text-muted"><i class="bi bi-paperclip"></i> Lampiran:</span>
                            @foreach ($p->dokumentasi as $dok)<a href="{{ $dok->url }}" target="_blank">{{ \Illuminate\Support\Str::limit($dok->nama_asli, 30) }}</a>@endforeach
                        </div>
                    @endif
                    @if (auth()->user()->bisaMenyetujui())
                        <form method="POST" id="setuju{{ $p->id }}" action="{{ route('pengadaan.setujui', $p) }}">@csrf</form>
                        <form method="POST" id="tolak{{ $p->id }}" action="{{ route('pengadaan.tolak', $p) }}">@csrf</form>
                        <div class="input-group input-group-sm">
                            <input name="catatan" form="setuju{{ $p->id }}" class="form-control" placeholder="Catatan persetujuan (wajib bila ditolak)" oninput="document.getElementById('cTolak{{ $p->id }}').value = this.value">
                            <input type="hidden" name="catatan" form="tolak{{ $p->id }}" id="cTolak{{ $p->id }}">
                            <button form="setuju{{ $p->id }}" class="btn btn-success"><i class="bi bi-check-lg"></i> Setujui</button>
                            <button form="tolak{{ $p->id }}" class="btn btn-outline-danger"><i class="bi bi-x-lg"></i> Tolak</button>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="card card-body text-center text-muted py-5"><i class="bi bi-check2-all fs-1 d-block mb-2"></i>Tidak ada pengajuan yang menunggu persetujuan.</div>
        @endforelse

        <div class="card">
            <div class="card-header bg-white fw-semibold">Riwayat Keputusan Terakhir</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-pgd">
                    <thead><tr><th class="ps-3">No. Pengajuan</th><th>Barang</th><th>Keputusan</th><th>Oleh</th><th>Catatan</th></tr></thead>
                    <tbody>
                    @forelse ($riwayat as $p)
                        <tr>
                            <td class="ps-3"><a href="{{ route('pengadaan.show', $p) }}" class="no-dok text-decoration-none">{{ $p->nomor }}</a></td>
                            <td class="small">{{ $p->ringkasan_barang }}</td>
                            <td>@include('pengadaan._status', ['status' => $p->status])</td>
                            <td class="small">{{ $p->penyetuju?->name }}<div class="text-muted">{{ tgl($p->disetujui_pada, 'd M Y H:i') }}</div></td>
                            <td class="small">{{ $p->catatan_persetujuan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada keputusan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">@include('pengadaan._sidebar')</div>
</div>
@endsection
