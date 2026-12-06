<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $item->nomor }} · {{ config('sarpras.nama_sekolah') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #fff; color: #000; font-size: 13px; }
        .table th, .table td { padding: .3rem .5rem; border-color: #000 !important; }
        @media print { .no-print { display: none !important; } @page { size: A4 portrait; margin: 18mm; } body { padding: 0 !important; } }
    </style>
</head>
<body class="p-4" style="max-width:820px;margin:auto">
    <div class="no-print mb-3 d-flex gap-2">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
        <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
    </div>
    <div class="text-center border-bottom border-3 border-dark pb-2 mb-3">
        <div class="fw-bold fs-5 text-uppercase">{{ config('sarpras.nama_sekolah') }}</div>
        @if (config('sarpras.alamat'))<div>{{ config('sarpras.alamat') }}</div>@endif
    </div>
    @include('berita-acara._isi')
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>
