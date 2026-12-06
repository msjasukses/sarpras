<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Berita Acara · {{ config('sarpras.nama_sekolah') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<div class="container py-4" style="max-width:520px">
    <div class="text-center text-muted small mb-2">{{ config('sarpras.nama_sekolah') }} · Verifikasi Dokumen</div>
    @if ($item)
        <div class="card shadow-sm border-0 border-top border-4 border-success">
            <div class="card-body text-center">
                <i class="bi bi-patch-check-fill text-success" style="font-size:3rem"></i>
                <h5 class="mt-2 mb-0">Dokumen Asli &amp; Terdaftar</h5>
                <div class="small text-muted mb-3">Berita acara ini diterbitkan oleh sistem sarpras sekolah.</div>
                <table class="table table-sm text-start mb-0">
                    <tr><th style="width:40%">Nomor</th><td>{{ $item->nomor }}</td></tr>
                    <tr><th>Jenis</th><td>{{ $item->jenis_label }}</td></tr>
                    <tr><th>Perihal</th><td>{{ $item->perihal }}</td></tr>
                    <tr><th>Kode Aset</th><td>{{ $item->data['kode'] ?? '-' }}</td></tr>
                    <tr><th>Tanggal</th><td>{{ tgl($item->tanggal, 'd F Y') }}</td></tr>
                    <tr><th>Ditandatangani</th><td>{{ $item->penandatangan?->name }}<br><span class="small text-muted">{{ tgl($item->ditandatangani_pada, 'd M Y H.i') }}</span></td></tr>
                    <tr><th>Kode Verifikasi</th><td class="font-monospace">{{ $item->kode_singkat }}</td></tr>
                </table>
            </div>
        </div>
        <div class="small text-muted text-center mt-3">Cocokkan nomor dan kode di atas dengan dokumen yang Anda pegang.</div>
    @else
        <div class="card shadow-sm border-0 border-top border-4 border-danger">
            <div class="card-body text-center">
                <i class="bi bi-x-octagon-fill text-danger" style="font-size:3rem"></i>
                <h5 class="mt-2">Dokumen Tidak Terdaftar</h5>
                <div class="small text-muted">Kode verifikasi tidak ditemukan. Dokumen ini kemungkinan bukan berita acara resmi dari sistem sarpras sekolah.</div>
            </div>
        </div>
    @endif
</div>
</body>
</html>
