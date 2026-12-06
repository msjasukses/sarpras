<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('penghapusan.persetujuan') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-danger-subtle text-danger d-flex align-items-center justify-content-center"><i class="bi bi-trash3"></i></div>
            <div><div class="angka">{{ $statHps['menunggu'] }}</div><div class="small text-muted">Pengajuan Penghapusan</div>
                <div class="small text-warning-emphasis">{{ $statHps['menunggu'] ? 'Menunggu persetujuan' : 'Tidak ada yang menunggu' }}</div></div>
        </div></a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('mutasi.index') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-warning-subtle text-warning d-flex align-items-center justify-content-center"><i class="bi bi-arrow-left-right"></i></div>
            <div><div class="angka">{{ $statHps['mutasi_proses'] }}</div><div class="small text-muted">Proses Mutasi</div>
                <div class="small text-muted">Antar ruangan / unit</div></div>
        </div></a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('berita-acara.index') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon bg-success-subtle text-success d-flex align-items-center justify-content-center"><i class="bi bi-file-earmark-check"></i></div>
            <div><div class="angka">{{ $statHps['ba_tahun'] }}</div><div class="small text-muted">BA Digital Diterbitkan</div>
                <div class="small text-success">Tahun {{ now()->year }}</div></div>
        </div></a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('penghapusan.rekap') }}" class="card h-100 stat-card text-decoration-none text-body"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon d-flex align-items-center justify-content-center" style="background:#fef9c3;color:#ca8a04"><i class="bi bi-archive"></i></div>
            <div><div class="angka">{{ angka($statHps['dihapus_unit']) }}</div><div class="small text-muted">Total Aset Dihapus</div>
                <div class="small text-muted">Sepanjang {{ now()->year }}</div></div>
        </div></a>
    </div>
</div>
