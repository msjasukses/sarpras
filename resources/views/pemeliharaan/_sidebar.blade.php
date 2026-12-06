{{-- Panel samping: teknisi bertugas & pemeliharaan rutin berikutnya (dari view composer) --}}
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-semibold"><i class="bi bi-person-gear me-1"></i> Teknisi Bertugas</span>
            <a href="{{ route('teknisi.index') }}" class="small">Semua</a>
        </div>
        @forelse ($teknisiBertugas as $t)
            <a href="{{ route('teknisi.show', $t) }}" class="d-flex gap-2 align-items-center bg-body-tertiary rounded-3 p-2 mb-2 text-decoration-none text-body">
                <span class="avatar" style="background:{{ $t->warna }}">{{ $t->inisial }}</span>
                <div class="lh-sm flex-grow-1 min-w-0">
                    <div class="fw-semibold small">{{ $t->nama }}</div>
                    <div class="text-muted text-truncate" style="font-size:.75rem">{{ $t->keahlian ?: \App\Models\Teknisi::JENIS[$t->jenis] }}</div>
                </div>
                @if ($t->tugas_aktif)<span class="badge rounded-pill text-bg-{{ $t->tugas_proses ? 'warning' : 'light' }}" title="Tugas aktif">{{ $t->tugas_aktif }}</span>@endif
            </a>
        @empty
            <div class="small text-muted">Belum ada teknisi. <a href="{{ route('teknisi.create') }}">Tambah</a></div>
        @endforelse
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-semibold"><i class="bi bi-calendar-check me-1"></i> Pemeliharaan Rutin</span>
            <a href="{{ route('pemeliharaan.jadwal') }}" class="small">Jadwal</a>
        </div>
        @php $palet = ['primary', 'warning', 'success']; @endphp
        @forelse ($rutinBerikut as $r)
            @php $w = $r->terlambat ? 'danger' : $palet[$loop->index % 3]; @endphp
            <a href="{{ route('pemeliharaan.show', $r) }}" class="kartu-rutin bg-{{ $w }}-subtle border-{{ $w }}">
                <div class="fw-semibold small text-{{ $w }}-emphasis">{{ tgl($r->tanggal, 'd M Y') }}{{ $r->terlambat ? ' · terlewat' : '' }}</div>
                <div class="fw-semibold small">{{ \Illuminate\Support\Str::limit($r->uraian, 40) }}</div>
                <div class="text-muted" style="font-size:.75rem">{{ $r->objek }}{{ $r->nama_teknisi ? ' · ' . $r->nama_teknisi : '' }}</div>
            </a>
        @empty
            <div class="small text-muted">Belum ada jadwal rutin.</div>
        @endforelse
    </div>
</div>
