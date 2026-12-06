@extends('layouts.app')
@section('title', ($item->exists ? 'Ubah Pengajuan ' . $item->nomor : 'Pengajuan ' . \App\Models\Peminjaman::TIPE[old('tipe', $item->tipe)]))

@section('content')
@php $tipe = old('tipe', $item->tipe); @endphp
<form method="POST" action="{{ $item->exists ? route('peminjaman.update', $item) : route('peminjaman.store') }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <input type="hidden" name="tipe" value="{{ $tipe }}">

    <div class="card mb-3" style="max-width:1000px">
        <div class="card-header bg-white fw-semibold">Data Peminjam &amp; Jadwal</div>
        <div class="card-body row g-3">
            <div class="col-md-5">
                <label class="form-label">Nama Peminjam <span class="text-danger">*</span></label>
                <input name="peminjam" value="{{ old('peminjam', $item->peminjam) }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Kategori <span class="text-danger">*</span></label>
                <select name="kategori_peminjam" class="form-select">
                    @foreach (\App\Models\Peminjaman::KATEGORI_PEMINJAM as $k => $v)<option value="{{ $k }}" @selected(old('kategori_peminjam', $item->kategori_peminjam) === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Kelas / Unit</label>
                <input name="unit" value="{{ old('unit', $item->unit) }}" class="form-control" placeholder="Mis. XI IPA 2 / OSIS">
            </div>
            <div class="col-md-4">
                <label class="form-label">Kontak (HP)</label>
                <input name="kontak" value="{{ old('kontak', $item->kontak) }}" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Mulai <span class="text-danger">*</span></label>
                <input type="datetime-local" name="mulai" value="{{ old('mulai', $item->mulai?->format('Y-m-d\TH:i')) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Selesai / Batas Kembali <span class="text-danger">*</span></label>
                <input type="datetime-local" name="selesai" value="{{ old('selesai', $item->selesai?->format('Y-m-d\TH:i')) }}" class="form-control" required>
            </div>
            @if ($tipe === 'ruang')
                <div class="col-md-6">
                    <label class="form-label">Ruang yang Dipinjam <span class="text-danger">*</span></label>
                    <select name="ruangan_id" class="form-select" required>
                        <option value="">- Pilih ruang -</option>
                        @foreach ($ruangan as $r)<option value="{{ $r->id }}" @selected(old('ruangan_id', $item->ruangan_id) == $r->id)>{{ $r->kode }} - {{ $r->nama }} ({{ $r->jenis_label }})</option>@endforeach
                    </select>
                    <div class="form-text"><a href="{{ route('peminjaman.jadwal', ['tipe' => 'ruang']) }}" target="_blank">Lihat jadwal ruang</a></div>
                </div>
            @endif
            <div class="col-12">
                <label class="form-label">Keperluan <span class="text-danger">*</span></label>
                <textarea name="keperluan" class="form-control" rows="2" required>{{ old('keperluan', $item->keperluan) }}</textarea>
            </div>
        </div>
    </div>

    @if ($tipe === 'barang')
        <div class="card mb-3" style="max-width:1000px">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Barang yang Dipinjam</span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="tambahBaris"><i class="bi bi-plus"></i> Tambah Barang</button>
            </div>
            <div class="card-body">
                <div id="daftarBarang">
                    @foreach ($barang as $n => $b)
                        <div class="row g-2 mb-2 baris">
                            <div class="col-md-9">
                                <select name="barang[{{ $n }}][inventaris_id]" class="form-select" required>
                                    <option value="">- Pilih barang -</option>
                                    @foreach ($inventaris as $inv)
                                        <option value="{{ $inv->id }}" @selected(($b['inventaris_id'] ?? '') == $inv->id)>{{ $inv->kode }} - {{ $inv->nama }} ({{ $inv->jumlah }} {{ $inv->satuan }}, {{ $inv->ruangan?->nama ?? 'tanpa ruang' }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2"><input type="number" min="1" name="barang[{{ $n }}][jumlah]" value="{{ $b['jumlah'] ?? 1 }}" class="form-control" required></div>
                            <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 hapus"><i class="bi bi-x"></i></button></div>
                        </div>
                    @endforeach
                </div>
                <div class="form-text">Ketersediaan dicek otomatis terhadap peminjaman lain yang sudah disetujui pada waktu yang sama. Barang rusak berat tidak ditampilkan.</div>
            </div>
        </div>
    @endif

    <button class="btn btn-primary">{{ $item->exists ? 'Simpan Perubahan' : 'Ajukan Peminjaman' }}</button>
    <a href="{{ route('peminjaman.index') }}" class="btn btn-light">Batal</a>
</form>
@endsection

@if ($tipe === 'barang')
@push('scripts')
<script>
    const wadah = document.getElementById('daftarBarang');
    let idx = {{ count($barang) }};
    document.getElementById('tambahBaris').addEventListener('click', () => {
        const baru = wadah.querySelector('.baris').cloneNode(true);
        baru.querySelectorAll('[name]').forEach(el => {
            el.name = el.name.replace(/barang\[\d+\]/, `barang[${idx}]`);
            el.value = el.tagName === 'SELECT' ? '' : 1;
        });
        wadah.appendChild(baru); idx++;
    });
    wadah.addEventListener('click', e => {
        const btn = e.target.closest('.hapus');
        if (btn && wadah.querySelectorAll('.baris').length > 1) btn.closest('.baris').remove();
    });
</script>
@endpush
@endif
