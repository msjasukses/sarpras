@extends('layouts.app')
@section('title', 'Kartu Stok: ' . $item->nama)
@section('actions')
    <a href="{{ route('bhp.mutasi', ['jenis' => 'masuk', 'barang_id' => $item->id]) }}" class="btn btn-success"><i class="bi bi-box-arrow-in-down"></i> Masuk</a>
    <a href="{{ route('bhp.mutasi', ['jenis' => 'keluar', 'barang_id' => $item->id]) }}" class="btn btn-warning"><i class="bi bi-box-arrow-up"></i> Keluar</a>
    <a href="{{ route('bhp.edit', $item) }}" class="btn btn-secondary"><i class="bi bi-pencil"></i> Ubah</a>
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card card-body"><div class="text-muted small">Kode</div><div class="fw-bold">{{ $item->kode }}</div></div></div>
    <div class="col-md-3"><div class="card card-body"><div class="text-muted small">Stok Saat Ini</div><div class="fw-bold fs-5 {{ $item->stok_menipis ? 'text-danger' : '' }}">{{ angka($item->stok) }} {{ $item->satuan }}</div></div></div>
    <div class="col-md-3"><div class="card card-body"><div class="text-muted small">Stok Minimum</div><div class="fw-bold">{{ angka($item->stok_minimum) }} {{ $item->satuan }}</div></div></div>
    <div class="col-md-3"><div class="card card-body"><div class="text-muted small">Nilai Persediaan</div><div class="fw-bold">{{ rupiah($item->stok * $item->harga_satuan) }}</div></div></div>
</div>
<div class="card">
    <div class="card-header bg-white fw-semibold">Riwayat Mutasi Stok</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Tanggal</th><th>Jenis</th><th class="text-end">Jumlah</th><th class="text-end">Stok Akhir</th><th>Keterangan</th><th>Petugas</th></tr></thead>
            <tbody>
            @forelse ($mutasi as $m)
                <tr>
                    <td>{{ tgl($m->tanggal) }}</td>
                    <td>
                        @php $c = ['masuk' => 'success', 'keluar' => 'warning', 'penyesuaian' => 'info'][$m->jenis]; @endphp
                        <span class="badge text-bg-{{ $c }}">{{ \App\Models\MutasiStok::JENIS[$m->jenis] }}</span>
                    </td>
                    <td class="text-end fw-semibold {{ $m->jumlah < 0 ? 'text-danger' : 'text-success' }}">{{ $m->jumlah > 0 ? '+' : '' }}{{ angka($m->jumlah) }}</td>
                    <td class="text-end">{{ angka($m->stok_akhir) }}</td>
                    <td>{{ $m->keterangan }}</td>
                    <td>{{ $m->user?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada mutasi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $mutasi->links() }}</div>
@endsection
