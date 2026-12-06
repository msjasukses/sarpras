<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $item->kode }} · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<div class="container py-4" style="max-width:520px">
    <div class="text-center text-muted small mb-2">{{ config('app.name') }} · Informasi Aset</div>
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="text-muted small">{{ $item->kode }}</div>
            <h4 class="mb-2">{{ $item->nama }}</h4>
            @php $c = ['baik' => 'success', 'rusak_ringan' => 'warning', 'rusak_berat' => 'danger'][$item->kondisi] ?? 'secondary'; @endphp
            <span class="badge text-bg-{{ $c }} mb-3">Kondisi: {{ $item->kondisi_label }}</span>
            <table class="table table-sm mb-0">
                <tr><th style="width:40%">Kategori</th><td>{{ $item->kategori?->nama }}</td></tr>
                <tr><th>Lokasi</th><td>{{ $item->ruangan?->nama ?? '-' }} {{ $item->ruangan?->gedung ? '· ' . $item->ruangan->gedung : '' }}</td></tr>
                <tr><th>Penanggung Jawab</th><td>{{ $item->ruangan?->penanggung_jawab ?: '-' }}</td></tr>
                <tr><th>Merk / Tipe</th><td>{{ $item->merk ?: '-' }}</td></tr>
                <tr><th>Tahun Perolehan</th><td>{{ $item->tahun_perolehan ?: '-' }}</td></tr>
                <tr><th>Jumlah</th><td>{{ $item->jumlah }} {{ $item->satuan }}</td></tr>
            </table>
        </div>
        @if ($item->pemeliharaan->count())
            <div class="card-footer bg-white">
                <div class="small fw-semibold mb-1">Pemeliharaan terakhir</div>
                @foreach ($item->pemeliharaan as $p)
                    <div class="small">{{ tgl($p->tanggal) }} · {{ $p->uraian }} <span class="text-muted">({{ $p->status_label }})</span></div>
                @endforeach
            </div>
        @endif
    </div>
    <div class="text-center mt-3">
        <a href="{{ route('inventaris.show', $item) }}" class="btn btn-primary btn-sm">Buka detail lengkap (petugas)</a>
    </div>
</div>
</body>
</html>
