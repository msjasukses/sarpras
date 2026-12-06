@extends('layouts.app')
@section('title', 'Peminjaman & Penggunaan Aset')
@include('peminjaman._header')

@section('content')
@include('peminjaman._statistik')
<div class="row g-3">
    <div class="col-xl-8 col-xxl-9">
        @include('peminjaman._tabs')
        <div class="d-flex align-items-center mb-2 flex-wrap gap-2">
            <span class="fw-semibold">Persetujuan Peminjaman</span>
            <span class="small text-muted">· {{ $items->count() }} pengajuan, diurutkan dari jadwal terdekat</span>
            <div class="btn-group btn-group-sm ms-auto">
                @foreach (['' => 'Semua', 'barang' => 'Barang', 'ruang' => 'Ruang'] as $k => $v)
                    <a href="{{ route('peminjaman.persetujuan', array_filter(['tipe' => $k, 'q' => request('q')])) }}" class="btn btn-outline-secondary {{ request('tipe', '') === $k ? 'active' : '' }}">{{ $v }}</a>
                @endforeach
            </div>
        </div>
        @unless (auth()->user()->bisaMenyetujui())
            <div class="alert alert-info small py-2">Hanya <b>admin</b> atau <b>Kepala Sekolah</b> yang dapat menyetujui atau menolak peminjaman.</div>
        @endunless

        @forelse ($items as $p)
            <div class="card mb-3 border-start border-4 border-{{ $p->kendala ? 'danger' : 'warning' }}">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-3 align-items-start">
                        @include('peminjaman._peminjam', ['p' => $p])
                        <div class="ms-auto text-end small">
                            <a href="{{ route('peminjaman.show', $p) }}" class="font-monospace">{{ $p->nomor }}</a>
                            <div class="text-muted">diajukan {{ $p->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                    <div class="row g-2 mt-2 small">
                        <div class="col-md-5">
                            <div class="text-muted">{{ $p->tipe === 'ruang' ? 'Ruangan' : 'Barang' }}</div>
                            @if ($p->tipe === 'ruang')
                                <div class="fw-semibold"><i class="bi bi-door-open"></i> {{ $p->ruangan?->nama }}</div>
                            @else
                                @foreach ($p->detail as $d)<div class="fw-semibold">{{ $d->inventaris?->nama }} <span class="fw-normal text-muted">· {{ $d->jumlah }} {{ $d->inventaris?->satuan }}</span></div>@endforeach
                            @endif
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted">Jadwal</div>
                            <div>{{ tgl($p->mulai, 'd M Y H.i') }}</div>
                            <div>s.d. {{ tgl($p->selesai, 'd M Y H.i') }} <span class="text-muted">({{ $p->durasi }})</span></div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted">Keperluan</div>
                            <div>{{ $p->keperluan }}</div>
                        </div>
                    </div>
                    <div class="small mt-2 {{ $p->kendala ? 'text-danger' : 'text-success' }}">
                        <i class="bi bi-{{ $p->kendala ? 'exclamation-triangle' : 'check-circle' }}"></i>
                        {{ $p->kendala ?: 'Tersedia — tidak bentrok dengan peminjaman lain yang sudah disetujui.' }}
                    </div>
                    @if (auth()->user()->bisaMenyetujui())
                        <form method="POST" id="setuju{{ $p->id }}" action="{{ route('peminjaman.setujui', $p) }}">@csrf</form>
                        <form method="POST" id="tolak{{ $p->id }}" action="{{ route('peminjaman.tolak', $p) }}">@csrf</form>
                        <div class="input-group input-group-sm mt-2">
                            <input name="catatan" form="setuju{{ $p->id }}" class="form-control" placeholder="Catatan (wajib bila ditolak)" oninput="document.getElementById('cTolak{{ $p->id }}').value = this.value">
                            <input type="hidden" name="catatan" form="tolak{{ $p->id }}" id="cTolak{{ $p->id }}">
                            <button form="setuju{{ $p->id }}" class="btn btn-success" @disabled($p->kendala)><i class="bi bi-check-lg"></i> Setujui</button>
                            <button form="tolak{{ $p->id }}" class="btn btn-outline-danger"><i class="bi bi-x-lg"></i> Tolak</button>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="card card-body text-center text-muted py-5 mb-3"><i class="bi bi-check2-all fs-1 d-block mb-2"></i>Tidak ada peminjaman yang menunggu persetujuan.</div>
        @endforelse

        <div class="card">
            <div class="card-header bg-white fw-semibold">Keputusan Terakhir</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 tbl-pjm">
                    <thead><tr><th class="ps-3">Peminjam</th><th>Barang / Ruang</th><th>Keputusan</th><th>Oleh</th><th>Catatan</th></tr></thead>
                    <tbody>
                    @forelse ($riwayat as $p)
                        <tr>
                            <td class="ps-3"><a href="{{ route('peminjaman.show', $p) }}" class="text-decoration-none text-body">@include('peminjaman._peminjam', ['p' => $p])</a></td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($p->objek, 40) }}</td>
                            <td><span class="pill bg-{{ $p->status === 'ditolak' ? 'danger' : 'success' }}-subtle text-{{ $p->status === 'ditolak' ? 'danger' : 'success' }}-emphasis">{{ $p->status === 'ditolak' ? 'Ditolak' : 'Disetujui' }}</span></td>
                            <td class="small">{{ $p->penyetuju?->name }}<div class="text-muted">{{ $p->disetujui_pada?->diffForHumans() }}</div></td>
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
    <div class="col-xl-4 col-xxl-3">@include('peminjaman._sidebar')</div>
</div>
@endsection
