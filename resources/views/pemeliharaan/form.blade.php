@extends('layouts.app')
@php
    $tipe = old('tipe', $item->tipe);
    $rusak = $tipe === 'perbaikan';
    $judul = $item->exists ? 'Ubah ' . $item->nomor : ($rusak ? 'Laporkan Kerusakan Aset' : 'Jadwalkan Pemeliharaan Rutin');
@endphp
@section('title', $judul)

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('pemeliharaan.update', $item) : route('pemeliharaan.store') }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <input type="hidden" name="tipe" value="{{ $tipe }}">
    <div class="row g-3" style="max-width:1200px">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">{{ $rusak ? 'Aset yang Rusak' : 'Objek Pemeliharaan' }}</div>
                <div class="card-body row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Jenis <span class="text-danger">*</span></label>
                        <select name="jenis" id="jenis" class="form-select" required>
                            @foreach (\App\Models\Pemeliharaan::JENIS as $k => $v)<option value="{{ $k }}" @selected(old('jenis', $item->jenis) === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-8" id="wrapInventaris">
                        <label class="form-label">Aset / Alat (dari katalog)</label>
                        <select name="inventaris_id" id="inventaris_id" class="form-select">
                            <option value="">- Tidak terkait aset tertentu -</option>
                            @foreach ($inventaris as $inv)
                                <option value="{{ $inv->id }}" data-nama="{{ $inv->nama }}" data-ruangan="{{ $inv->ruangan_id }}" @selected(old('inventaris_id', $item->inventaris_id) == $inv->id)>{{ $inv->kode }} - {{ $inv->nama }} {{ $inv->ruangan ? '(' . $inv->ruangan->nama . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ruangan / Lokasi</label>
                        <select name="ruangan_id" id="ruangan_id" class="form-select">
                            <option value="">- Tidak ada -</option>
                            @foreach ($ruangan as $r)<option value="{{ $r->id }}" data-nama="{{ $r->nama }}" @selected(old('ruangan_id', $item->ruangan_id) == $r->id)>{{ $r->kode }} - {{ $r->nama }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Objek <span class="text-danger">*</span></label>
                        <input name="objek" id="objek" value="{{ old('objek', $item->objek) }}" class="form-control" required placeholder="Mis. Proyektor Kelas X-2 / Atap Gedung A">
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ $rusak ? 'Jenis / Uraian Kerusakan' : 'Kegiatan Pemeliharaan' }} <span class="text-danger">*</span></label>
                        <textarea name="uraian" class="form-control" rows="3" required placeholder="{{ $rusak ? 'Mis. Lampu mati, tidak menyala' : 'Mis. Servis AC dan cuci filter' }}">{{ old('uraian', $item->uraian) }}</textarea>
                    </div>
                    @if ($rusak)
                        <div class="col-md-4">
                            <label class="form-label">Dilaporkan Oleh</label>
                            <input name="dilaporkan_oleh" value="{{ old('dilaporkan_oleh', $item->dilaporkan_oleh) }}" class="form-control">
                        </div>
                    @endif
                    <div class="col-md-4">
                        <label class="form-label">{{ $rusak ? 'Tanggal Lapor' : 'Tanggal Jadwal' }} <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" value="{{ old('tanggal', optional($item->tanggal)->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Prioritas</label>
                        <select name="prioritas" class="form-select">
                            @foreach (\App\Models\Pemeliharaan::PRIORITAS as $k => $v)<option value="{{ $k }}" @selected(old('prioritas', $item->prioritas ?? 'sedang') === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    @if (! $rusak)
                        <div class="col-md-4">
                            <label class="form-label">Berulang Setiap</label>
                            <div class="input-group">
                                <input type="number" min="1" name="interval_hari" value="{{ old('interval_hari', $item->interval_hari) }}" class="form-control" placeholder="-" list="interval">
                                <span class="input-group-text">hari</span>
                            </div>
                            <datalist id="interval"><option value="30">Bulanan</option><option value="90">3 bulan</option><option value="180">6 bulan</option><option value="365">Tahunan</option></datalist>
                        </div>
                    @endif
                    @if ($rusak && ! $item->exists)
                        <div class="col-md-6" id="wrapKondisiAset">
                            <label class="form-label">Ubah kondisi aset di katalog menjadi</label>
                            <select name="kondisi_aset" class="form-select">
                                <option value="">- Jangan ubah -</option>
                                <option value="rusak_ringan">Rusak Ringan</option>
                                <option value="rusak_berat">Rusak Berat</option>
                            </select>
                        </div>
                    @endif
                </div>
            </div>

            @if ($item->exists)
                <div class="card mb-3" id="tindakan">
                    <div class="card-header bg-white fw-semibold">Penanganan</div>
                    <div class="card-body row g-3">
                        <div class="col-12">
                            <label class="form-label">Tindakan / Hasil</label>
                            <textarea name="tindakan" class="form-control" rows="3">{{ old('tindakan', $item->tindakan) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', optional($item->tanggal_selesai)->toDateString()) }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Biaya (Rp)</label>
                            <input type="number" min="0" step="0.01" name="biaya" value="{{ old('biaya', $item->biaya + 0) }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kondisi Aset Setelahnya</label>
                            <select name="kondisi_setelah" class="form-select">
                                <option value="">- Tidak diubah -</option>
                                @foreach (\App\Models\Inventaris::KONDISI as $k => $v)<option value="{{ $k }}" @selected(old('kondisi_setelah', $item->kondisi_setelah) === $k)>{{ $v }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Status &amp; Teknisi</div>
                <div class="card-body">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select mb-3">
                        @foreach (\App\Models\Pemeliharaan::STATUS as $k => $v)<option value="{{ $k }}" @selected(old('status', $item->status) === $k)>{{ $v }}</option>@endforeach
                    </select>
                    <label class="form-label">Teknisi</label>
                    <select name="teknisi_id" class="form-select mb-2">
                        <option value="">- Belum ditugaskan -</option>
                        @foreach ($teknisi as $t)<option value="{{ $t->id }}" @selected(old('teknisi_id', $item->teknisi_id) == $t->id)>{{ $t->nama }}{{ $t->keahlian ? ' · ' . $t->keahlian : '' }}</option>@endforeach
                    </select>
                    <input name="pelaksana" value="{{ old('pelaksana', $item->pelaksana) }}" class="form-control form-control-sm" placeholder="atau pelaksana lain (teks bebas)">
                    @unless ($item->exists)<input type="hidden" name="biaya" value="0">@endunless
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-camera"></i> Foto {{ $rusak ? 'Kerusakan' : 'Kegiatan' }}</div>
                <div class="card-body">
                    <input type="file" name="foto[]" multiple accept="image/*,application/pdf" class="form-control form-control-sm" id="inputFoto">
                    <div id="pratinjauFoto" class="d-flex flex-wrap gap-1 mt-2"></div>
                    <div class="form-text">Maks. 5 MB per berkas. Tersimpan juga di galeri Dokumentasi.</div>
                </div>
            </div>
            <div class="d-grid gap-2">
                <button class="btn btn-primary">{{ $item->exists ? 'Simpan Perubahan' : ($rusak ? 'Kirim Laporan Kerusakan' : 'Simpan Jadwal') }}</button>
                <a href="{{ $item->exists ? route('pemeliharaan.show', $item) : ($rusak ? route('pemeliharaan.index') : route('pemeliharaan.jadwal')) }}" class="btn btn-light">Batal</a>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const jenis = document.getElementById('jenis'), inv = document.getElementById('inventaris_id'),
          ru = document.getElementById('ruangan_id'), objek = document.getElementById('objek');
    inv.addEventListener('change', () => {
        const o = inv.selectedOptions[0];
        if (o && o.value) { objek.value = o.dataset.nama; if (o.dataset.ruangan) ru.value = o.dataset.ruangan; jenis.value = 'alat_pembelajaran'; }
    });
    ru.addEventListener('change', () => {
        const o = ru.selectedOptions[0];
        if (o && o.value && !inv.value && !objek.value) objek.value = o.dataset.nama;
    });
    document.getElementById('inputFoto').addEventListener('change', e => {
        const box = document.getElementById('pratinjauFoto'); box.innerHTML = '';
        [...e.target.files].filter(f => f.type.startsWith('image/')).forEach(f => { const i = document.createElement('img'); i.src = URL.createObjectURL(f); i.style.cssText = 'width:56px;height:56px;object-fit:cover;border-radius:8px'; box.appendChild(i); });
    });
</script>
@endpush
