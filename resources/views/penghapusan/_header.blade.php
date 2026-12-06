{{-- Header modul penghapusan & mutasi + gaya bersama --}}
@section('actions')
    <form action="{{ url()->current() }}" class="position-relative">
        @foreach (request()->except('q', 'page') as $k => $v)@if (! is_array($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <i class="bi bi-search position-absolute text-muted" style="left:.75rem;top:50%;transform:translateY(-50%)"></i>
        <input name="q" value="{{ request('q') }}" class="form-control ps-5" style="width:230px" placeholder="Cari aset...">
    </form>
    <a href="{{ route('berita-acara.index') }}" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-check"></i> Berita Acara</a>
    <div class="btn-group">
        <a href="{{ route('penghapusan.create') }}" class="btn btn-primary"><i class="bi bi-trash3"></i> Ajukan Penghapusan</a>
        <button class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown"></button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('penghapusan.create') }}"><i class="bi bi-trash3 me-1"></i> Ajukan penghapusan aset</a></li>
            <li><a class="dropdown-item" href="{{ route('mutasi.create') }}"><i class="bi bi-arrow-left-right me-1"></i> Ajukan mutasi aset</a></li>
        </ul>
    </div>
@endsection

@push('styles')
<style>
    .stat-card .stat-icon { width: 44px; height: 44px; border-radius: 12px; font-size: 1.25rem; }
    .stat-card .angka { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }
    .tab-hps { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.08); padding: .35rem; }
    .tab-hps .nav-link { color: #64748b; font-weight: 500; border-bottom: 2px solid transparent; border-radius: 8px; }
    .tab-hps .nav-link.active { color: #1d4ed8; background: #eff6ff; border-bottom-color: #2563eb; border-radius: 8px 8px 0 0; }
    .tbl-hps th { font-size: .72rem !important; text-transform: uppercase; letter-spacing: .04em; color: #64748b; background: #f8fafc; }
    .tbl-hps td { font-size: .84rem; }
    .tbl-hps > :not(caption) > * > * { padding-left: .5rem; padding-right: .5rem; }
    .no-dok { font-family: ui-monospace, Consolas, monospace; font-size: .72rem; padding: .2rem .45rem; border-radius: 6px; white-space: nowrap; }
    .kertas-ba { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: .9rem; font-size: .72rem; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
    .pagination { margin-bottom: 0; --bs-pagination-padding-x: .6rem; --bs-pagination-padding-y: .25rem; --bs-pagination-font-size: .85rem; }
    nav[role=navigation] p.small { display: none; }
</style>
@endpush
