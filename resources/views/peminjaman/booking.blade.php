@extends('layouts.app')
@section('title', 'Peminjaman & Penggunaan Aset')
@include('peminjaman._header')

@push('styles')
<style>
    .garis-waktu { position: relative; height: 44px; background: repeating-linear-gradient(90deg, #f8fafc 0, #f8fafc calc(100% / {{ $jamAkhir - $jamAwal }} - 1px), #e2e8f0 calc(100% / {{ $jamAkhir - $jamAwal }} - 1px), #e2e8f0 calc(100% / {{ $jamAkhir - $jamAwal }})); border-radius: 8px; cursor: pointer; }
    .blok { position: absolute; top: 4px; bottom: 4px; border-radius: 6px; padding: 2px 6px; font-size: .72rem; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; color: #fff; text-decoration: none; z-index: 2; }
    .blok:hover { filter: brightness(.92); color: #fff; }
    .blok.diajukan { background: repeating-linear-gradient(45deg, #94a3b8, #94a3b8 6px, #a3b1c4 6px, #a3b1c4 12px); }
    .blok.disetujui { background: #16a34a; }
    .blok.dipinjam { background: #2563eb; }
    .penanda-kini { position: absolute; top: -4px; bottom: -4px; width: 2px; background: #dc2626; z-index: 3; }
    .hari { border-radius: 10px; padding: .4rem .2rem; text-decoration: none; color: inherit; }
    .hari.aktif { background: #2563eb; color: #fff; }
</style>
@endpush

@section('content')
@include('peminjaman._statistik')
@include('peminjaman._tabs')

<div class="card mb-3">
    <div class="card-body d-flex flex-wrap gap-2 align-items-center">
        <a href="{{ route('peminjaman.booking', ['tanggal' => $awalMinggu->copy()->subWeek()->toDateString()] + request()->only('jenis')) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-chevron-left"></i></a>
        <div class="d-flex gap-1 flex-grow-1 text-center">
            @for ($i = 0; $i < 7; $i++)
                @php $h = $awalMinggu->copy()->addDays($i); $n = $perHari[$h->toDateString()] ?? 0; @endphp
                <a href="{{ route('peminjaman.booking', ['tanggal' => $h->toDateString()] + request()->only('jenis')) }}" class="hari flex-fill {{ $h->isSameDay($tanggal) ? 'aktif' : ($h->isToday() ? 'bg-primary-subtle' : 'bg-body-tertiary') }}">
                    <div class="small {{ $h->isWeekend() && ! $h->isSameDay($tanggal) ? 'text-danger' : '' }}">{{ $h->translatedFormat('D') }}</div>
                    <div class="fw-bold">{{ $h->format('d') }}</div>
                    <div style="font-size:.7rem">{{ $n ? $n . ' booking' : '–' }}</div>
                </a>
            @endfor
        </div>
        <a href="{{ route('peminjaman.booking', ['tanggal' => $awalMinggu->copy()->addWeek()->toDateString()] + request()->only('jenis')) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-chevron-right"></i></a>
        <a href="{{ route('peminjaman.booking', request()->only('jenis')) }}" class="btn btn-outline-secondary btn-sm">Hari ini</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center py-3">
                <span class="fw-semibold">Ketersediaan Ruangan · {{ $tanggal->translatedFormat('l, d F Y') }}</span>
                <form class="ms-auto">
                    <input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
                    <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua jenis ruang</option>
                        @foreach (\App\Models\Ruangan::JENIS as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </form>
            </div>
            <div class="card-body">
                <div class="d-flex small text-muted mb-1" style="margin-left:170px">
                    @for ($j = $jamAwal; $j < $jamAkhir; $j++)<div class="flex-fill">{{ sprintf('%02d', $j) }}</div>@endfor
                </div>
                @php $total = ($jamAkhir - $jamAwal) * 60; @endphp
                @forelse ($ruangan as $r)
                    <div class="d-flex align-items-center mb-2">
                        <div style="width:170px" class="pe-2 small lh-sm flex-shrink-0">
                            <a href="{{ route('peminjaman.riwayat-detail', ['ruangan_id' => $r->id]) }}" class="fw-semibold text-decoration-none text-body">{{ $r->nama }}</a>
                            <div class="text-muted" style="font-size:.7rem">{{ $r->jenis_label }}</div>
                        </div>
                        <div class="garis-waktu flex-grow-1" data-ruang="{{ $r->id }}" title="Klik slot kosong untuk booking {{ $r->nama }}">
                            @if ($tanggal->isToday() && now()->hour >= $jamAwal && now()->hour < $jamAkhir)
                                <div class="penanda-kini" style="left:{{ ((now()->hour - $jamAwal) * 60 + now()->minute) / $total * 100 }}%"></div>
                            @endif
                            @foreach ($booking[$r->id] ?? [] as $b)
                                @php
                                    $m = max(0, ($b->mulai->lt($tanggal) ? 0 : ($b->mulai->hour - $jamAwal) * 60 + $b->mulai->minute));
                                    $s = min($total, $b->selesai->gt($tanggal->copy()->endOfDay()) ? $total : ($b->selesai->hour - $jamAwal) * 60 + $b->selesai->minute);
                                @endphp
                                @if ($s > 0 && $m < $total)
                                    <a href="{{ route('peminjaman.show', $b) }}" class="blok {{ $b->status }}" style="left:{{ $m / $total * 100 }}%;width:{{ max(2, ($s - $m) / $total * 100) }}%"
                                       title="{{ $b->mulai->format('H.i') }}–{{ $b->selesai->format('H.i') }} · {{ $b->peminjam }} · {{ $b->keperluan }} ({{ \App\Models\Peminjaman::STATUS[$b->status] }})">
                                        {{ $b->mulai->format('H.i') }} {{ $b->peminjam }}
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="text-muted text-center py-4">Tidak ada ruangan.</div>
                @endforelse
                <div class="d-flex flex-wrap gap-3 small text-muted mt-3">
                    <span><span class="d-inline-block rounded" style="width:12px;height:12px;background:#2563eb"></span> Sedang dipakai</span>
                    <span><span class="d-inline-block rounded" style="width:12px;height:12px;background:#16a34a"></span> Disetujui</span>
                    <span><span class="d-inline-block rounded" style="width:12px;height:12px;background:#94a3b8"></span> Menunggu persetujuan</span>
                    <span><span class="d-inline-block" style="width:2px;height:12px;background:#dc2626"></span> Waktu sekarang</span>
                    <span class="ms-auto">Klik area kosong untuk mengajukan booking pada jam tersebut.</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="fw-semibold mb-2"><i class="bi bi-list-check me-1"></i> Booking Minggu Ini ({{ $mingguIni->count() }})</div>
                @forelse ($mingguIni as $b)
                    <a href="{{ route('peminjaman.show', $b) }}" class="d-flex gap-2 py-2 border-bottom text-decoration-none text-body small">
                        <div class="text-center flex-shrink-0" style="width:42px">
                            <div class="fw-bold">{{ $b->mulai->format('d') }}</div><div class="text-muted" style="font-size:.7rem">{{ $b->mulai->translatedFormat('D') }}</div>
                        </div>
                        <div class="flex-grow-1 lh-sm">
                            <div class="fw-semibold">{{ $b->ruangan?->nama }}</div>
                            <div class="text-muted">{{ $b->mulai->format('H.i') }}–{{ $b->selesai->format('H.i') }} · {{ $b->peminjam }}</div>
                        </div>
                        <span class="badge text-bg-{{ $b->status_warna }} align-self-start">{{ \App\Models\Peminjaman::STATUS_SINGKAT[$b->status] ?? $b->status }}</span>
                    </a>
                @empty
                    <div class="small text-muted">Belum ada booking minggu ini.</div>
                @endforelse
                <a href="{{ route('peminjaman.jadwal', ['minggu' => $awalMinggu->toDateString()]) }}" class="small d-block mt-2">Tampilan mingguan barang & ruang &rarr;</a>
            </div>
        </div>
        @include('peminjaman._sidebar')
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Klik area kosong pada garis waktu -> ajukan booking ruang di jam tersebut
    document.querySelectorAll('.garis-waktu').forEach(el => {
        el.addEventListener('click', e => {
            if (e.target.closest('.blok')) return;
            const r = el.getBoundingClientRect();
            const jam = {{ $jamAwal }} + Math.floor((e.clientX - r.left) / r.width * {{ $jamAkhir - $jamAwal }});
            const url = new URL(@json(route('peminjaman.create')));
            url.search = new URLSearchParams({ tipe: 'ruang', ruangan_id: el.dataset.ruang, tanggal: @json($tanggal->toDateString()), jam });
            location = url;
        });
    });
</script>
@endpush
