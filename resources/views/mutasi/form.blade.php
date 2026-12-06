@extends('layouts.app')
@section('title', 'Ajukan Mutasi Aset')
@section('actions')
    <a href="{{ route('mutasi.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Kembali</a>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ route('mutasi.store') }}" class="card" style="max-width:900px">
    @csrf
    <div class="card-body row g-3">
        <div class="col-md-9">
            <label class="form-label">Aset <span class="text-danger">*</span></label>
            <select name="inventaris_id" id="aset" class="form-select" required>
                <option value="">- Pilih aset -</option>
                @foreach ($aset as $a)
                    <option value="{{ $a->id }}" data-jumlah="{{ $a->jumlah }}" data-satuan="{{ $a->satuan }}" data-ruang="{{ $a->ruangan_id }}" data-nama-ruang="{{ $a->ruangan?->nama ?? 'tanpa ruangan' }}"
                        @selected(old('inventaris_id', $item->inventaris_id) == $a->id)>{{ $a->kode }} - {{ $a->nama }} ({{ $a->jumlah }} {{ $a->satuan }}, {{ $a->ruangan?->nama ?? 'tanpa ruangan' }})</option>
                @endforeach
            </select>
            <div class="form-text" id="infoAsal"></div>
        </div>
        <div class="col-md-3">
            <label class="form-label">Jumlah <span class="text-danger">*</span></label>
            <div class="input-group"><input type="number" min="1" name="jumlah" id="jumlah" value="{{ old('jumlah', $item->jumlah) }}" class="form-control" required><span class="input-group-text" id="satuan">unit</span></div>
        </div>
        <div class="col-md-4">
            <label class="form-label">Jenis Mutasi <span class="text-danger">*</span></label>
            <select name="jenis" id="jenis" class="form-select">
                @foreach (\App\Models\MutasiAset::JENIS as $k => $v)<option value="{{ $k }}" @selected(old('jenis', $item->jenis) === $k)>{{ $v }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-8" id="kolRuang">
            <label class="form-label">Ruangan Tujuan <span class="text-danger">*</span></label>
            <select name="ruangan_tujuan_id" id="ruangTujuan" class="form-select">
                <option value="">- Pilih ruangan -</option>
                @foreach ($ruangan as $r)<option value="{{ $r->id }}" @selected(old('ruangan_tujuan_id') == $r->id)>{{ $r->kode }} - {{ $r->nama }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-8 d-none" id="kolUnit">
            <label class="form-label">Unit / Sekolah Tujuan <span class="text-danger">*</span></label>
            <input name="unit_tujuan" value="{{ old('unit_tujuan') }}" class="form-control" placeholder="Mis. SMP Negeri 2 / Dinas Pendidikan">
            <div class="form-text">Aset yang dimutasi keluar akan diarsipkan dari katalog sekolah setelah serah terima.</div>
        </div>
        <div class="col-md-4">
            <label class="form-label">Tanggal Pengajuan <span class="text-danger">*</span></label>
            <input type="date" name="tanggal" value="{{ old('tanggal', $item->tanggal->toDateString()) }}" class="form-control" required>
        </div>
        <div class="col-md-8">
            <label class="form-label">Pengaju <span class="text-danger">*</span></label>
            <input name="pengaju" value="{{ old('pengaju', $item->pengaju) }}" class="form-control" required>
        </div>
        <div class="col-12">
            <label class="form-label">Alasan Mutasi <span class="text-danger">*</span></label>
            <textarea name="alasan" class="form-control" rows="2" required placeholder="Mis. Kebutuhan kelas baru / penataan ulang lab">{{ old('alasan') }}</textarea>
        </div>
        <div class="col-12">
            <label class="form-label">Foto Aset (opsional)</label>
            <input type="file" name="foto[]" multiple accept="image/*,application/pdf" class="form-control form-control-sm">
        </div>
    </div>
    <div class="card-footer bg-white">
        <button class="btn btn-primary">Ajukan Mutasi</button>
        <span class="small text-muted ms-2">Alur: diajukan → disetujui Kepala Sekolah → serah terima → BA terbit otomatis.</span>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const aset = document.getElementById('aset'), jenis = document.getElementById('jenis');
    function atur() {
        const o = aset.selectedOptions[0];
        if (o && o.value) {
            document.getElementById('jumlah').max = o.dataset.jumlah;
            document.getElementById('satuan').textContent = o.dataset.satuan;
            document.getElementById('infoAsal').textContent = 'Lokasi sekarang: ' + o.dataset.namaRuang;
            document.querySelectorAll('#ruangTujuan option').forEach(x => x.disabled = x.value && x.value === o.dataset.ruang);
        }
        const keluar = jenis.value === 'antar_unit';
        document.getElementById('kolRuang').classList.toggle('d-none', keluar);
        document.getElementById('kolUnit').classList.toggle('d-none', !keluar);
    }
    aset.addEventListener('change', atur); jenis.addEventListener('change', atur); atur();
</script>
@endpush
