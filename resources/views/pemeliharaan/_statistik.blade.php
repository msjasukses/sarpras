<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('pemeliharaan.index') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-danger-subtle text-danger d-flex align-items-center justify-content-center"><i class="bi bi-exclamation-octagon"></i></div>
            <div><div class="angka">{{ $statPml['kerusakan'] }}</div><div class="small text-muted">Kerusakan Aktif</div>
                <div class="small {{ $statPml['baru'] ? 'text-danger' : 'text-success' }}">{{ $statPml['baru'] ? $statPml['baru'] . ' butuh penanganan' : 'Semua sudah ditangani' }}</div></div>
        </div></a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('pemeliharaan.perbaikan') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-warning-subtle text-warning d-flex align-items-center justify-content-center"><i class="bi bi-wrench-adjustable"></i></div>
            <div><div class="angka">{{ $statPml['proses'] }}</div><div class="small text-muted">Sedang Diperbaiki</div>
                <div class="small text-muted">Proses teknisi</div></div>
        </div></a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('pemeliharaan.jadwal') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-primary-subtle text-primary d-flex align-items-center justify-content-center"><i class="bi bi-calendar-check"></i></div>
            <div><div class="angka">{{ $statPml['rutin_bulan'] }}</div><div class="small text-muted">Jadwal Pemeliharaan</div>
                <div class="small {{ $statPml['rutin_terlambat'] ? 'text-danger' : 'text-muted' }}">Bulan {{ now()->translatedFormat('F Y') }}{{ $statPml['rutin_terlambat'] ? ' · ' . $statPml['rutin_terlambat'] . ' terlewat' : '' }}</div></div>
        </div></a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('teknisi.index') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-success-subtle text-success d-flex align-items-center justify-content-center"><i class="bi bi-person-gear"></i></div>
            <div><div class="angka">{{ $statPml['teknisi'] }}</div><div class="small text-muted">Teknisi Terdaftar</div>
                <div class="small text-muted">{{ $statPml['teknisi_bertugas'] }} aktif bertugas</div></div>
        </div></a>
    </div>
</div>
