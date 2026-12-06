@extends('layouts.app')
@section('title', 'Barang Habis Pakai')
@section('actions')
    <a href="{{ route('bhp.mutasi', ['jenis' => 'masuk']) }}" class="btn btn-success"><i class="bi bi-box-arrow-in-down"></i> Barang Masuk</a>
    <a href="{{ route('bhp.mutasi', ['jenis' => 'keluar']) }}" class="btn btn-warning"><i class="bi bi-box-arrow-up"></i> Barang Keluar</a>
    <a href="{{ route('bhp.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Barang</a>
@endsection

@section('content')
<form class="card card-body mb-3">
    <div class="row g-2 align-items-center">
        <div class="col-md-6"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari kode / nama barang..."></div>
        <div class="col-md-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="menipis" value="1" id="menipis" @checked(request()->boolean('menipis'))>
                <label class="form-check-label" for="menipis">Hanya stok menipis</label>
            </div>
        </div>
        <div class="col-md-3"><button class="btn btn-secondary w-100"><i class="bi bi-search"></i> Filter</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Kode</th><th>Nama Barang</th><th>Satuan</th><th class="text-end">Stok</th><th class="text-end">Stok Min.</th><th class="text-end">Harga Satuan</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $i)
                <tr>
                    <td>{{ $i->kode }}</td>
                    <td><a href="{{ route('bhp.show', $i) }}" class="fw-semibold text-decoration-none">{{ $i->nama }}</a></td>
                    <td>{{ $i->satuan }}</td>
                    <td class="text-end fw-semibold">{{ angka($i->stok) }}</td>
                    <td class="text-end">{{ angka($i->stok_minimum) }}</td>
                    <td class="text-end">{{ rupiah($i->harga_satuan) }}</td>
                    <td>
                        @if ($i->stok_menipis)<span class="badge text-bg-danger">Menipis</span>@else<span class="badge text-bg-success">Aman</span>@endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('bhp.mutasi', ['jenis' => 'masuk', 'barang_id' => $i->id]) }}" class="btn btn-sm btn-outline-success" title="Masuk"><i class="bi bi-plus"></i></a>
                        <a href="{{ route('bhp.mutasi', ['jenis' => 'keluar', 'barang_id' => $i->id]) }}" class="btn btn-sm btn-outline-warning" title="Keluar"><i class="bi bi-dash"></i></a>
                        <a href="{{ route('bhp.edit', $i) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('bhp.destroy', $i), 'confirm' => 'Hapus barang ini beserta riwayat stoknya?'])
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
