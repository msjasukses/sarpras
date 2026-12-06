@extends('layouts.app')
@section('title', 'Perbaikan & Service Aset')
@include('pemeliharaan._header')

@push('styles')
<style>
    .kalender { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
    .kalender .kepala { font-size: .72rem; text-transform: uppercase; color: #64748b; text-align: center; font-weight: 600; padding: .25rem 0; }
    .kalender .sel { min-height: 92px; background: #f8fafc; border-radius: 8px; padding: 4px; font-size: .72rem; overflow: hidden; }
    .kalender .sel.luar { opacity: .35; }
    .kalender .sel.hari-ini { outline: 2px solid #2563eb; background: #eff6ff; }
    .kalender .tgl { font-weight: 600; font-size: .78rem; }
    .kalender .acara { display: block; border-radius: 4px; padding: 1px 4px; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-decoration: none; }
</style>
@endpush

@section('content')
@include('pemeliharaan._statistik')
<div class="row g-3">
    <div class="col-xl-8 col-xxl-9">
        @include('pemeliharaan._tabs')

        @if ($terlambat->count())
            <div class="card mb-3 border-danger">
                <div class="card-header bg-danger-subtle fw-semibold"><i class="bi bi-exclamation-triangle"></i> Jadwal Terlewat ({{ $terlambat->count() }})</div>
                <ul class="list-group list-group-flush">
                    @foreach ($terlambat as $p)
                        <li class="list-group-item d-flex flex-wrap gap-2 align-items-center small">
                            <span class="text-danger fw-semibold text-nowrap">{{ tgl($p->tanggal, 'd M Y') }}</span>
                            <a href="{{ route('pemeliharaan.show', $p) }}" class="fw-semibold">{{ $p->uraian }}</a>
                            <span class="text-muted">{{ $p->objek }}{{ $p->nama_teknisi ? ' · ' . $p->nama_teknisi : '' }}</span>
                            <a href="{{ route('pemeliharaan.show', $p) }}#tindakan" class="btn btn-sm btn-outline-danger ms-auto py-0">Tangani</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center py-3">
                <a href="{{ route('pemeliharaan.jadwal', ['bulan' => $bulan->copy()->subMonth()->format('Y-m')] + request()->only('jenis')) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-left"></i></a>
                <span class="fw-semibold">{{ $bulan->translatedFormat('F Y') }}</span>
                <a href="{{ route('pemeliharaan.jadwal', ['bulan' => $bulan->copy()->addMonth()->format('Y-m')] + request()->only('jenis')) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-right"></i></a>
                <a href="{{ route('pemeliharaan.jadwal', request()->only('jenis')) }}" class="btn btn-sm btn-outline-secondary">Bulan ini</a>
                <form class="ms-auto d-flex gap-1">
                    <input type="hidden" name="bulan" value="{{ $bulan->format('Y-m') }}">
                    <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua jenis</option>
                        @foreach (\App\Models\Pemeliharaan::JENIS as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </form>
                <a href="{{ route('pemeliharaan.create', ['tipe' => 'rutin']) }}" class="btn btn-sm btn-primary"><i class="bi bi-calendar-plus"></i> Jadwal Baru</a>
            </div>
            <div class="card-body">
                <div class="kalender">
                    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h)<div class="kepala">{{ $h }}</div>@endforeach
                    @php $mulai = $bulan->copy()->startOfMonth()->startOfWeek(); $akhir = $bulan->copy()->endOfMonth()->endOfWeek(); @endphp
                    @for ($d = $mulai->copy(); $d->lte($akhir); $d->addDay())
                        @php $acara = $kalender[$d->toDateString()] ?? collect(); @endphp
                        <div class="sel {{ $d->month !== $bulan->month ? 'luar' : '' }} {{ $d->isToday() ? 'hari-ini' : '' }}">
                            <div class="tgl {{ $d->isWeekend() ? 'text-danger' : '' }}">{{ $d->day }}</div>
                            @foreach ($acara->take(3) as $p)
                                @php $w = $p->status === 'selesai' ? 'success' : ($p->terlambat ? 'danger' : ($p->status === 'proses' ? 'warning' : 'primary')); @endphp
                                <a href="{{ route('pemeliharaan.show', $p) }}" class="acara bg-{{ $w }}-subtle text-{{ $w }}-emphasis" title="{{ $p->uraian }} · {{ $p->objek }}">{{ $p->objek }}</a>
                            @endforeach
                            @if ($acara->count() > 3)<div class="text-muted">+{{ $acara->count() - 3 }} lagi</div>@endif
                        </div>
                    @endfor
                </div>
                <div class="d-flex flex-wrap gap-3 small text-muted mt-2">
                    <span><i class="bi bi-square-fill text-primary-emphasis"></i> Terjadwal</span>
                    <span><i class="bi bi-square-fill text-warning"></i> Dikerjakan</span>
                    <span><i class="bi bi-square-fill text-success"></i> Selesai</span>
                    <span><i class="bi bi-square-fill text-danger"></i> Terlewat</span>
                    <span class="ms-auto">{{ $berkala }} jadwal berulang otomatis aktif</span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold">Jadwal Mendatang</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-pml">
                    <thead><tr><th class="ps-3">Tanggal</th><th>Kegiatan</th><th>Objek</th><th>Berulang</th><th>Teknisi</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($mendatang as $p)
                        <tr>
                            <td class="ps-3 text-nowrap">{{ tgl($p->tanggal, 'd M Y') }}<div class="small text-muted">{{ $p->tanggal->diffForHumans() }}</div></td>
                            <td><a href="{{ route('pemeliharaan.show', $p) }}" class="fw-semibold text-decoration-none text-body">{{ $p->uraian }}</a></td>
                            <td class="small">{{ $p->objek }}<div class="text-muted">{{ $p->jenis_label }}</div></td>
                            <td class="small">{{ $p->interval_hari ? 'tiap ' . $p->interval_hari . ' hari' : '-' }}</td>
                            <td class="small">{{ $p->nama_teknisi ?: '-' }}</td>
                            <td>@include('pemeliharaan._status', ['status' => $p->status])</td>
                            <td class="text-end pe-3"><a href="{{ route('pemeliharaan.show', $p) }}#tindakan" class="btn btn-sm btn-outline-secondary">Kerjakan</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada jadwal mendatang.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-xxl-3">@include('pemeliharaan._sidebar')</div>
</div>
@endsection
