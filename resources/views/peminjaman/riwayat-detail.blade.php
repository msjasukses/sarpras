@extends('layouts.app')
@section('title', 'Detail Riwayat Peminjaman')
@include('peminjaman._header')

@section('content')
@include('peminjaman._tabs')
<form class="card mb-3">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small">Aset / barang</label>
            <select name="inventaris_id" class="form-select">
                <option value="">-</option>
                @foreach ($inventaris as $i)<option value="{{ $i->id }}" @selected(request('inventaris_id') == $i->id)>{{ $i->kode }} - {{ $i->nama }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small">atau Ruangan</label>
            <select name="ruangan_id" class="form-select">
                <option value="">-</option>
                @foreach ($ruanganList as $r)<option value="{{ $r->id }}" @selected(request('ruangan_id') == $r->id)>{{ $r->nama }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small">atau Peminjam</label>
            <input name="peminjam" value="{{ request('peminjam') }}" class="form-control" list="daftarPeminjam" placeholder="Ketik nama">
            <datalist id="daftarPeminjam">@foreach ($peminjamList as $n)<option value="{{ $n }}">@endforeach</datalist>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary flex-fill">Tampilkan</button>
            <a href="{{ route('peminjaman.riwayat-detail') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
        </div>
    </div>
</form>

@if ($data === null)
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold">Aset Paling Sering Dipinjam</div>
                <ul class="list-group list-group-flush">
                    @forelse ($topAset as $t)
                        @if ($t->inventaris)
                            <a href="{{ route('peminjaman.riwayat-detail', ['inventaris_id' => $t->inventaris_id]) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                                @include('inventaris._ikon', ['aset' => $t->inventaris, 'ukuran' => 32])
                                <span class="flex-grow-1">{{ $t->inventaris->nama }} <span class="small text-muted font-monospace">{{ $t->inventaris->kode }}</span></span>
                                <span class="badge text-bg-light">{{ $t->kali }}×</span>
                            </a>
                        @endif
                    @empty
                        <li class="list-group-item text-muted small">Belum ada data.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold">Peminjam Paling Aktif</div>
                <ul class="list-group list-group-flush">
                    @forelse ($topPeminjam as $t)
                        <a href="{{ route('peminjaman.riwayat-detail', ['peminjam' => $t->peminjam]) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                            @include('peminjaman._peminjam', ['p' => $t])
                            <span class="badge text-bg-light ms-auto">{{ $t->kali }}×</span>
                        </a>
                    @empty
                        <li class="list-group-item text-muted small">Belum ada data.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@else
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap gap-3 align-items-center">
            @if ($aset)
                @include('inventaris._ikon', ['aset' => $aset, 'ukuran' => 52])
                <div><div class="fw-bold fs-5">{{ $aset->nama }}</div><div class="small text-muted"><span class="font-monospace">{{ $aset->kode }}</span> · {{ $aset->kategori?->nama }} · {{ $aset->ruangan?->nama ?? 'tanpa ruang' }} · {{ $aset->jumlah }} {{ $aset->satuan }}</div></div>
                <a href="{{ route('inventaris.show', $aset) }}" class="btn btn-sm btn-outline-secondary ms-auto">Lihat aset</a>
            @elseif ($ruang)
                <span class="avatar" style="width:52px;height:52px;border-radius:12px;background:#7c3aed"><i class="bi bi-door-open fs-4"></i></span>
                <div><div class="fw-bold fs-5">{{ $ruang->nama }}</div><div class="small text-muted">{{ $ruang->kode }} · {{ $ruang->jenis_label }} · PJ: {{ $ruang->penanggung_jawab ?: '-' }}</div></div>
                <a href="{{ route('peminjaman.booking') }}" class="btn btn-sm btn-outline-secondary ms-auto">Jadwal booking</a>
            @else
                @php $contoh = $data->first(); @endphp
                <span class="avatar" style="width:52px;height:52px;background:{{ $contoh?->warna_avatar ?? '#64748b' }};font-size:1.1rem">{{ $contoh?->inisial ?? '?' }}</span>
                <div><div class="fw-bold fs-5">{{ $orang }}</div><div class="small text-muted">{{ $contoh?->kategori_label }}{{ $contoh?->unit ? ' · ' . $contoh->unit : '' }}{{ $contoh?->kontak ? ' · ' . $contoh->kontak : '' }}</div></div>
            @endif
        </div>
    </div>

    <div class="row g-2 mb-3 text-center">
        @foreach ([
            ['Total Peminjaman', $statistik['total'], 'dark'], ['Sedang Aktif', $statistik['aktif'], 'primary'],
            ['Selesai', $statistik['selesai'], 'success'], ['Total Jam Pakai', str_replace('.', ',', $statistik['jam']), 'info'],
            ['Tepat Waktu', $statistik['tepat_persen'] !== null ? $statistik['tepat_persen'] . '%' : '-', 'success'],
            ['Terlambat', $statistik['terlambat'], 'danger'], ['Kembali Rusak', $statistik['rusak'], 'warning'], ['Ditolak / Batal', $statistik['ditolak'], 'secondary'],
        ] as [$l, $v, $w])
            <div class="col-6 col-md-3 col-xl"><div class="card card-body py-2 h-100"><div class="fs-5 fw-bold text-{{ $w }}">{{ $v }}</div><div class="small text-muted">{{ $l }}</div></div></div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header bg-white fw-semibold">Linimasa Peminjaman ({{ $data->count() }})</div>
        <div class="card-body">
            @forelse ($data as $p)
                <div class="d-flex gap-3 {{ $loop->last ? '' : 'pb-3' }} position-relative">
                    @unless ($loop->last)<div class="position-absolute border-start" style="left:15px;top:32px;bottom:0"></div>@endunless
                    <span class="flex-shrink-0 rounded-circle d-inline-flex align-items-center justify-content-center bg-{{ $p->status_warna }}-subtle text-{{ $p->status_warna }}-emphasis" style="width:32px;height:32px">
                        <i class="bi bi-{{ $p->tipe === 'ruang' ? 'door-open' : 'box-seam' }}"></i>
                    </span>
                    <div class="flex-grow-1 small">
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <a href="{{ route('peminjaman.show', $p) }}" class="fw-semibold">{{ $p->nomor }}</a>
                            <span class="badge text-bg-{{ $p->status_warna }}">{{ $p->status_label }}</span>
                            @if ($p->keterlambatan)<span class="text-danger">terlambat {{ $p->keterlambatan }}</span>@endif
                        </div>
                        <div>{{ $orang ? $p->objek : $p->peminjam . ' (' . $p->kategori_label . ($p->unit ? ', ' . $p->unit : '') . ')' }} — {{ $p->keperluan }}</div>
                        <div class="text-muted">{{ tgl($p->mulai, 'd M Y H.i') }} s.d. {{ tgl($p->selesai, 'd M Y H.i') }}{{ $p->dikembalikan_pada ? ' · kembali ' . tgl($p->dikembalikan_pada, 'd M Y H.i') : '' }}</div>
                        @foreach ($p->detail->filter(fn ($d) => $d->kondisi_kembali && $d->kondisi_kembali !== 'baik') as $d)
                            <div class="text-danger"><i class="bi bi-exclamation-circle"></i> {{ $d->inventaris?->nama }} kembali {{ \App\Models\Inventaris::KONDISI[$d->kondisi_kembali] }}{{ $d->keterangan ? ': ' . $d->keterangan : '' }}</div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4">Belum pernah ada peminjaman.</div>
            @endforelse
        </div>
    </div>
@endif
@endsection
