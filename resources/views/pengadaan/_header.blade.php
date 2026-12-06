{{-- Header modul pengadaan: pencarian, export, ajukan kebutuhan + gaya bersama --}}
@section('actions')
    <form action="{{ url()->current() }}" class="position-relative">
        @foreach (request()->except('q', 'page') as $k => $v)@if (! is_array($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <i class="bi bi-search position-absolute text-muted" style="left:.75rem;top:50%;transform:translateY(-50%)"></i>
        <input name="q" value="{{ request('q') }}" class="form-control ps-5" style="width:240px" placeholder="{{ $cariPlaceholder ?? 'Cari pengajuan...' }}">
    </form>
    <a href="{{ route('pengadaan.index', request()->only('q', 'status', 'prioritas') + ['export' => 'csv']) }}" class="btn btn-outline-secondary"><i class="bi bi-download"></i> Export</a>
    <a href="{{ route('pengadaan.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajukan Kebutuhan</a>
@endsection

@push('styles')
<style>
    .tab-pgd { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.08); padding: .35rem; }
    .tab-pgd .nav-link { color: #64748b; font-weight: 500; border-radius: 8px; border-bottom: 2px solid transparent; }
    .tab-pgd .nav-link.active { color: #1d4ed8; background: #eff6ff; border-bottom-color: #2563eb; border-radius: 8px 8px 0 0; }
    .tbl-pgd th { font-size: .72rem !important; text-transform: uppercase; letter-spacing: .04em; color: #64748b; background: #f8fafc; }
    .tbl-pgd td { font-size: .84rem; }
    .tbl-pgd > :not(caption) > * > * { padding-left: .45rem; padding-right: .45rem; }
    .no-dok { font-family: ui-monospace, Consolas, monospace; font-size: .72rem; background: #f1f5f9; padding: .2rem .45rem; border-radius: 6px; white-space: nowrap; }
    .kartu-terima { border-left: 3px solid; border-radius: 10px; padding: .75rem; margin-bottom: .6rem; }
    .thumb { width: 36px; height: 36px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0; }
    .bintang { color: #16a34a; font-weight: 600; font-size: .8rem; }
    .pagination { margin-bottom: 0; --bs-pagination-padding-x: .6rem; --bs-pagination-padding-y: .25rem; --bs-pagination-font-size: .85rem; }
    nav[role=navigation] p.small { display: none; }
</style>
@endpush
