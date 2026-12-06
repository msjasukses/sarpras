@extends('layouts.app')
@section('title', 'Jadwal Penggunaan Barang & Ruang')
@section('actions')
    <a href="{{ route('peminjaman.jadwal', ['minggu' => $awal->copy()->subWeek()->toDateString()] + request()->except('minggu')) }}" class="btn btn-outline-secondary"><i class="bi bi-chevron-left"></i></a>
    <a href="{{ route('peminjaman.jadwal', request()->except('minggu')) }}" class="btn btn-outline-secondary">Minggu Ini</a>
    <a href="{{ route('peminjaman.jadwal', ['minggu' => $awal->copy()->addWeek()->toDateString()] + request()->except('minggu')) }}" class="btn btn-outline-secondary"><i class="bi bi-chevron-right"></i></a>
@endsection

@section('content')
<form class="card card-body mb-3">
    <input type="hidden" name="minggu" value="{{ $awal->toDateString() }}">
    <div class="row g-2 align-items-center">
        <div class="col-md-4 fw-semibold">{{ tgl($awal, 'd M Y') }} – {{ tgl($akhir, 'd M Y') }}</div>
        <div class="col-md-3">
            <select name="tipe" class="form-select" onchange="this.form.submit()">
                <option value="">Barang & ruang</option>
                @foreach (\App\Models\Peminjaman::TIPE as $k => $v)<option value="{{ $k }}" @selected(request('tipe') === $k)>{{ $v }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="ruangan_id" class="form-select" onchange="this.form.submit()">
                <option value="">Semua ruang</option>
                @foreach ($ruangan as $r)<option value="{{ $r->id }}" @selected(request('ruangan_id') == $r->id)>{{ $r->nama }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2 small">
            <span class="badge text-bg-warning">diajukan</span> <span class="badge text-bg-info">disetujui</span> <span class="badge text-bg-primary">dipakai</span>
        </div>
    </div>
</form>

<div class="row g-2">
    @foreach ($hari as $h)
        <div class="col-md-6 col-xl">
            <div class="card h-100 {{ $h['tanggal']->isToday() ? 'border border-primary' : '' }}">
                <div class="card-header bg-white small fw-semibold {{ $h['tanggal']->isWeekend() ? 'text-danger' : '' }}">
                    {{ $h['tanggal']->translatedFormat('l') }}<br><span class="text-muted fw-normal">{{ tgl($h['tanggal'], 'd M') }}</span>
                </div>
                <div class="card-body p-2">
                    @forelse ($h['items'] as $p)
                        <a href="{{ route('peminjaman.show', $p) }}" class="d-block text-decoration-none border-start border-4 border-{{ $p->status_warna }} bg-light rounded p-2 mb-2 small text-dark">
                            <div class="fw-semibold">{{ $p->mulai->isSameDay($h['tanggal']) ? $p->mulai->format('H:i') : '..' }}–{{ $p->selesai->isSameDay($h['tanggal']) ? $p->selesai->format('H:i') : '..' }}</div>
                            <div>{{ \Illuminate\Support\Str::limit($p->objek, 40) }}</div>
                            <div class="text-muted">{{ $p->peminjam }}</div>
                        </a>
                    @empty
                        <div class="text-muted small text-center py-2">Kosong</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
