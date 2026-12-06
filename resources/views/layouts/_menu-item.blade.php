<a class="nav-link {{ $menuAktif($m) ? 'active' : '' }}" href="{{ route($m[0]) }}" @if ($menuAktif($m)) aria-current="page" @endif>
    <i class="bi {{ $m[1] }}"></i><span class="flex-grow-1">{{ $m[2] }}</span>
    @if (! empty($m[4]))<span class="badge rounded-pill text-bg-warning">{{ $m[4] }}</span>@endif
</a>
