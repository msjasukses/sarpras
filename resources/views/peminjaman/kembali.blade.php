@extends('layouts.app')
@section('title', 'Pengembalian ' . $item->nomor)

@section('content')
<form method="POST" action="{{ route('peminjaman.kembali.store', $item) }}" class="card" style="max-width:900px">
    @csrf
    <div class="card-body">
        <p class="mb-3">Peminjam: <b>{{ $item->peminjam }}</b> · Batas kembali: <b>{{ tgl($item->selesai, 'd M Y H:i') }}</b>
            @if ($item->terlambat)<span class="badge text-bg-danger">Terlambat</span>@endif
        </p>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label">Tanggal Kembali <span class="text-danger">*</span></label>
                <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="form-control" required>
            </div>
            <div class="col-md-8">
                <label class="form-label">Catatan</label>
                <input name="catatan" class="form-control" placeholder="{{ $item->tipe === 'ruang' ? 'Mis. ruang sudah dibersihkan' : 'Catatan umum pengembalian' }}">
            </div>
        </div>

        @if ($item->tipe === 'barang')
            <table class="table align-middle">
                <thead><tr><th>Barang</th><th class="text-end">Jumlah</th><th style="width:180px">Kondisi Kembali</th><th>Keterangan</th></tr></thead>
                <tbody>
                @foreach ($item->detail as $d)
                    <tr>
                        <td>{{ $d->inventaris?->kode }} - {{ $d->inventaris?->nama }}</td>
                        <td class="text-end">{{ $d->jumlah }}</td>
                        <td>
                            <select name="kondisi[{{ $d->id }}]" class="form-select form-select-sm">
                                @foreach (\App\Models\Inventaris::KONDISI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                        </td>
                        <td><input name="keterangan[{{ $d->id }}]" class="form-control form-control-sm" placeholder="Mis. kabel putus"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="small text-muted mb-2">Barang yang dikembalikan rusak akan otomatis dibuatkan jadwal perbaikan di modul Pemeliharaan.</div>
        @endif
        <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Simpan Pengembalian</button>
        <a href="{{ route('peminjaman.show', $item) }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endsection
