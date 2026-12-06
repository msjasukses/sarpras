@extends('layouts.app')
@section('title', $item->nama)
@section('actions')
    <a href="{{ route('teknisi.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Teknisi</a>
    <a href="{{ route('teknisi.edit', $item) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Ubah</a>
    @include('partials.delete', ['action' => route('teknisi.destroy', $item), 'label' => ($item->tugas_aktif + $item->tugas_selesai) ? 'Nonaktifkan' : 'Hapus',
        'confirm' => ($item->tugas_aktif + $item->tugas_selesai) ? 'Teknisi punya riwayat pekerjaan dan akan dinonaktifkan. Lanjutkan?' : 'Hapus teknisi ini?'])
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex gap-3 align-items-center mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold" style="width:56px;height:56px;background:{{ $item->warna }}">{{ $item->inisial }}</span>
                    <div>
                        <div class="fw-bold fs-5">{{ $item->nama }}</div>
                        <div class="small text-muted">{{ $item->keahlian ?: '-' }}</div>
                    </div>
                </div>
                <table class="table table-sm mb-0 small">
                    <tr><th>Jenis</th><td>{{ \App\Models\Teknisi::JENIS[$item->jenis] }}{{ $item->perusahaan ? ' · ' . $item->perusahaan : '' }}</td></tr>
                    <tr><th>Telepon</th><td>{{ $item->telepon ?: '-' }}</td></tr>
                    <tr><th>Email</th><td>{{ $item->email ?: '-' }}</td></tr>
                    <tr><th>Status</th><td>{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</td></tr>
                    <tr><th>Catatan</th><td>{{ $item->catatan ?: '-' }}</td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="row g-2 text-center mb-3">
            @foreach ([['Tugas Aktif', $item->tugas_aktif, 'warning'], ['Selesai', $item->tugas_selesai, 'success'],
                ['Rata-rata Lama', $rataHari !== null ? str_replace('.', ',', $rataHari) . ' hari' : '-', 'primary'], ['Total Biaya', rupiah($totalBiaya), 'dark']] as [$l, $v, $w])
                <div class="col-6 col-md-3"><div class="card card-body py-2 h-100"><div class="fw-bold text-{{ $w }} {{ $l === 'Total Biaya' ? 'small' : 'fs-5' }}">{{ $v }}</div><div class="small text-muted">{{ $l }}</div></div></div>
            @endforeach
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">Tugas Aktif</div>
            <ul class="list-group list-group-flush">
                @forelse ($aktif as $p)
                    <a href="{{ route('pemeliharaan.show', $p) }}" class="list-group-item list-group-item-action d-flex gap-2 align-items-center small">
                        <span class="font-monospace text-muted">{{ $p->nomor }}</span>
                        <span class="fw-semibold">{{ $p->objek }}</span>
                        <span class="text-muted text-truncate">{{ $p->uraian }}</span>
                        <span class="ms-auto">@include('pemeliharaan._status', ['status' => $p->status])</span>
                    </a>
                @empty
                    <li class="list-group-item small text-muted">Tidak ada tugas aktif.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Riwayat Pekerjaan Selesai</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 small">
            <thead><tr><th>Nomor</th><th>Objek</th><th>Kegiatan</th><th>Tindakan</th><th>Selesai</th><th class="text-end">Biaya</th></tr></thead>
            <tbody>
            @forelse ($selesai as $p)
                <tr>
                    <td><a href="{{ route('pemeliharaan.show', $p) }}">{{ $p->nomor }}</a></td>
                    <td>{{ $p->objek }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($p->uraian, 50) }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($p->tindakan, 50) }}</td>
                    <td class="text-nowrap">{{ tgl($p->tanggal_selesai, 'd M Y') }} <span class="text-muted">({{ $p->lama_pengerjaan }})</span></td>
                    <td class="text-end text-nowrap">{{ rupiah($p->biaya) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pekerjaan selesai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $selesai->links() }}</div>
</div>
@endsection
