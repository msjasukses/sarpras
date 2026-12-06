@extends('layouts.app')
@section('title', 'Peminjaman & Penggunaan Aset')
@include('peminjaman._header')

@section('content')
@include('peminjaman._statistik')
<div class="row g-3">
    <div class="col-xl-8 col-xxl-9">
        @include('peminjaman._tabs')
        <div class="card">
            <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center py-3">
                <span class="fw-semibold">Peminjaman Aktif</span>
                <div class="btn-group btn-group-sm ms-2">
                    @foreach (['' => 'Semua', 'terlambat' => 'Terlambat', 'dipinjam' => 'Dipinjam', 'disetujui' => 'Terjadwal'] as $k => $v)
                        <a href="{{ route('peminjaman.index', array_filter(['status' => $k] + request()->only('q', 'tipe'))) }}" class="btn btn-outline-secondary {{ request('status', '') === $k ? 'active' : '' }}">{{ $v }}</a>
                    @endforeach
                </div>
                <span class="small text-muted ms-auto" id="infoSegarkan"><i class="bi bi-arrow-repeat"></i> diperbarui otomatis tiap menit</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-pjm">
                    <thead><tr><th class="ps-3">Peminjam</th><th>Aset Dipinjam</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Keperluan</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($items as $p)
                        @php
                            [$w, $label] = $p->terlambat ? ['danger', 'Terlambat'] : ($p->status === 'dipinjam' ? ['primary', 'Aktif'] : ['info', 'Terjadwal']);
                        @endphp
                        <tr>
                            <td class="ps-3" style="min-width:170px"><a href="{{ route('peminjaman.show', $p) }}" class="text-decoration-none text-body">@include('peminjaman._peminjam', ['p' => $p])</a></td>
                            <td style="min-width:130px">
                                @if ($p->tipe === 'ruang')
                                    <i class="bi bi-door-open text-muted"></i> {{ $p->ruangan?->nama }}
                                @else
                                    @foreach ($p->detail->take(2) as $d)<div>{{ $d->inventaris?->nama }} <span class="text-muted">· {{ $d->jumlah }} {{ $d->inventaris?->satuan }}</span></div>@endforeach
                                    @if ($p->detail->count() > 2)<div class="small text-muted">+{{ $p->detail->count() - 2 }} barang lain</div>@endif
                                @endif
                            </td>
                            <td class="text-nowrap">{{ tgl($p->mulai, 'd M Y') }}<div class="small text-muted">{{ $p->mulai->format('H.i') }}</div></td>
                            <td class="text-nowrap {{ $p->terlambat ? 'text-danger fw-semibold' : '' }}">
                                {{ tgl($p->selesai, 'd M Y') }}
                                <div class="small {{ $p->terlambat ? '' : 'text-muted' }}">{{ $p->terlambat ? 'Terlambat ' . $p->keterlambatan . '!' : $p->selesai->format('H.i') }}</div>
                            </td>
                            <td class="small" style="min-width:110px">{{ \Illuminate\Support\Str::limit($p->keperluan, 45) }}</td>
                            <td><span class="pill bg-{{ $w }}-subtle text-{{ $w }}-emphasis"><i class="bi bi-circle-fill" style="font-size:.4rem"></i>{{ $label }}</span></td>
                            <td class="text-end pe-3">
                                @if ($p->status === 'dipinjam')
                                    <a href="{{ route('peminjaman.kembali', $p) }}" class="btn btn-sm btn-outline-secondary text-nowrap lh-sm">Proses<br>Kembali</a>
                                @else
                                    <form method="POST" action="{{ route('peminjaman.serahkan', $p) }}" data-confirm="Catat serah terima {{ $p->nomor }} sekarang?">@csrf
                                        <button class="btn btn-sm btn-outline-primary text-nowrap lh-sm">Serah<br>Terima</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-inbox fs-1 d-block mb-2"></i>Tidak ada peminjaman aktif.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <span class="small text-muted">@if ($items->total()){{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} peminjaman aktif @endif</span>
                {{ $items->onEachSide(1)->links() }}
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-xxl-3">@include('peminjaman._sidebar')</div>
</div>
@endsection

@push('scripts')
<script>
    // Segarkan data tiap 60 detik selama halaman terlihat dan pengguna tidak sedang mengetik
    setInterval(() => {
        const aktif = document.activeElement;
        if (!document.hidden && !(aktif && ['INPUT', 'TEXTAREA', 'SELECT'].includes(aktif.tagName))) location.reload();
    }, 60000);
</script>
@endpush
