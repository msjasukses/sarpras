{{-- Modal pemindai QR (kamera) + input kode manual --}}
<div class="modal fade" id="modalScan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-qr-code-scan me-1"></i> Scan QR Aset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="qrReader" class="rounded overflow-hidden mb-2"></div>
                <div id="qrPesan" class="small text-muted mb-3">Arahkan kamera ke label QR aset. Kamera hanya dapat dipakai lewat <b>localhost</b> atau <b>https</b>.</div>
                <form action="{{ route('inventaris.cari') }}" class="input-group">
                    <input name="kode" class="form-control" placeholder="Atau ketik kode aset / no. seri" required>
                    <button class="btn btn-primary">Cari</button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
    const modal = document.getElementById('modalScan');
    let scanner = null;
    modal.addEventListener('shown.bs.modal', () => {
        if (typeof Html5Qrcode === 'undefined') {
            document.getElementById('qrPesan').textContent = 'Pemindai tidak dapat dimuat. Gunakan input kode manual.';
            return;
        }
        scanner = new Html5Qrcode('qrReader');
        scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, (teks) => {
            scanner.stop().finally(() => {
                window.location = @json(route('inventaris.cari')) + '?kode=' + encodeURIComponent(teks);
            });
        }).catch(() => {
            document.getElementById('qrPesan').textContent = 'Kamera tidak tersedia atau izin ditolak. Gunakan input kode manual di bawah.';
        });
    });
    modal.addEventListener('hidden.bs.modal', () => {
        if (scanner && scanner.isScanning) scanner.stop();
        scanner = null;
    });
})();
</script>
@endpush
