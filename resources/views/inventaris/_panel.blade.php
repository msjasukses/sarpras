{{-- Panel detail aset di sisi kanan katalog --}}
@if ($pilih)
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex gap-3 align-items-center mb-3">
            @include('inventaris._ikon', ['aset' => $pilih, 'ukuran' => 56])
            <div class="min-w-0">
                <div class="fw-bold lh-sm">{{ $pilih->nama }}</div>
                <div class="small text-muted font-monospace">{{ $pilih->kode }}</div>
                <div class="mt-1">@include('inventaris._kondisi', ['kondisi' => $pilih->kondisi])</div>
            </div>
        </div>

        <div class="d-flex gap-3 align-items-center p-2 rounded-3 bg-body-tertiary mb-3">
            <img src="{{ $pilih->qr }}" alt="QR {{ $pilih->kode }}" width="84" height="84" class="bg-white rounded-2 p-1 border">
            <div>
                <div class="fw-semibold small">QR Code Aset</div>
                <div class="small text-muted mb-2">Scan untuk detail</div>
                <a href="{{ route('inventaris.label', ['ids' => [$pilih->id]]) }}" target="_blank" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Print Label</a>
            </div>
        </div>

        @php
            $spek = collect([
                ['Kategori', $pilih->kategori?->nama],
                ['Lokasi', $pilih->ruangan?->nama ?? 'Belum ditempatkan'],
                ['Thn Perolehan', $pilih->tahun_perolehan],
                ['Harga', rupiah($pilih->harga)],
                ['Jumlah', $pilih->jumlah . ' ' . $pilih->satuan],
                ['Merk / Tipe', $pilih->merk],
                ['No. Seri', $pilih->nomor_seri],
            ])->concat(collect($pilih->spesifikasi_detail ?? [])->map(fn ($s) => [$s['nama'], $s['nilai']]))
              ->push(['Sumber Dana', $pilih->sumber_dana])
              ->push(['Garansi', $pilih->garansi_sampai ? 's.d. ' . tgl($pilih->garansi_sampai, 'F Y') : null])
              ->filter(fn ($s) => filled($s[1]));
        @endphp
        <dl class="row small mb-3 g-0">
            @foreach ($spek as [$label, $nilai])
                <dt class="col-5 fw-normal text-muted py-1">{{ $label }}</dt>
                <dd class="col-7 text-end fw-medium mb-0 py-1">
                    {{ $nilai }}
                    @if ($label === 'Garansi')<i class="bi bi-{{ $pilih->garansi_aktif ? 'shield-check text-success' : 'shield-x text-danger' }}" title="{{ $pilih->garansi_aktif ? 'Masih berlaku' : 'Sudah habis' }}"></i>@endif
                </dd>
            @endforeach
        </dl>

        <div class="d-flex gap-2">
            <a href="{{ route('inventaris.show', $pilih) }}" class="btn btn-outline-primary btn-sm flex-fill">Detail lengkap</a>
            <a href="{{ route('inventaris.edit', $pilih) }}" class="btn btn-outline-secondary btn-sm" title="Ubah"><i class="bi bi-pencil"></i></a>
            <a href="{{ route('inventaris.mutasi', $pilih) }}" class="btn btn-outline-secondary btn-sm" title="Pindah / ubah kondisi"><i class="bi bi-arrow-left-right"></i></a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="fw-semibold mb-3"><i class="bi bi-clock-history me-1"></i> Riwayat Perubahan</div>
        @forelse ($pilih->linimasa(5) as $l)
            <div class="d-flex gap-2 mb-2">
                <i class="bi bi-circle-fill text-{{ $l->warna }} mt-1" style="font-size:.55rem"></i>
                <div class="small lh-sm">
                    <div class="fw-medium">{{ \Illuminate\Support\Str::limit($l->judul, 60) }}</div>
                    <div class="text-muted">{{ $l->oleh ? $l->oleh . ' · ' : '' }}{{ $l->waktu?->diffForHumans() }}</div>
                </div>
            </div>
        @empty
            <div class="small text-muted">Belum ada riwayat.</div>
        @endforelse
        <a href="{{ route('inventaris.show', $pilih) }}#linimasa" class="small">Lihat semua riwayat &rarr;</a>
    </div>
</div>
@else
<div class="card"><div class="card-body text-center text-muted py-5"><i class="bi bi-box-seam fs-1 d-block mb-2"></i>Pilih aset untuk melihat detail.</div></div>
@endif
