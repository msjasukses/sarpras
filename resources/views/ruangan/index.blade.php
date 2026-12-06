@extends('layouts.app')
@section('title', 'Data Ruangan')
@section('actions')
    <a href="{{ route('ruangan.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Ruangan</a>
@endsection

@section('content')
<form class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-6"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari kode / nama ruangan..."></div>
        <div class="col-md-4">
            <select name="jenis" class="form-select">
                <option value="">Semua jenis</option>
                @foreach (\App\Models\Ruangan::JENIS as $k => $v)
                    <option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-secondary w-100"><i class="bi bi-search"></i> Cari</button></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Kode</th><th>Nama Ruangan</th><th>Jenis</th><th>Gedung / Lantai</th><th>Penanggung Jawab</th><th class="text-center">Inventaris</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $i)
                <tr>
                    <td>{{ $i->kode }}</td>
                    <td class="fw-semibold">{{ $i->nama }}</td>
                    <td>{{ $i->jenis_label }}</td>
                    <td>@if (trim((string) $i->gedung) !== '')<a href="{{ route('gedung.3d', ['nama' => $i->gedung]) }}">{{ $i->gedung }}</a>@endif {{ $i->lantai ? '/ Lt. ' . $i->lantai : '' }}</td>
                    <td>{{ $i->penanggung_jawab }}</td>
                    <td class="text-center"><a href="{{ route('inventaris.index', ['ruangan_id' => $i->id]) }}">{{ $i->inventaris_count }}</a></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('ruangan.3d', $i) }}" class="btn btn-sm btn-outline-primary" title="Isi ruangan 3D"><i class="bi bi-badge-3d"></i></a>
                        <a href="{{ route('ruangan.edit', $i) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('ruangan.destroy', $i), 'confirm' => 'Hapus ruangan ini? Inventaris di ruangan ini akan menjadi tanpa ruangan.'])
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
