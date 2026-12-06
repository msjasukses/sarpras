@unless ($cetak)
    @section('actions')
        <a href="{{ route('laporan.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Kembali</a>
        <a href="{{ request()->fullUrlWithQuery(['cetak' => 1, 'export' => null]) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Cetak / PDF</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'cetak' => null]) }}" class="btn btn-outline-success"><i class="bi bi-filetype-csv"></i> Excel (CSV)</a>
    @endsection
@endunless
