@extends('layouts.app')
@section('title', 'Catat Penerimaan · ' . $item->nomor)
@section('actions')
    <a href="{{ route('penerimaan.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Penerimaan</a>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ route('pengadaan.terima.store', $item) }}">
    @csrf
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Data Penerimaan</div>
                <div class="card-body row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Terima <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Penerima <span class="text-danger">*</span></label>
                        <input name="penerima" value="{{ old('penerima', auth()->user()->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. Faktur / Surat Jalan</label>
                        <input name="no_faktur" value="{{ old('no_faktur') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Supplier</label>
                        <select name="supplier_id" class="form-select" onchange="document.getElementById('pemasokLain').classList.toggle('d-none', this.value !== '')">
                            <option value="">- Lainnya (ketik manual) -</option>
                            @foreach ($supplier as $s)<option value="{{ $s->id }}" @selected(old('supplier_id', $item->supplier_id) == $s->id)>{{ $s->nama }}</option>@endforeach
                        </select>
                        <input name="pemasok" id="pemasokLain" value="{{ old('pemasok') }}" class="form-control mt-2 {{ old('supplier_id', $item->supplier_id) ? 'd-none' : '' }}" placeholder="Nama toko / pemasok">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Penempatan Aset (Ruangan)</label>
                        <select name="ruangan_id" class="form-select">
                            <option value="">- Gudang / belum ditempatkan -</option>
                            @foreach ($ruangan as $r)<option value="{{ $r->id }}" @selected(old('ruangan_id') == $r->id)>{{ $r->kode }} - {{ $r->nama }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Penilaian Supplier</label>
                        <div class="d-flex gap-1">
                            @for ($i = 1; $i <= 5; $i++)
                                <input type="radio" class="btn-check" name="penilaian" id="nilai{{ $i }}" value="{{ $i }}" @checked(old('penilaian') == $i)>
                                <label class="btn btn-outline-success btn-sm" for="nilai{{ $i }}">{{ $i }} <i class="bi bi-star-fill"></i></label>
                            @endfor
                        </div>
                        <div class="form-text">Ketepatan waktu, kualitas, dan kesesuaian barang.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Catatan</label>
                        <input name="catatan" value="{{ old('catatan') }}" class="form-control" placeholder="Mis. kondisi kemasan, kekurangan">
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Barang yang Diterima</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Barang</th><th>Jenis</th><th class="text-end">Dipesan</th><th class="text-end">Sudah</th><th style="width:120px">Diterima Kini</th><th style="width:160px">Harga Satuan Riil</th></tr></thead>
                        <tbody>
                        @foreach ($item->detail as $d)
                            <tr class="{{ $d->sisa ? '' : 'text-muted' }}">
                                <td>{{ $d->nama_barang }}<div class="small text-muted">{{ $d->spesifikasi }}</div></td>
                                <td class="small">{{ \App\Models\PengadaanDetail::JENIS[$d->jenis] }}</td>
                                <td class="text-end">{{ $d->jumlah }} {{ $d->satuan }}</td>
                                <td class="text-end">{{ $d->jumlah_diterima }}</td>
                                <td><input type="number" min="0" max="{{ $d->sisa }}" name="jumlah[{{ $d->id }}]" value="{{ old("jumlah.$d->id", $d->sisa) }}" class="form-control form-control-sm" @disabled(! $d->sisa)></td>
                                <td><input type="number" min="0" step="0.01" name="harga[{{ $d->id }}]" value="{{ old("harga.$d->id", $d->harga_estimasi + 0) }}" class="form-control form-control-sm" @disabled(! $d->sisa)></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-camera me-1"></i> Foto &amp; Dokumen</div>
                <div class="card-body">
                    <label class="form-label small">Foto barang yang diterima</label>
                    <input type="file" name="foto[]" multiple accept="image/*" class="form-control form-control-sm mb-1" id="inputFoto">
                    <div id="pratinjauFoto" class="d-flex flex-wrap gap-1 mb-2"></div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="jadikan_foto_aset" value="1" id="jadikanFoto" checked>
                        <label class="form-check-label small" for="jadikanFoto">Jadikan foto pertama sebagai foto aset di katalog</label>
                    </div>
                    <label class="form-label small">Faktur / BAST / surat jalan (foto atau PDF)</label>
                    <input type="file" name="dokumen[]" multiple accept="image/*,application/pdf" class="form-control form-control-sm">
                    <div class="form-text">Maks. 5 MB per berkas.</div>
                </div>
            </div>
            <div class="alert alert-light border small">
                Aset (inventaris) otomatis dibuatkan kode &amp; QR dan tercatat di Katalog Aset. Barang habis pakai menambah stok.
            </div>
            <div class="d-grid gap-2">
                <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Simpan Penerimaan</button>
                <a href="{{ route('pengadaan.show', $item) }}" class="btn btn-light">Batal</a>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    document.getElementById('inputFoto').addEventListener('change', e => {
        const box = document.getElementById('pratinjauFoto'); box.innerHTML = '';
        [...e.target.files].forEach(f => { const i = document.createElement('img'); i.src = URL.createObjectURL(f); i.style.cssText = 'width:56px;height:56px;object-fit:cover;border-radius:8px'; box.appendChild(i); });
    });
</script>
@endpush
