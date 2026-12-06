@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Aset ' . $item->kode : 'Tambah Aset')

@section('content')
@php
    $spek = old('spek', $item->spesifikasi_detail ?? []);
    if (! count($spek)) { $spek = [['nama' => '', 'nilai' => '']]; }
@endphp
<form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('inventaris.update', $item) : route('inventaris.store') }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <div class="row g-3" style="max-width:1200px">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Identitas Aset</div>
                <div class="card-body row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Nama Aset <span class="text-danger">*</span></label>
                        <input name="nama" value="{{ old('nama', $item->nama) }}" class="form-control" required placeholder="Mis. Laptop ASUS VivoBook 14">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kode Aset</label>
                        <input name="kode" value="{{ old('kode', $item->kode) }}" class="form-control font-monospace" placeholder="Otomatis">
                        <div class="form-text">Kosongkan → dibuat otomatis, mis. AST-ELK-0001.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select name="kategori_id" class="form-select" required>
                            <option value="">- Pilih kategori -</option>
                            @foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(old('kategori_id', $item->kategori_id) == $k->id)>{{ $k->nama }}{{ $k->kode ? ' (' . $k->kode . ')' : '' }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Lokasi / Ruangan</label>
                        <select name="ruangan_id" class="form-select">
                            <option value="">- Belum ditempatkan -</option>
                            @foreach ($ruangan as $r)<option value="{{ $r->id }}" @selected(old('ruangan_id', $item->ruangan_id) == $r->id)>{{ $r->kode }} - {{ $r->nama }}</option>@endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Detail &amp; Spesifikasi</div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Merk / Tipe</label>
                        <input name="merk" value="{{ old('merk', $item->merk) }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nomor Seri (SN)</label>
                        <input name="nomor_seri" value="{{ old('nomor_seri', $item->nomor_seri) }}" class="form-control font-monospace">
                    </div>
                    <div class="col-12">
                        <label class="form-label d-flex justify-content-between">
                            <span>Spesifikasi Teknis</span>
                            <button type="button" class="btn btn-sm btn-link p-0" id="tambahSpek"><i class="bi bi-plus"></i> Tambah baris</button>
                        </label>
                        <div id="daftarSpek">
                            @foreach ($spek as $n => $s)
                                <div class="input-group input-group-sm mb-2 baris-spek">
                                    <input name="spek[{{ $n }}][nama]" value="{{ $s['nama'] ?? '' }}" class="form-control" style="max-width:220px" placeholder="Nama, mis. RAM / Storage" list="namaSpek">
                                    <input name="spek[{{ $n }}][nilai]" value="{{ $s['nilai'] ?? '' }}" class="form-control" placeholder="Nilai, mis. 8GB / 512GB SSD">
                                    <button type="button" class="btn btn-outline-secondary hapus-spek"><i class="bi bi-x"></i></button>
                                </div>
                            @endforeach
                        </div>
                        <datalist id="namaSpek">
                            <option>Prosesor</option><option>RAM / Storage</option><option>Layar</option><option>Sistem Operasi</option>
                            <option>Resolusi</option><option>Daya Listrik</option><option>Dimensi</option><option>Bahan</option><option>Warna</option><option>Kapasitas</option>
                        </datalist>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Catatan Spesifikasi Lain</label>
                        <textarea name="spesifikasi" class="form-control" rows="2">{{ old('spesifikasi', $item->spesifikasi) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Perolehan, Jumlah &amp; Kondisi</div>
                <div class="card-body row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Tahun Perolehan</label>
                        <input type="number" name="tahun_perolehan" value="{{ old('tahun_perolehan', $item->tahun_perolehan) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Sumber Dana</label>
                        <input name="sumber_dana" value="{{ old('sumber_dana', $item->sumber_dana) }}" class="form-control" list="dana">
                        <datalist id="dana"><option>BOS</option><option>BOSDA</option><option>APBD</option><option>APBN</option><option>Komite</option><option>Hibah</option></datalist>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Harga Satuan (Rp)</label>
                        <input type="number" step="0.01" min="0" name="harga" value="{{ old('harga', $item->harga + 0) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Garansi s.d.</label>
                        <input type="date" name="garansi_sampai" value="{{ old('garansi_sampai', $item->garansi_sampai?->toDateString()) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <input type="number" min="0" name="jumlah" value="{{ old('jumlah', $item->jumlah) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Satuan <span class="text-danger">*</span></label>
                        <input name="satuan" value="{{ old('satuan', $item->satuan) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kondisi <span class="text-danger">*</span></label>
                        <select name="kondisi" class="form-select">
                            @foreach (\App\Models\Inventaris::KONDISI as $k => $v)<option value="{{ $k }}" @selected(old('kondisi', $item->kondisi) === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Keterangan</label>
                        <input name="keterangan" value="{{ old('keterangan', $item->keterangan) }}" class="form-control">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Foto Aset</div>
                <div class="card-body text-center">
                    <img id="pratinjau" src="{{ $item->foto_url ?? '' }}" class="img-fluid rounded mb-2 {{ $item->foto ? '' : 'd-none' }}" style="max-height:220px">
                    <div id="tanpaFoto" class="text-muted py-4 {{ $item->foto ? 'd-none' : '' }}"><i class="bi bi-image fs-1 d-block"></i>Belum ada foto</div>
                    <input type="file" name="foto" accept="image/*" class="form-control form-control-sm" onchange="const f=this.files[0]; if(f){const p=document.getElementById('pratinjau'); p.src=URL.createObjectURL(f); p.classList.remove('d-none'); document.getElementById('tanpaFoto').classList.add('d-none');}">
                    <div class="form-text">JPG/PNG/WebP, maks. 2 MB.</div>
                    @if ($item->foto)
                        <div class="form-check text-start mt-2">
                            <input class="form-check-input" type="checkbox" name="hapus_foto" value="1" id="hapusFoto">
                            <label class="form-check-label small" for="hapusFoto">Hapus foto</label>
                        </div>
                    @endif
                </div>
            </div>
            <div class="d-grid gap-2">
                <button class="btn btn-primary">Simpan Aset</button>
                <a href="{{ $item->exists ? route('inventaris.show', $item) : route('inventaris.index') }}" class="btn btn-light">Batal</a>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const daftarSpek = document.getElementById('daftarSpek');
    let idxSpek = {{ count($spek) }};
    document.getElementById('tambahSpek').addEventListener('click', () => {
        const b = daftarSpek.querySelector('.baris-spek').cloneNode(true);
        b.querySelectorAll('input').forEach(i => { i.value = ''; i.name = i.name.replace(/spek\[\d+\]/, `spek[${idxSpek}]`); });
        daftarSpek.appendChild(b); idxSpek++;
    });
    daftarSpek.addEventListener('click', e => {
        const t = e.target.closest('.hapus-spek');
        if (!t) return;
        const baris = t.closest('.baris-spek');
        if (daftarSpek.querySelectorAll('.baris-spek').length > 1) baris.remove(); else baris.querySelectorAll('input').forEach(i => i.value = '');
    });
</script>
@endpush
