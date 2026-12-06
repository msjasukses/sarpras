{{-- Panel samping: penerimaan terbaru & supplier aktif (data dari view composer) --}}
<div class="card mb-3">
    <div class="card-body">
        <div class="fw-semibold mb-3"><i class="bi bi-box-arrow-in-down me-1"></i> Penerimaan Terbaru</div>
        @foreach ($penerimaanTerbaru as $pn)
            @php $selesai = $pn->pengadaan?->status === 'selesai'; $foto = $pn->dokumentasi->filter->is_gambar; @endphp
            <a href="{{ route('penerimaan.show', $pn) }}" class="d-block text-decoration-none text-body kartu-terima {{ $selesai ? 'bg-success-subtle border-success' : 'bg-primary-subtle border-primary' }}">
                <div class="fw-semibold small {{ $selesai ? 'text-success-emphasis' : 'text-primary-emphasis' }}">{{ $pn->pengadaan?->nomor }} · {{ $selesai ? 'Diterima' : 'Proses' }}</div>
                <div class="small">{{ \Illuminate\Support\Str::limit($pn->ringkasan, 45) }}</div>
                <div class="small text-muted">{{ $pn->nama_pemasok }} · {{ tgl($pn->tanggal, 'd M Y') }}</div>
                @if ($pn->dokumentasi->count())
                    <div class="d-flex gap-1 align-items-center mt-2">
                        @foreach ($foto->take(2) as $f)<img src="{{ $f->url }}" class="thumb" alt="">@endforeach
                        @if ($pn->dokumentasi->count() > 2)<span class="small text-muted ms-1">+{{ $pn->dokumentasi->count() - 2 }} berkas</span>@endif
                    </div>
                @endif
            </a>
        @endforeach
        @foreach ($menungguDiterima as $p)
            <a href="{{ route('pengadaan.terima', $p) }}" class="d-block text-decoration-none text-body kartu-terima bg-body-tertiary border-secondary">
                <div class="fw-semibold small">{{ $p->nomor }} · Menunggu barang</div>
                <div class="small">{{ $p->ringkasan_qty }} {{ \Illuminate\Support\Str::limit($p->ringkasan_barang, 35) }}</div>
                <div class="small text-muted">{{ $p->supplier?->nama ?? 'Supplier belum ditentukan' }}{{ $p->dibutuhkan_tanggal ? ' · Butuh ' . tgl($p->dibutuhkan_tanggal, 'd M Y') : '' }}</div>
            </a>
        @endforeach
        @if ($penerimaanTerbaru->isEmpty() && $menungguDiterima->isEmpty())
            <div class="small text-muted">Belum ada penerimaan barang.</div>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-semibold"><i class="bi bi-truck me-1"></i> Supplier Aktif</span>
            <a href="{{ route('supplier.create') }}" class="btn btn-primary btn-sm py-0 px-2">+ Tambah</a>
        </div>
        @forelse ($supplierAktif as $s)
            <a href="{{ route('supplier.show', $s) }}" class="d-block text-decoration-none text-body bg-body-tertiary rounded-3 p-2 mb-2">
                <div class="fw-semibold small">{{ $s->nama }}</div>
                <div class="small text-muted">{{ $s->bidang ?: '-' }}</div>
                <div class="d-flex justify-content-between small text-muted mt-1">
                    <span>{{ $s->penerimaan_count }} transaksi</span>
                    @if ($s->rating)<span class="bintang"><i class="bi bi-star-fill"></i> {{ str_replace('.', ',', $s->rating) }}</span>@else<span>belum dinilai</span>@endif
                </div>
            </a>
        @empty
            <div class="small text-muted">Belum ada supplier.</div>
        @endforelse
    </div>
</div>
