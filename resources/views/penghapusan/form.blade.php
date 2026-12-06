@extends('layouts.app')
@section('title', 'Ajukan Penghapusan Aset')
@section('actions')
    <a href="{{ route('penghapusan.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Kembali</a>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ route('penghapusan.store') }}">
    @csrf
    <div class="row g-3" style="max-width:1200px">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Aset yang Diajukan Dihapus</div>
                <div class="card-body row g-3">
                    <div class="col-md-9">
                        <label class="form-label">Aset <span class="text-danger">*</span></label>
                        <select name="inventaris_id" id="aset" class="form-select" required>
                            <option value="">- Pilih aset (rusak berat ditampilkan paling atas) -</option>
                            @foreach ($aset as $a)
                                <option value="{{ $a->id }}" data-jumlah="{{ $a->jumlah }}" data-satuan="{{ $a->satuan }}" data-nilai="{{ $a->nilai_buku_satuan }}"
                                    data-harga="{{ $a->harga + 0 }}" data-tahun="{{ $a->tahun_perolehan }}" data-umur="{{ $a->umur_ekonomis }}" data-kondisi="{{ $a->kondisi_label }}"
                                    data-ruang="{{ $a->ruangan?->nama ?? '-' }}" @selected(old('inventaris_id', $item->inventaris_id) == $a->id)>
                                    {{ $a->kode }} - {{ $a->nama }} · {{ $a->kondisi_label }} · {{ $a->ruangan?->nama ?? 'tanpa ruang' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text" id="infoAset"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" min="1" name="jumlah" id="jumlah" value="{{ old('jumlah', $item->jumlah) }}" class="form-control" required>
                            <span class="input-group-text" id="satuan">unit</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Alasan Penghapusan <span class="text-danger">*</span></label>
                        <select name="alasan" class="form-select">
                            @foreach (\App\Models\Penghapusan::ALASAN as $k => $v)<option value="{{ $k }}" @selected(old('alasan', $item->alasan) === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Rencana Tindak Lanjut <span class="text-danger">*</span></label>
                        <select name="metode" class="form-select">
                            @foreach (\App\Models\Penghapusan::METODE as $k => $v)<option value="{{ $k }}" @selected(old('metode', $item->metode) === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Keterangan / Kronologi</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Mis. Mainboard rusak, biaya perbaikan melebihi 50% harga baru">{{ old('keterangan') }}</textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Pengajuan</div>
                <div class="card-body">
                    <label class="form-label">Tanggal Pengajuan <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', $item->tanggal->toDateString()) }}" class="form-control mb-3" required>
                    <label class="form-label">Pengaju <span class="text-danger">*</span></label>
                    <input name="pengaju" value="{{ old('pengaju', $item->pengaju) }}" class="form-control mb-3" required>
                    <label class="form-label">Nilai Buku (Rp)</label>
                    <input type="number" min="0" step="0.01" name="nilai_buku" id="nilaiBuku" value="{{ old('nilai_buku') }}" class="form-control">
                    <div class="form-text" id="infoNilai">Dihitung otomatis dari penyusutan garis lurus; boleh diubah.</div>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-camera"></i> Foto Bukti Kondisi</div>
                <div class="card-body">
                    <input type="file" name="foto[]" multiple accept="image/*,application/pdf" class="form-control form-control-sm">
                    <div class="form-text">Foto kerusakan / surat keterangan, maks. 5 MB per berkas.</div>
                </div>
            </div>
            <div class="alert alert-light border small">Setelah disetujui Kepala Sekolah, aset diarsipkan dari katalog dan <b>Berita Acara Penghapusan</b> terbit otomatis.</div>
            <button class="btn btn-primary w-100">Kirim Pengajuan</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const aset = document.getElementById('aset'), jml = document.getElementById('jumlah'), nilai = document.getElementById('nilaiBuku');
    const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    function hitung(ubahNilai) {
        const o = aset.selectedOptions[0];
        if (!o || !o.value) { document.getElementById('infoAset').textContent = ''; return; }
        jml.max = o.dataset.jumlah;
        document.getElementById('satuan').textContent = o.dataset.satuan;
        document.getElementById('infoAset').textContent = `Tercatat ${o.dataset.jumlah} ${o.dataset.satuan} · kondisi ${o.dataset.kondisi} · ${o.dataset.ruang} · perolehan ${o.dataset.tahun || '-'} (${rp(o.dataset.harga)}/unit)`;
        const total = parseFloat(o.dataset.nilai) * (parseInt(jml.value) || 1);
        if (ubahNilai) nilai.value = total.toFixed(0);
        document.getElementById('infoNilai').textContent = `Estimasi: ${rp(total)} (umur ekonomis ${o.dataset.umur} th).`;
    }
    aset.addEventListener('change', () => hitung(true));
    jml.addEventListener('input', () => hitung(true));
    hitung(!nilai.value);
</script>
@endpush
