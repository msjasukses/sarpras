{{-- Header modul peminjaman: pencarian, jadwal booking, ajukan peminjaman + gaya bersama --}}
@section('actions')
    <form action="{{ url()->current() }}" class="position-relative">
        @foreach (request()->except('q', 'page') as $k => $v)@if (! is_array($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <i class="bi bi-search position-absolute text-muted" style="left:.75rem;top:50%;transform:translateY(-50%)"></i>
        <input name="q" value="{{ request('q') }}" class="form-control ps-5" style="width:240px" placeholder="Cari peminjaman...">
    </form>
    <a href="{{ route('peminjaman.booking') }}" class="btn btn-outline-secondary"><i class="bi bi-calendar-week"></i> Jadwal Booking</a>
    <div class="btn-group">
        <a href="{{ route('peminjaman.create', ['tipe' => 'barang']) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajukan Peminjaman</a>
        <button class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown"></button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('peminjaman.create', ['tipe' => 'barang']) }}"><i class="bi bi-box-seam me-1"></i> Pinjam barang / alat</a></li>
            <li><a class="dropdown-item" href="{{ route('peminjaman.create', ['tipe' => 'ruang']) }}"><i class="bi bi-door-open me-1"></i> Booking ruangan</a></li>
        </ul>
    </div>
@endsection

@push('styles')
<style>
    .stat-card .stat-icon { width: 44px; height: 44px; border-radius: 12px; font-size: 1.25rem; }
    .stat-card .angka { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }
    .tab-pjm { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.08); padding: .35rem; }
    .tab-pjm .nav-link { color: #64748b; font-weight: 500; border-bottom: 2px solid transparent; border-radius: 8px; }
    .tab-pjm .nav-link.active { color: #1d4ed8; background: #eff6ff; border-bottom-color: #2563eb; border-radius: 8px 8px 0 0; }
    .tbl-pjm th { font-size: .72rem !important; text-transform: uppercase; letter-spacing: .04em; color: #64748b; background: #f8fafc; }
    .tbl-pjm td { font-size: .84rem; }
    .tbl-pjm > :not(caption) > * > * { padding-left: .5rem; padding-right: .5rem; }
    .avatar { width: 36px; height: 36px; border-radius: 50%; color: #fff; font-weight: 600; font-size: .8rem; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .kartu-booking { border-left: 3px solid; border-radius: 10px; padding: .6rem .75rem; margin-bottom: .6rem; display: block; text-decoration: none; color: inherit; }
    .pagination { margin-bottom: 0; --bs-pagination-padding-x: .6rem; --bs-pagination-padding-y: .25rem; --bs-pagination-font-size: .85rem; }
    nav[role=navigation] p.small { display: none; }
</style>
@endpush
