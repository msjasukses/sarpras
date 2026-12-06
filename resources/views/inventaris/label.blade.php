<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label Aset · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #fff; color: #000; }
@php $u = ['kecil' => [4, 26, 20, .85], 'sedang' => [3, 34, 28, 1], 'besar' => [2, 48, 40, 1.25]][$ukuran]; @endphp
        .sheet { display: grid; grid-template-columns: repeat({{ $u[0] }}, 1fr); gap: 4mm; font-size: {{ $u[3] }}em; }
        .label { border: 1px dashed #555; padding: 2.5mm; display: flex; gap: 3mm; align-items: center; break-inside: avoid; height: {{ $u[1] }}mm; overflow: hidden; }
        .label img { width: {{ $u[2] }}mm; height: {{ $u[2] }}mm; flex-shrink: 0; }
        .label .sekolah { font-size: 8px; text-transform: uppercase; font-weight: 700; border-bottom: 1px solid #000; margin-bottom: 1mm; }
        .label .kode { font-size: 13px; font-weight: 700; font-family: monospace; }
        .label .nama { font-size: 11px; font-weight: 600; line-height: 1.15; }
        .label .meta { font-size: 9px; }
        @media print { .no-print { display: none !important; } @page { size: A4 portrait; margin: 8mm; } body { padding: 0 !important; } }
    </style>
</head>
<body class="p-4">
    <div class="no-print mb-3 d-flex gap-2 align-items-center">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak Label</button>
        <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
        <div class="btn-group btn-group-sm">
            @foreach (['kecil' => 'Kecil (4 kolom)', 'sedang' => 'Sedang (3 kolom)', 'besar' => 'Besar (2 kolom)'] as $k => $v)
                <a href="{{ request()->fullUrlWithQuery(['ukuran' => $k]) }}" class="btn btn-outline-dark {{ $ukuran === $k ? 'active' : '' }}">{{ $v }}</a>
            @endforeach
        </div>
        <span class="small text-muted">{{ $items->count() }} label · tempel pada aset. QR mengarah ke {{ url('/aset') }}/…</span>
    </div>
    <div class="sheet">
        @foreach ($items as $i)
            <div class="label">
                <img src="{{ $i->qr }}" alt="QR {{ $i->kode }}">
                <div class="flex-grow-1 overflow-hidden">
                    <div class="sekolah">{{ config('app.name') }}</div>
                    <div class="kode">{{ $i->kode }}</div>
                    <div class="nama">{{ \Illuminate\Support\Str::limit($i->nama, 40) }}</div>
                    <div class="meta">{{ $i->ruangan?->nama ?? '-' }} · {{ $i->tahun_perolehan }}</div>
                    <div class="meta">{{ $i->jumlah }} {{ $i->satuan }} · {{ $i->sumber_dana }}</div>
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>
