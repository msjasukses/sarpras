{{-- Pratinjau BA terbaru + rekap singkat (data dari view composer) --}}
<div class="card mb-3">
    <div class="card-body">
        <div class="fw-semibold mb-2"><i class="bi bi-file-earmark-check me-1"></i> Berita Acara Terbaru</div>
        @if ($baTerbaru)
            <div class="kertas-ba mb-3">
                <div class="text-center fw-bold text-uppercase" style="letter-spacing:.04em">Berita Acara</div>
                <div class="text-center text-muted mb-2">{{ $baTerbaru->jenis === 'penghapusan' ? 'Penghapusan Aset' : 'Serah Terima Mutasi' }}<br>No. {{ $baTerbaru->nomor }}</div>
                <table class="w-100 mb-2">
                    <tr><td class="text-muted" style="width:38%">Sekolah</td><td>{{ config('sarpras.nama_sekolah') }}</td></tr>
                    <tr><td class="text-muted">Tanggal</td><td>{{ tgl($baTerbaru->tanggal, 'd F Y') }}</td></tr>
                    <tr><td class="text-muted">Aset</td><td>{{ $baTerbaru->data['nama'] ?? '-' }} ({{ $baTerbaru->data['jumlah'] ?? '' }} {{ $baTerbaru->data['satuan'] ?? '' }})</td></tr>
                    <tr><td class="text-muted">{{ $baTerbaru->jenis === 'penghapusan' ? 'Alasan' : 'Tujuan' }}</td><td>{{ \Illuminate\Support\Str::limit($baTerbaru->jenis === 'penghapusan' ? ($baTerbaru->data['alasan'] ?? '') : ($baTerbaru->data['tujuan'] ?? ''), 40) }}</td></tr>
                </table>
                <div class="d-flex justify-content-between align-items-end">
                    <img src="{{ $baTerbaru->qr }}" width="46" height="46" alt="QR verifikasi">
                    <div class="text-center">
                        <div class="text-muted">Disetujui</div>
                        <div class="fw-semibold">{{ $baTerbaru->penandatangan?->name }}</div>
                        <div class="text-success"><i class="bi bi-patch-check-fill"></i> Ditandatangani digital</div>
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('berita-acara.show', $baTerbaru) }}" class="btn btn-primary flex-fill">Lihat Berita Acara</a>
                <a href="{{ route('berita-acara.cetak', $baTerbaru) }}" target="_blank" class="btn btn-outline-primary" title="Cetak / PDF"><i class="bi bi-printer"></i></a>
            </div>
        @else
            <div class="small text-muted">Belum ada berita acara. BA terbit otomatis saat penghapusan disetujui atau mutasi dilaksanakan.</div>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="fw-semibold mb-2"><i class="bi bi-bar-chart-line me-1"></i> Rekap Mutasi {{ now()->year }}</div>
        @foreach ([
            ['Total aset dihapus', angka($statHps['dihapus_unit']) . ' unit', 'primary'],
            ['Nilai buku dihapus', rupiah($statHps['dihapus_nilai']), 'success'],
            ['Mutasi selesai', $statHps['mutasi_selesai'] . ' kali', 'info'],
            ['BA diterbitkan', $statHps['ba_tahun'] . ' dokumen', 'warning'],
        ] as [$l, $v, $w])
            <div class="d-flex justify-content-between bg-{{ $w }}-subtle rounded-3 px-3 py-2 mb-2 small">
                <span>{{ $l }}</span><span class="fw-semibold">{{ $v }}</span>
            </div>
        @endforeach
        <a href="{{ route('penghapusan.rekap') }}" class="small">Rekap lengkap &rarr;</a>
    </div>
</div>
