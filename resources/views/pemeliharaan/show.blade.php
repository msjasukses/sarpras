@extends('layouts.app')
@section('title', ($item->tipe === 'perbaikan' ? 'Kerusakan ' : 'Pemeliharaan ') . $item->nomor)
@section('actions')
    <a href="{{ $item->status === 'selesai' ? route('pemeliharaan.riwayat') : ($item->tipe === 'rutin' ? route('pemeliharaan.jadwal') : route('pemeliharaan.index')) }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Kembali</a>
    <a href="{{ route('pemeliharaan.edit', $item) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Ubah</a>
    @include('partials.delete', ['action' => route('pemeliharaan.destroy', $item), 'label' => 'Hapus'])
@endsection

@section('content')
@php $wp = \App\Models\Pemeliharaan::WARNA_PRIORITAS[$item->prioritas] ?? 'secondary'; @endphp
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-3 align-items-start mb-3">
                    @if ($item->inventaris)
                        @include('inventaris._ikon', ['aset' => $item->inventaris, 'ukuran' => 52])
                    @else
                        <span class="d-inline-flex align-items-center justify-content-center text-bg-secondary" style="width:52px;height:52px;border-radius:14px;font-size:1.4rem"><i class="bi bi-{{ $item->jenis === 'gedung' ? 'building' : 'door-open' }}"></i></span>
                    @endif
                    <div class="flex-grow-1">
                        <h5 class="mb-0">{{ $item->objek }}</h5>
                        <div class="small text-muted">{{ $item->jenis_label }} · {{ $item->tipe_label }}{{ $item->inventaris ? ' · ' . $item->inventaris->kode : '' }}</div>
                        <div class="d-flex gap-1 mt-1">
                            @include('pemeliharaan._status', ['status' => $item->status])
                            <span class="pill bg-{{ $wp }}-subtle text-{{ $wp }}-emphasis">Prioritas {{ \App\Models\Pemeliharaan::PRIORITAS[$item->prioritas] ?? '-' }}</span>
                            @if ($item->terlambat)<span class="pill bg-danger-subtle text-danger-emphasis">Terlewat</span>@endif
                        </div>
                    </div>
                    <span class="font-monospace small text-muted">{{ $item->nomor }}</span>
                </div>
                <div class="p-3 bg-body-tertiary rounded-3 mb-3">
                    <div class="small text-muted">{{ $item->tipe === 'perbaikan' ? 'Kerusakan' : 'Kegiatan' }}</div>
                    <div style="white-space:pre-line">{{ $item->uraian }}</div>
                    @if ($item->tindakan)
                        <div class="small text-muted mt-2">Tindakan / hasil</div>
                        <div style="white-space:pre-line">{{ $item->tindakan }}</div>
                    @endif
                </div>
                <div class="row g-2 small">
                    <div class="col-6 col-md-3"><div class="text-muted">{{ $item->tipe === 'perbaikan' ? 'Dilaporkan' : 'Jadwal' }}</div>{{ tgl($item->tanggal, 'd M Y') }}<div class="text-muted">{{ $item->dilaporkan_oleh }}</div></div>
                    <div class="col-6 col-md-3"><div class="text-muted">Mulai Dikerjakan</div>{{ $item->mulai_dikerjakan ? tgl($item->mulai_dikerjakan, 'd M Y H.i') : '-' }}</div>
                    <div class="col-6 col-md-3"><div class="text-muted">Selesai</div>{{ $item->tanggal_selesai ? tgl($item->tanggal_selesai, 'd M Y') : '-' }}<div class="text-muted">{{ $item->lama_pengerjaan }}</div></div>
                    <div class="col-6 col-md-3"><div class="text-muted">Biaya</div><span class="fw-semibold">{{ rupiah($item->biaya) }}</span></div>
                    <div class="col-6 col-md-3"><div class="text-muted">Lokasi</div>{{ $item->ruangan?->nama ?? '-' }}</div>
                    <div class="col-6 col-md-3"><div class="text-muted">Teknisi</div>@if ($item->teknisi)<a href="{{ route('teknisi.show', $item->teknisi) }}">{{ $item->teknisi->nama }}</a>@else{{ $item->pelaksana ?: '-' }}@endif</div>
                    <div class="col-6 col-md-3"><div class="text-muted">Kondisi Aset Setelahnya</div>@if ($item->kondisi_setelah)@include('inventaris._kondisi', ['kondisi' => $item->kondisi_setelah])@else - @endif</div>
                    <div class="col-6 col-md-3"><div class="text-muted">Berulang</div>{{ $item->interval_hari ? 'tiap ' . $item->interval_hari . ' hari' : '-' }}
                        @if ($item->lanjutan)<div><a href="{{ route('pemeliharaan.show', $item->lanjutan) }}">berikutnya {{ tgl($item->lanjutan->tanggal, 'd M Y') }}</a></div>@endif</div>
                </div>
            </div>
        </div>

        @include('dokumentasi._galeri', [
            'dokumen' => $item->dokumentasi, 'judulKartu' => 'Foto Kerusakan & Pengerjaan',
            'tautan' => array_filter(['pemeliharaan_id' => $item->id, 'inventaris_id' => $item->inventaris_id]), 'jenisDefault' => 'kondisi',
        ])

        @if ($sebelumnya->count())
            <div class="card">
                <div class="card-header bg-white fw-semibold">Riwayat Pemeliharaan Aset Ini</div>
                <ul class="list-group list-group-flush">
                    @foreach ($sebelumnya as $s)
                        <a href="{{ route('pemeliharaan.show', $s) }}" class="list-group-item list-group-item-action small d-flex gap-2">
                            <span class="text-nowrap text-muted">{{ tgl($s->tanggal, 'd M Y') }}</span>
                            <span class="flex-grow-1">{{ $s->uraian }}</span>
                            @include('pemeliharaan._status', ['status' => $s->status])
                        </a>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="col-lg-4" id="tindakan">
        @if ($item->status !== 'selesai')
            <div class="card mb-3 border-primary">
                <div class="card-header bg-primary-subtle fw-semibold"><i class="bi bi-person-check"></i> {{ $item->teknisi_id ? 'Ganti Teknisi' : 'Tugaskan Teknisi' }}</div>
                <form method="POST" action="{{ route('pemeliharaan.tugaskan', $item) }}" class="card-body">@csrf
                    <select name="teknisi_id" class="form-select mb-2" required>
                        <option value="">- Pilih teknisi -</option>
                        @foreach ($teknisi as $t)<option value="{{ $t->id }}" @selected($item->teknisi_id === $t->id)>{{ $t->nama }} · {{ $t->tugas_aktif }} tugas aktif</option>@endforeach
                    </select>
                    <input name="catatan" class="form-control form-control-sm mb-2" placeholder="Instruksi untuk teknisi (opsional)">
                    <button class="btn btn-primary w-100">{{ $item->status === 'proses' ? 'Simpan' : 'Tugaskan & Mulai Kerjakan' }}</button>
                    @if ($teknisi->isEmpty())<div class="small text-muted mt-2">Belum ada teknisi. <a href="{{ route('teknisi.create') }}">Tambah teknisi</a></div>@endif
                </form>
            </div>
            <div class="card mb-3 border-success">
                <div class="card-header bg-success-subtle fw-semibold"><i class="bi bi-check2-circle"></i> Selesaikan Pekerjaan</div>
                <form method="POST" action="{{ route('pemeliharaan.selesaikan', $item) }}" class="card-body">@csrf
                    <textarea name="tindakan" class="form-control mb-2" rows="3" placeholder="Tindakan / hasil {{ $item->tipe === 'rutin' ? 'servis' : 'perbaikan' }}" required>{{ $item->tindakan }}</textarea>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="number" name="biaya" min="0" value="{{ $item->biaya + 0 ?: '' }}" class="form-control form-control-sm" placeholder="Biaya (Rp)"></div>
                        <div class="col-6"><input type="date" name="tanggal_selesai" value="{{ today()->toDateString() }}" class="form-control form-control-sm"></div>
                    </div>
                    @if ($item->inventaris_id)
                        <label class="form-label small mb-1">Kondisi aset setelah {{ $item->tipe === 'rutin' ? 'servis' : 'perbaikan' }}</label>
                        <select name="kondisi_setelah" class="form-select form-select-sm mb-2">
                            @foreach (\App\Models\Inventaris::KONDISI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                        </select>
                        <div class="form-text mb-2">Kondisi di Katalog Aset akan diperbarui & tercatat di riwayat aset.</div>
                    @endif
                    <button class="btn btn-success w-100">Tandai Selesai</button>
                    @if ($item->tipe === 'rutin' && $item->interval_hari)<div class="small text-muted mt-2">Jadwal berikutnya otomatis dibuat {{ $item->interval_hari }} hari setelah selesai.</div>@endif
                </form>
            </div>
        @endif
        <div class="card">
            <div class="card-body small">
                <div class="text-muted">Dicatat oleh</div>
                <div>{{ $item->user?->name ?? '-' }} · {{ tgl($item->created_at, 'd M Y H.i') }}</div>
                @if ($item->inventaris)
                    <a href="{{ route('inventaris.show', $item->inventaris) }}" class="btn btn-sm btn-outline-secondary w-100 mt-2">Lihat aset di katalog</a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
