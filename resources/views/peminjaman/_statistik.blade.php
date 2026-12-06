<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('peminjaman.index', ['status' => 'dipinjam']) }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-primary-subtle text-primary d-flex align-items-center justify-content-center"><i class="bi bi-box-arrow-up-right"></i></div>
            <div><div class="angka">{{ $statPinjam['dipinjam'] }}</div><div class="small text-muted">Sedang Dipinjam</div>
                <div class="small {{ $statPinjam['terlambat'] ? 'text-warning-emphasis' : 'text-success' }}">{{ $statPinjam['terlambat'] ? $statPinjam['terlambat'] . ' terlambat' : 'tidak ada yang terlambat' }}</div></div>
        </div></a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('peminjaman.persetujuan') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-warning-subtle text-warning d-flex align-items-center justify-content-center"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="angka">{{ $statPinjam['menunggu'] }}</div><div class="small text-muted">Menunggu Persetujuan</div>
                <div class="small text-muted">{{ $statPinjam['menunggu'] ? 'Perlu ditindak' : 'Semua sudah diproses' }}</div></div>
        </div></a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('peminjaman.riwayat') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-success-subtle text-success d-flex align-items-center justify-content-center"><i class="bi bi-journal-check"></i></div>
            <div><div class="angka">{{ angka($statPinjam['tahun_ini']) }}</div><div class="small text-muted">Total Riwayat Peminjaman</div>
                <div class="small text-success">Tahun {{ now()->year }}</div></div>
        </div></a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('peminjaman.booking') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon d-flex align-items-center justify-content-center" style="background:#f3e8ff;color:#7c3aed"><i class="bi bi-door-open"></i></div>
            <div><div class="angka">{{ $statPinjam['booking_minggu'] }}</div><div class="small text-muted">Booking Ruangan Aktif</div>
                <div class="small text-muted">Minggu ini</div></div>
        </div></a>
    </div>
</div>
