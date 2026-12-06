{{-- Jadwal booking ruangan hari ini (data dari view composer) --}}
@php $palet = ['success', 'warning', 'info', 'danger']; $n = 0; @endphp
<div class="card">
    <div class="card-body">
        <div class="fw-semibold"><i class="bi bi-calendar-event me-1"></i> Jadwal Booking Hari Ini</div>
        <div class="small text-muted text-uppercase fw-semibold mb-3 mt-1" style="font-size:.72rem">{{ now()->translatedFormat('l, d F Y') }}</div>
        @forelse ($bookingHariIni as $b)
            @php
                if ($b->status === 'diajukan') { [$w, $ket] = ['secondary', 'Menunggu']; }
                elseif (now()->between($b->mulai, $b->selesai)) { [$w, $ket] = ['primary', 'Berlangsung']; }
                elseif ($b->selesai->isPast()) { [$w, $ket] = ['secondary', 'Selesai']; }
                else { $w = $palet[$n++ % count($palet)]; $ket = 'Terjadwal'; }
            @endphp
            <a href="{{ route('peminjaman.show', $b) }}" class="kartu-booking bg-{{ $w }}-subtle border-{{ $w }}">
                <div class="d-flex justify-content-between">
                    <span class="fw-semibold small text-{{ $w }}-emphasis">{{ $b->mulai->isToday() ? $b->mulai->format('H.i') : '..' }} – {{ $b->selesai->isToday() ? $b->selesai->format('H.i') : '..' }}</span>
                    <span class="small text-{{ $w }}-emphasis" style="font-size:.72rem">{{ $ket }}</span>
                </div>
                <div class="fw-semibold small">{{ $b->ruangan?->nama }}</div>
                <div class="text-muted" style="font-size:.75rem">{{ $b->peminjam }} · {{ \Illuminate\Support\Str::limit($b->keperluan, 30) }}</div>
            </a>
        @empty
            <div class="small text-muted mb-3">Tidak ada booking ruangan hari ini.</div>
        @endforelse
        <a href="{{ route('peminjaman.booking') }}" class="btn btn-primary w-100 mt-1">Lihat Semua Jadwal</a>
    </div>
</div>
