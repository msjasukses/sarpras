<div class="card">
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead><tr><th>No</th><th>Kode</th><th>Nama Barang</th><th>Satuan</th><th class="text-end">Stok Sistem</th><th class="text-end">Stok Fisik</th><th class="text-end">Selisih</th><th>Keterangan</th></tr></thead>
            <tbody>
            @forelse ($detail as $d)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $d->barang?->kode }}</td>
                    <td>{{ $d->barang?->nama }}</td>
                    <td>{{ $d->barang?->satuan }}</td>
                    <td class="text-end">{{ angka($d->stok_sistem) }}</td>
                    <td class="text-end">{{ angka($d->stok_fisik) }}</td>
                    <td class="text-end fw-semibold {{ $d->selisih < 0 ? 'text-danger' : ($d->selisih > 0 ? 'text-success' : '') }}">{{ $d->selisih > 0 ? '+' : '' }}{{ angka($d->selisih) }}</td>
                    <td>{{ $d->keterangan }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-3">Belum ada barang yang dihitung.</td></tr>
            @endforelse
            </tbody>
            @if ($detail->count())
                <tfoot>
                <tr class="fw-semibold">
                    <td colspan="4" class="text-end">Ringkasan</td>
                    <td colspan="4">
                        {{ $detail->where('selisih', 0)->count() }} sesuai ·
                        {{ $detail->where('selisih', '>', 0)->count() }} lebih ·
                        {{ $detail->where('selisih', '<', 0)->count() }} kurang
                    </td>
                </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
