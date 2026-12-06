@extends('layouts.app')
@section('title', 'Perbaikan & Service Aset')
@include('pemeliharaan._header')

@section('content')
@include('pemeliharaan._statistik')
@include('pemeliharaan._tabs')

<div class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
        <span class="fw-semibold">Manajemen Perbaikan</span>
        <span class="small text-muted">· tugaskan teknisi dan selesaikan pekerjaan langsung dari papan ini</span>
        <form class="ms-auto">
            <input type="hidden" name="q" value="{{ request('q') }}">
            <select name="teknisi_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua teknisi</option>
                @foreach ($teknisi as $t)<option value="{{ $t->id }}" @selected(request('teknisi_id') == $t->id)>{{ $t->nama }} ({{ $t->tugas_aktif }} aktif)</option>@endforeach
            </select>
        </form>
    </div>
</div>

<div class="row g-3">
    @foreach ([
        ['Baru / Belum Ditugaskan', $baru, 'danger', 'bi-inbox'],
        ['Sedang Dikerjakan', $proses, 'warning', 'bi-wrench-adjustable'],
        ['Selesai (14 hari terakhir)', $selesai, 'success', 'bi-check2-circle'],
    ] as [$judul, $daftar, $w, $ikon])
        <div class="col-lg-4">
            <div class="rounded-3 p-2 h-100 bg-{{ $w }}-subtle bg-opacity-50">
                <div class="d-flex align-items-center mb-2 px-1">
                    <span class="fw-semibold text-{{ $w }}-emphasis"><i class="bi {{ $ikon }}"></i> {{ $judul }}</span>
                    <span class="badge text-bg-{{ $w }} ms-auto">{{ $daftar->count() }}</span>
                </div>
                @forelse ($daftar as $p)
                    @php $wp = \App\Models\Pemeliharaan::WARNA_PRIORITAS[$p->prioritas] ?? 'secondary'; @endphp
                    <div class="card mb-2">
                        <div class="card-body p-2">
                            <div class="d-flex gap-2 align-items-start">
                                <div class="flex-grow-1 min-w-0">
                                    <a href="{{ route('pemeliharaan.show', $p) }}" class="fw-semibold small text-decoration-none text-body d-block">{{ $p->objek }}</a>
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($p->uraian, 70) }}</div>
                                </div>
                                @if ($p->status !== 'selesai')<span class="pill bg-{{ $wp }}-subtle text-{{ $wp }}-emphasis">{{ \App\Models\Pemeliharaan::PRIORITAS[$p->prioritas] }}</span>@endif
                            </div>
                            <div class="d-flex justify-content-between small text-muted mt-1" style="font-size:.72rem">
                                <span class="font-monospace">{{ $p->nomor }}</span>
                                <span>
                                    @if ($p->status === 'selesai') selesai {{ tgl($p->tanggal_selesai, 'd M') }} · {{ $p->lama_pengerjaan }}
                                    @elseif ($p->status === 'proses') dikerjakan {{ $p->mulai_dikerjakan?->diffForHumans() }}
                                    @else dilapor {{ $p->created_at->diffForHumans() }} @endif
                                </span>
                            </div>
                            @if ($p->nama_teknisi)<div class="small mt-1"><i class="bi bi-person-gear text-muted"></i> {{ $p->nama_teknisi }}</div>@endif

                            @if ($p->status !== 'selesai')
                                <div class="d-flex gap-1 mt-2">
                                    <form method="POST" action="{{ route('pemeliharaan.tugaskan', $p) }}" class="d-flex gap-1 flex-grow-1">@csrf
                                        <select name="teknisi_id" class="form-select form-select-sm" required>
                                            <option value="">{{ $p->teknisi_id ? 'Ganti teknisi' : 'Pilih teknisi' }}</option>
                                            @foreach ($teknisi as $t)<option value="{{ $t->id }}" @selected($p->teknisi_id === $t->id)>{{ $t->nama }} ({{ $t->tugas_aktif }})</option>@endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary text-nowrap" title="Tugaskan & mulai kerjakan"><i class="bi bi-person-check"></i></button>
                                    </form>
                                    @if ($p->status === 'proses')
                                        <button class="btn btn-sm btn-success" data-bs-toggle="collapse" data-bs-target="#selesai{{ $p->id }}" title="Selesaikan"><i class="bi bi-check-lg"></i></button>
                                    @endif
                                </div>
                                @if ($p->status === 'proses')
                                    <form method="POST" action="{{ route('pemeliharaan.selesaikan', $p) }}" class="collapse mt-2" id="selesai{{ $p->id }}">@csrf
                                        <textarea name="tindakan" class="form-control form-control-sm mb-1" rows="2" placeholder="Tindakan / hasil perbaikan" required></textarea>
                                        <div class="d-flex gap-1">
                                            <input type="number" name="biaya" min="0" class="form-control form-control-sm" placeholder="Biaya (Rp)">
                                            @if ($p->inventaris_id)
                                                <select name="kondisi_setelah" class="form-select form-select-sm" title="Kondisi aset setelah perbaikan">
                                                    @foreach (\App\Models\Inventaris::KONDISI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                                </select>
                                            @endif
                                            <button class="btn btn-sm btn-success">Selesai</button>
                                        </div>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center small text-muted py-4">Kosong</div>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endsection
