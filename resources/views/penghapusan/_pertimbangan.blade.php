{{-- Bahan pertimbangan persetujuan. Param: $p (Penghapusan), $t (array pertimbangan) --}}
<div class="row g-2 small text-center">
    <div class="col-6 col-md-3"><div class="bg-body-tertiary rounded-3 p-2 h-100"><div class="text-muted">Umur Pakai</div>
        <div class="fw-semibold {{ $t['umur_pakai'] !== null && $t['umur_pakai'] >= $t['umur_ekonomis'] ? 'text-danger' : '' }}">{{ $t['umur_pakai'] !== null ? $t['umur_pakai'] . ' / ' . $t['umur_ekonomis'] . ' th' : '-' }}</div></div></div>
    <div class="col-6 col-md-3"><div class="bg-body-tertiary rounded-3 p-2 h-100"><div class="text-muted">Harga Perolehan</div><div class="fw-semibold">{{ rupiah($t['harga_perolehan']) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="bg-body-tertiary rounded-3 p-2 h-100"><div class="text-muted">Nilai Buku</div><div class="fw-semibold">{{ rupiah($p->nilai_buku) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="bg-body-tertiary rounded-3 p-2 h-100"><div class="text-muted">Riwayat Perbaikan</div>
        <div class="fw-semibold">{{ $t['perbaikan'] }}× · {{ rupiah($t['biaya_perbaikan']) }}</div></div></div>
</div>
