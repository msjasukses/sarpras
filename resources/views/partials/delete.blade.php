<form method="POST" action="{{ $action }}" class="d-inline" data-confirm="{{ $confirm ?? 'Hapus data ini?' }}">
    @csrf @method('DELETE')
    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i>{{ isset($label) ? ' ' . $label : '' }}</button>
</form>
