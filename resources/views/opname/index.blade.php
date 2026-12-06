@extends('layouts.app')
@section('title', 'Stok Opname Barang Habis Pakai')
@section('actions')
    <a href="{{ route('opname.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Stok Opname Baru</a>
@endsection

@section('content')
<div class="alert alert-info small">
    Stok opname = pencocokan stok di sistem dengan hitungan fisik. Simpan sebagai <b>draft</b> selama penghitungan,
    lalu <b>finalisasi</b> agar stok sistem otomatis disesuaikan dengan stok fisik.
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nomor</th><th>Tanggal</th><th>Petugas</th><th class="text-center">Item Dihitung</th><th class="text-end">Total Selisih</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $i)
                <tr>
                    <td><a href="{{ route('opname.show', $i) }}" class="fw-semibold text-decoration-none">{{ $i->nomor }}</a></td>
                    <td>{{ tgl($i->tanggal) }}</td>
                    <td>{{ $i->petugas }}</td>
                    <td class="text-center">{{ $i->detail_count }}</td>
                    <td class="text-end {{ $i->total_selisih < 0 ? 'text-danger' : '' }}">{{ angka($i->total_selisih) }}</td>
                    <td>@if ($i->isFinal())<span class="badge text-bg-success">Final</span>@else<span class="badge text-bg-secondary">Draft</span>@endif</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('opname.show', $i) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        @unless ($i->isFinal())
                            <a href="{{ route('opname.edit', $i) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                            @include('partials.delete', ['action' => route('opname.destroy', $i)])
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada kegiatan stok opname.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
