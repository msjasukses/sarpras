{{-- Galeri dokumentasi. Param: $dokumen (collection), $tautan (array id relasi utk unggah), $jenisDefault, $judulKartu --}}
<div class="card mb-3">
    <div class="card-header bg-white d-flex align-items-center">
        <span class="fw-semibold"><i class="bi bi-images me-1"></i> {{ $judulKartu ?? 'Foto & Dokumentasi' }}</span>
        <span class="small text-muted ms-2">{{ $dokumen->count() }} berkas</span>
        @isset($tautan)
            <button class="btn btn-sm btn-outline-primary ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#unggah{{ md5(json_encode($tautan)) }}"><i class="bi bi-upload"></i> Unggah</button>
        @endisset
    </div>
    @isset($tautan)
        <div class="collapse" id="unggah{{ md5(json_encode($tautan)) }}">
            <form method="POST" action="{{ route('dokumentasi.store') }}" enctype="multipart/form-data" class="card-body border-bottom bg-body-tertiary row g-2">
                @csrf
                @foreach ($tautan as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <div class="col-md-5"><input type="file" name="berkas[]" multiple accept="image/*,application/pdf" class="form-control form-control-sm" required></div>
                <div class="col-md-3">
                    <select name="jenis" class="form-select form-select-sm">
                        @foreach (\App\Models\Dokumentasi::JENIS as $k => $v)<option value="{{ $k }}" @selected(($jenisDefault ?? 'foto_barang') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3"><input name="judul" class="form-control form-control-sm" placeholder="Keterangan (opsional)"></div>
                <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">Simpan</button></div>
            </form>
        </div>
    @endisset
    <div class="card-body">
        <div class="row g-2">
            @forelse ($dokumen as $d)
                <div class="col-4 col-md-3 col-xl-2">
                    @include('dokumentasi._item', ['d' => $d, 'kecil' => true])
                </div>
            @empty
                <div class="col-12 small text-muted">Belum ada foto atau dokumen.</div>
            @endforelse
        </div>
    </div>
</div>
