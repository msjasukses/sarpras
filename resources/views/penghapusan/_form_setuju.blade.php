{{-- Form setujui / tolak penghapusan. Param: $p --}}
<form method="POST" id="setuju{{ $p->id }}" action="{{ route('penghapusan.setujui', $p) }}" data-confirm="Setujui penghapusan {{ $p->nomor }}? Aset akan diarsipkan dari katalog dan berita acara diterbitkan.">@csrf</form>
<form method="POST" id="tolak{{ $p->id }}" action="{{ route('penghapusan.tolak', $p) }}">@csrf</form>
<textarea name="catatan" form="setuju{{ $p->id }}" class="form-control form-control-sm mb-2" rows="2" placeholder="Catatan (wajib bila ditolak)" oninput="document.getElementById('cTolak{{ $p->id }}').value = this.value"></textarea>
<input type="hidden" name="catatan" form="tolak{{ $p->id }}" id="cTolak{{ $p->id }}">
<div class="d-flex gap-2">
    <button form="setuju{{ $p->id }}" class="btn btn-success btn-sm flex-fill"><i class="bi bi-check-lg"></i> Setujui &amp; Terbitkan BA</button>
    <button form="tolak{{ $p->id }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-lg"></i> Tolak</button>
</div>
