<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-size: 12px; color: #000; background: #fff; }
        .kop { border-bottom: 3px double #000; margin-bottom: 1rem; padding-bottom: .5rem; }
        .table { font-size: 11px; }
        .table th, .table td { padding: .3rem .4rem; border-color: #000 !important; }
        .ttd { margin-top: 2.5rem; }
        @media print { .no-print { display: none !important; } @page { size: A4 landscape; margin: 12mm; } }
    </style>
</head>
<body class="p-4">
    <div class="no-print mb-3 d-flex gap-2">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
        <button onclick="history.back()" class="btn btn-secondary btn-sm">Kembali</button>
    </div>
    <div class="kop text-center">
        <h5 class="mb-0 fw-bold">{{ strtoupper(config('app.name')) }}</h5>
        <div>Unit Sarana dan Prasarana</div>
    </div>
    <h6 class="text-center fw-bold text-uppercase mb-1">@yield('title')</h6>
    @yield('content')
    <div class="row ttd">
        <div class="col-8"></div>
        <div class="col-4 text-center">
            {{ tgl(now(), 'd F Y') }}<br>Penanggung Jawab Sarpras
            <br><br><br><br>( ................................ )
        </div>
    </div>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
