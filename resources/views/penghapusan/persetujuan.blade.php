@extends('layouts.app')
@section('title', 'Penghapusan & Mutasi Aset')
@include('penghapusan._header')

@section('content')
@include('penghapusan._statistik')
<div class="row g-3">
    <div class="col-xl-8 col-xxl-9">
        @include('penghapusan._tabs')
        <div class="d-flex align-items-center mb-2">
            <span class="fw-semibold">Persetujuan Penghapusan</span>
            <span class="small text-muted ms-2">· {{ $items->count() }} pengajuan menunggu keputusan Kepala Sekolah</span>
        </div>
        @unless (auth()->user()->bisaMenyetujui())
            <div class="alert alert-info small py-2">Hanya <b>Kepala Sekolah</b> atau <b>admin</b> yang dapat menyetujui penghapusan.</div>
        @endunless

        @forelse ($items as $p)
            @php $inv = $p->inventaris; @endphp
            <div class="card mb-3 border-start border-4 border-warning" id="hps{{ $p->id }}">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-3 align-items-start mb-2">
                        @if ($inv)@include('inventaris._ikon', ['aset' => $inv, 'ukuran' => 48])@endif
                        <div class="flex-grow-1">
                            <a href="{{ route('penghapusan.show', $p) }}" class="fw-semibold text-decoration-none text-body">{{ $inv?->nama }}</a>
                            <span class="small text-muted">· {{ $p->jumlah }} dari {{ $inv?->jumlah }} {{ $inv?->satuan }}</span>
                            <div class="small text-muted"><span class="font-monospace">{{ $inv?->kode }}</span> · {{ $inv?->ruangan?->nama ?? '-' }} · kondisi {{ $inv?->kondisi_label }}</div>
                            <div class="small mt-1"><b>{{ $p->alasan_label }}</b>{{ $p->keterangan ? ' — ' . $p->keterangan : '' }}</div>
                            <div class="small text-muted">Diajukan {{ $p->pengaju }} · {{ tgl($p->tanggal, 'd M Y') }} · rencana: {{ $p->metode_label }}</div>
                        </div>
                        <span class="no-dok bg-danger-subtle text-danger-emphasis">{{ $p->nomor }}</span>
                    </div>
                    @include('penghapusan._pertimbangan', ['p' => $p, 't' => $p->pertimbangan])
                    @if ($p->dokumentasi->count())
                        <div class="d-flex gap-1 mt-2">
                            @foreach ($p->dokumentasi->take(4) as $d)
                                <a href="{{ $d->url }}" target="_blank">@if ($d->is_gambar)<img src="{{ $d->url }}" style="width:48px;height:48px;object-fit:cover;border-radius:8px">@else<span class="badge text-bg-light">PDF</span>@endif</a>
                            @endforeach
                        </div>
                    @endif
                    @if (auth()->user()->bisaMenyetujui())
                        <div class="mt-3">@include('penghapusan._form_setuju', ['p' => $p])</div>
                    @endif
                </div>
            </div>
        @empty
            <div class="card card-body text-center text-muted py-5 mb-3"><i class="bi bi-check2-all fs-1 d-block mb-2"></i>Tidak ada pengajuan penghapusan yang menunggu.</div>
        @endforelse

        <div class="card">
            <div class="card-header bg-white fw-semibold">Keputusan Terakhir</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-hps">
                    <thead><tr><th class="ps-3">No.</th><th>Aset</th><th>Keputusan</th><th>Oleh</th><th>Berita Acara</th></tr></thead>
                    <tbody>
                    @forelse ($riwayat as $p)
                        @php $w = \App\Models\Penghapusan::WARNA[$p->status]; @endphp
                        <tr>
                            <td class="ps-3"><a href="{{ route('penghapusan.show', $p) }}" class="no-dok bg-danger-subtle text-danger-emphasis text-decoration-none">{{ $p->nomor }}</a></td>
                            <td class="small">{{ $p->inventaris?->nama }} <span class="text-muted">({{ $p->jumlah }})</span></td>
                            <td><span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis">{{ $p->status_label }}</span>@if ($p->status === 'ditolak')<div class="small text-muted">{{ $p->catatan_persetujuan }}</div>@endif</td>
                            <td class="small">{{ $p->penyetuju?->name }}<div class="text-muted">{{ $p->disetujui_pada?->diffForHumans() }}</div></td>
                            <td class="small">@if ($p->beritaAcara)<a href="{{ route('berita-acara.show', $p->beritaAcara) }}">{{ $p->beritaAcara->nomor }}</a>@else - @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada keputusan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-xxl-3">@include('penghapusan._sidebar')</div>
</div>
@endsection
